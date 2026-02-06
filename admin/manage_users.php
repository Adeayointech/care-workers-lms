<?php
/**
 * Admin Panel - Manage Users
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

requireRole('admin');

$userId = getCurrentUserId();
$userName = getCurrentUserName();
$db = db();

$message = '';
$messageType = '';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'add_user') {
            $firstName = sanitize($_POST['first_name'] ?? '');
            $lastName = sanitize($_POST['last_name'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $role = $_POST['role'] ?? 'learner';
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            if (empty($firstName) || empty($lastName) || empty($email) || empty($password)) {
                throw new Exception('All fields are required');
            }
            
            // Check if email exists
            $existing = $db->fetchOne("SELECT id FROM users WHERE email = ?", [$email]);
            if ($existing) {
                throw new Exception('Email already exists');
            }
            
            $passwordHash = hashPassword($password);
            $db->query(
                "INSERT INTO users (email, password_hash, first_name, last_name, role, is_active) VALUES (?, ?, ?, ?, ?, ?)",
                [$email, $passwordHash, $firstName, $lastName, $role, $isActive]
            );
            
            $message = "User added successfully!";
            $messageType = "success";
            logAudit($userId, 'user_create', 'user', $db->lastInsertId(), "Created user: $email");
            
        } elseif ($action === 'edit_user') {
            $editUserId = (int)$_POST['user_id'];
            $firstName = sanitize($_POST['first_name'] ?? '');
            $lastName = sanitize($_POST['last_name'] ?? '');
            $email = sanitize($_POST['email'] ?? '');
            $role = $_POST['role'] ?? 'learner';
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            $db->query(
                "UPDATE users SET first_name = ?, last_name = ?, email = ?, role = ?, is_active = ? WHERE id = ?",
                [$firstName, $lastName, $email, $role, $isActive, $editUserId]
            );
            
            // Update password if provided
            if (!empty($_POST['password'])) {
                $passwordHash = hashPassword($_POST['password']);
                $db->query("UPDATE users SET password_hash = ? WHERE id = ?", [$passwordHash, $editUserId]);
            }
            
            $message = "User updated successfully!";
            $messageType = "success";
            logAudit($userId, 'user_update', 'user', $editUserId, "Updated user: $email");
            
        } elseif ($action === 'delete_user') {
            $deleteUserId = (int)$_POST['user_id'];
            
            // Don't allow deleting yourself
            if ($deleteUserId == $userId) {
                throw new Exception("Cannot delete your own account");
            }
            
            // Check for enrollments
            $enrollmentCount = $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE user_id = ?", [$deleteUserId])['count'];
            
            if ($enrollmentCount > 0) {
                throw new Exception("Cannot delete user with enrollments. Deactivate instead.");
            }
            
            $db->query("DELETE FROM users WHERE id = ?", [$deleteUserId]);
            $message = "User deleted successfully!";
            $messageType = "success";
            logAudit($userId, 'user_delete', 'user', $deleteUserId, "Deleted user");
            
        } elseif ($action === 'toggle_active') {
            $toggleUserId = (int)$_POST['user_id'];
            $newStatus = (int)$_POST['is_active'];
            
            $db->query("UPDATE users SET is_active = ? WHERE id = ?", [$newStatus, $toggleUserId]);
            $message = "User status updated!";
            $messageType = "success";
            logAudit($userId, 'user_status_change', 'user', $toggleUserId, "Changed active status to: $newStatus");
        }
        
    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Get filter
$filterRole = $_GET['role'] ?? 'all';

// Get users
if ($filterRole === 'all') {
    $users = $db->fetchAll(
        "SELECT u.*, 
                (SELECT COUNT(*) FROM enrollments WHERE user_id = u.id) as enrollment_count,
                (SELECT COUNT(*) FROM enrollments WHERE user_id = u.id AND status = 'active') as active_enrollments
         FROM users u
         ORDER BY u.created_at DESC"
    );
} else {
    $users = $db->fetchAll(
        "SELECT u.*, 
                (SELECT COUNT(*) FROM enrollments WHERE user_id = u.id) as enrollment_count,
                (SELECT COUNT(*) FROM enrollments WHERE user_id = u.id AND status = 'active') as active_enrollments
         FROM users u
         WHERE u.role = ?
         ORDER BY u.created_at DESC",
        [$filterRole]
    );
}

// Get counts
$roleCounts = [
    'all' => $db->fetchOne("SELECT COUNT(*) as count FROM users")['count'],
    'learner' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'learner'")['count'],
    'assessor' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'assessor'")['count'],
    'admin' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'admin'")['count']
];

// Get editing user
$editUser = null;
if (isset($_GET['edit'])) {
    $editUser = $db->fetchOne("SELECT * FROM users WHERE id = ?", [(int)$_GET['edit']]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid var(--border-color);
        }
        .tab {
            padding: 0.75rem 1.5rem;
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        .user-table {
            width: 100%;
            border-collapse: collapse;
        }
        .user-table th {
            background: var(--primary-color);
            color: white;
            padding: 0.75rem;
            text-align: left;
            font-weight: 600;
        }
        .user-table td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }
        .user-table tr:hover {
            background: var(--hover-bg);
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .badge-learner { background: #3498db; color: white; }
        .badge-assessor { background: #9b59b6; color: white; }
        .badge-admin { background: #e74c3c; color: white; }
        .badge-active { background: #27ae60; color: white; }
        .badge-inactive { background: #95a5a6; color: white; }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        .form-group input,
        .form-group select {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
        }
    </style>
</head>
<body>
    <div class="app-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Admin Panel</h2>
            </div>
            <nav class="sidebar-nav">
                <div class="unit-item">
                    <a href="dashboard.php" class="unit-header">
                        <span class="unit-title">📊 Dashboard</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="approve_enrollments.php" class="unit-header">
                        <span class="unit-title">✅ Enrollments</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="manage_courses.php" class="unit-header">
                        <span class="unit-title">📚 Courses</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="manage_users.php" class="unit-header active">
                        <span class="unit-title">👥 Users</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="../logout.php" class="unit-header">
                        <span class="unit-title">🚪 Logout</span>
                    </a>
                </div>
            </nav>
        </aside>

        <main class="main-content">
            <header class="top-header">
                <div class="header-title">
                    <h1>Manage Users</h1>
                </div>
                <div class="header-actions">
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php echo getUserInitials(explode(' ', $userName)[0] ?? 'A', explode(' ', $userName)[1] ?? 'A'); ?>
                        </div>
                        <span class="user-name"><?php echo escape($userName); ?></span>
                    </div>
                    <a href="../logout.php" class="btn btn-secondary">Logout</a>
                </div>
            </header>

            <div class="content-area">
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo escape($message); ?>
                    </div>
                <?php endif; ?>

                <!-- Tabs -->
                <div class="tabs">
                    <a href="?role=all" class="tab <?php echo $filterRole === 'all' ? 'active' : ''; ?>">
                        All Users (<?php echo $roleCounts['all']; ?>)
                    </a>
                    <a href="?role=learner" class="tab <?php echo $filterRole === 'learner' ? 'active' : ''; ?>">
                        Learners (<?php echo $roleCounts['learner']; ?>)
                    </a>
                    <a href="?role=assessor" class="tab <?php echo $filterRole === 'assessor' ? 'active' : ''; ?>">
                        Assessors (<?php echo $roleCounts['assessor']; ?>)
                    </a>
                    <a href="?role=admin" class="tab <?php echo $filterRole === 'admin' ? 'active' : ''; ?>">
                        Admins (<?php echo $roleCounts['admin']; ?>)
                    </a>
                </div>

                <!-- Users List -->
                <div class="card">
                    <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                        <h2 class="card-title">Users</h2>
                        <a href="?add=1" class="btn btn-primary">+ Add User</a>
                    </div>
                    <div class="card-body">
                        <table class="user-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Status</th>
                                    <th>Enrollments</th>
                                    <th>Registered</th>
                                    <th>Last Login</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($users as $user): ?>
                                    <tr>
                                        <td>
                                            <strong><?php echo escape($user['first_name'] . ' ' . $user['last_name']); ?></strong>
                                            <?php if ($user['id'] == $userId): ?>
                                                <span class="badge" style="background: #f39c12;">You</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo escape($user['email']); ?></td>
                                        <td>
                                            <span class="badge badge-<?php echo $user['role']; ?>">
                                                <?php echo ucfirst($user['role']); ?>
                                            </span>
                                        </td>
                                        <td>
                                            <span class="badge badge-<?php echo $user['is_active'] ? 'active' : 'inactive'; ?>">
                                                <?php echo $user['is_active'] ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td>
                                            <?php echo $user['enrollment_count']; ?>
                                            <?php if ($user['active_enrollments'] > 0): ?>
                                                <span class="text-muted">(<?php echo $user['active_enrollments']; ?> active)</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?php echo formatDate($user['created_at']); ?></td>
                                        <td><?php echo $user['last_login'] ? formatDate($user['last_login']) : 'Never'; ?></td>
                                        <td>
                                            <a href="?role=<?php echo $filterRole; ?>&edit=<?php echo $user['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                            
                                            <?php if ($user['id'] != $userId): ?>
                                                <form method="POST" style="display: inline;">
                                                    <input type="hidden" name="action" value="toggle_active">
                                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                    <input type="hidden" name="is_active" value="<?php echo $user['is_active'] ? 0 : 1; ?>">
                                                    <button type="submit" class="btn btn-sm btn-secondary">
                                                        <?php echo $user['is_active'] ? 'Deactivate' : 'Activate'; ?>
                                                    </button>
                                                </form>
                                                
                                                <?php if ($user['enrollment_count'] == 0): ?>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this user?');">
                                                        <input type="hidden" name="action" value="delete_user">
                                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                    </form>
                                                <?php endif; ?>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Add/Edit User Form -->
                <?php if ($editUser || isset($_GET['add'])): ?>
                    <div class="card" style="margin-top: 1rem;">
                        <div class="card-header">
                            <h2 class="card-title"><?php echo $editUser ? 'Edit' : 'Add'; ?> User</h2>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="action" value="<?php echo $editUser ? 'edit_user' : 'add_user'; ?>">
                                <?php if ($editUser): ?>
                                    <input type="hidden" name="user_id" value="<?php echo $editUser['id']; ?>">
                                <?php endif; ?>
                                
                                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                                    <div class="form-group">
                                        <label>First Name *</label>
                                        <input type="text" name="first_name" value="<?php echo escape($editUser['first_name'] ?? ''); ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Last Name *</label>
                                        <input type="text" name="last_name" value="<?php echo escape($editUser['last_name'] ?? ''); ?>" required>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label>Email *</label>
                                    <input type="email" name="email" value="<?php echo escape($editUser['email'] ?? ''); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Role *</label>
                                    <select name="role" required>
                                        <option value="learner" <?php echo ($editUser['role'] ?? 'learner') == 'learner' ? 'selected' : ''; ?>>Learner</option>
                                        <option value="assessor" <?php echo ($editUser['role'] ?? '') == 'assessor' ? 'selected' : ''; ?>>Assessor</option>
                                        <option value="admin" <?php echo ($editUser['role'] ?? '') == 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Password <?php echo $editUser ? '(leave blank to keep current)' : '*'; ?></label>
                                    <input type="password" name="password" <?php echo $editUser ? '' : 'required'; ?>>
                                </div>
                                
                                <div class="form-group">
                                    <label>
                                        <input type="checkbox" name="is_active" <?php echo ($editUser['is_active'] ?? 1) ? 'checked' : ''; ?>>
                                        Active
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Save User</button>
                                <a href="?role=<?php echo $filterRole; ?>" class="btn btn-secondary">Cancel</a>
                            </form>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
