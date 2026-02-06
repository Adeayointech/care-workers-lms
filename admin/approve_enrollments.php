<?php
/**
 * Admin Panel - Manage Enrollments
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

// Require admin authentication
requireRole('admin');

$userId = getCurrentUserId();
$userName = getCurrentUserName();
$db = db();

$message = '';
$messageType = '';

// Handle actions (approve, reject, suspend, assign assessor)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $enrollmentId = (int)($_POST['enrollment_id'] ?? 0);
    $action = $_POST['action'] ?? '';

    if ($enrollmentId > 0) {
        try {
            if ($action === 'approve') {
                $assessorId = !empty($_POST['assessor_id']) ? (int)$_POST['assessor_id'] : null;
                $db->query(
                    "UPDATE enrollments SET status = 'active', assessor_id = ? WHERE id = ?",
                    [$assessorId, $enrollmentId]
                );
                $message = "Enrollment approved successfully!";
                $messageType = "success";
                logAudit($userId, 'enrollment_approve', 'enrollment', $enrollmentId, "Admin approved enrollment");
                
            } elseif ($action === 'reject') {
                $db->query("UPDATE enrollments SET status = 'rejected' WHERE id = ?", [$enrollmentId]);
                $message = "Enrollment rejected.";
                $messageType = "warning";
                logAudit($userId, 'enrollment_reject', 'enrollment', $enrollmentId, "Admin rejected enrollment");
                
            } elseif ($action === 'suspend') {
                $db->query("UPDATE enrollments SET status = 'suspended' WHERE id = ?", [$enrollmentId]);
                $message = "Enrollment suspended.";
                $messageType = "warning";
                logAudit($userId, 'enrollment_suspend', 'enrollment', $enrollmentId, "Admin suspended enrollment");
                
            } elseif ($action === 'reactivate') {
                $db->query("UPDATE enrollments SET status = 'active' WHERE id = ?", [$enrollmentId]);
                $message = "Enrollment reactivated.";
                $messageType = "success";
                logAudit($userId, 'enrollment_reactivate', 'enrollment', $enrollmentId, "Admin reactivated enrollment");
                
            } elseif ($action === 'assign_assessor') {
                $assessorId = !empty($_POST['assessor_id']) ? (int)$_POST['assessor_id'] : null;
                $db->query("UPDATE enrollments SET assessor_id = ? WHERE id = ?", [$assessorId, $enrollmentId]);
                $message = "Assessor assigned successfully!";
                $messageType = "success";
                logAudit($userId, 'assessor_assign', 'enrollment', $enrollmentId, "Admin assigned assessor ID: $assessorId");
            }
        } catch (Exception $e) {
            $message = "Action failed: " . $e->getMessage();
            $messageType = "error";
        }
    }
}

// Get filter
$filterStatus = $_GET['status'] ?? 'pending';
$validStatuses = ['pending', 'active', 'suspended', 'rejected'];
if (!in_array($filterStatus, $validStatuses)) {
    $filterStatus = 'pending';
}

// Get enrollments by status
$enrollments = [];
try {
    $enrollments = $db->fetchAll(
        "SELECT e.id, e.enrolled_at, e.status, e.assessor_id,
                u.id as user_id, u.first_name, u.last_name, u.email, u.created_at as user_registered,
                c.id as course_id, c.title as course_title,
                a.first_name as assessor_first, a.last_name as assessor_last
         FROM enrollments e
         JOIN users u ON e.user_id = u.id
         JOIN courses c ON e.course_id = c.id
         LEFT JOIN users a ON e.assessor_id = a.id
         WHERE e.status = ?
         ORDER BY e.enrolled_at DESC",
        [$filterStatus]
    );
} catch (Exception $e) {
    error_log("Approve enrollments error: " . $e->getMessage());
    $enrollments = [];
}

// Get all assessors for assignment
$assessors = $db->fetchAll(
    "SELECT id, first_name, last_name, email 
     FROM users 
     WHERE role IN ('assessor', 'admin') AND is_active = 1
     ORDER BY first_name, last_name"
);

// Get counts for tabs
$statusCounts = [
    'pending' => $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE status = 'pending'")['count'],
    'active' => $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE status = 'active'")['count'],
    'suspended' => $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE status = 'suspended'")['count'],
    'rejected' => $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE status = 'rejected'")['count']
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Enrollments - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .status-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid var(--border-color);
        }
        .status-tab {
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
        .status-tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        .status-tab:hover {
            color: var(--primary-color);
        }
        .enrollment-card {
            background: white;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        .enrollment-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }
        .learner-info {
            flex: 1;
        }
        .learner-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.25rem;
        }
        .course-info {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 1rem 0;
            padding: 1rem;
            background: var(--hover-bg);
            border-radius: var(--border-radius);
        }
        .info-item {
            display: flex;
            flex-direction: column;
        }
        .info-label {
            font-size: 0.75rem;
            color: var(--text-secondary);
            text-transform: uppercase;
            font-weight: 600;
        }
        .info-value {
            font-size: 1rem;
            margin-top: 0.25rem;
        }
        .action-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 1rem;
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .badge-pending { background: #f39c12; color: white; }
        .badge-active { background: #27ae60; color: white; }
        .badge-suspended { background: #e74c3c; color: white; }
        .badge-rejected { background: #95a5a6; color: white; }
        .badge-level { background: var(--primary-color); color: white; }
        .assessor-select {
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            margin-right: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Left Navigation -->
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
                    <a href="approve_enrollments.php" class="unit-header active">
                        <span class="unit-title">✅ Enrollments</span>
                    </a>
                </div>
                
                <div class="unit-item">
                    <a href="manage_courses.php" class="unit-header">
                        <span class="unit-title">📚 Courses</span>
                    </a>
                </div>
                
                <div class="unit-item">
                    <a href="manage_users.php" class="unit-header">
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

        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <div class="header-title">
                    <h1>Manage Enrollments</h1>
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

                <!-- Status Tabs -->
                <div class="status-tabs">
                    <a href="?status=pending" class="status-tab <?php echo $filterStatus === 'pending' ? 'active' : ''; ?>">
                        Pending (<?php echo $statusCounts['pending']; ?>)
                    </a>
                    <a href="?status=active" class="status-tab <?php echo $filterStatus === 'active' ? 'active' : ''; ?>">
                        Active (<?php echo $statusCounts['active']; ?>)
                    </a>
                    <a href="?status=suspended" class="status-tab <?php echo $filterStatus === 'suspended' ? 'active' : ''; ?>">
                        Suspended (<?php echo $statusCounts['suspended']; ?>)
                    </a>
                    <a href="?status=rejected" class="status-tab <?php echo $filterStatus === 'rejected' ? 'active' : ''; ?>">
                        Rejected (<?php echo $statusCounts['rejected']; ?>)
                    </a>
                </div>

                <!-- Enrollments List -->
                <?php if (empty($enrollments)): ?>
                    <div class="card">
                        <div class="card-body text-center">
                            <p>No <?php echo $filterStatus; ?> enrollments found.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($enrollments as $enrollment): ?>
                        <div class="enrollment-card" id="enrollment-<?php echo $enrollment['id']; ?>">
                            <div class="enrollment-header">
                                <div class="learner-info">
                                    <div class="learner-name">
                                        <?php echo escape($enrollment['first_name'] . ' ' . $enrollment['last_name']); ?>
                                        <span class="badge badge-<?php echo $enrollment['status']; ?>">
                                            <?php echo ucfirst($enrollment['status']); ?>
                                        </span>
                                    </div>
                                    <div class="text-muted"><?php echo escape($enrollment['email']); ?></div>
                                </div>
                            </div>

                            <div class="course-info">
                                <div class="info-item">
                                    <span class="info-label">Course</span>
                                    <span class="info-value"><?php echo escape($enrollment['course_title']); ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Enrolled Date</span>
                                    <span class="info-value"><?php echo formatDateTime($enrollment['enrolled_at']); ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">User Registered</span>
                                    <span class="info-value"><?php echo formatDateTime($enrollment['user_registered']); ?></span>
                                </div>
                                <div class="info-item">
                                    <span class="info-label">Assigned Assessor</span>
                                    <span class="info-value">
                                        <?php if ($enrollment['assessor_id']): ?>
                                            <?php echo escape($enrollment['assessor_first'] . ' ' . $enrollment['assessor_last']); ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not assigned</span>
                                        <?php endif; ?>
                                    </span>
                                </div>
                            </div>

                            <!-- Action Buttons -->
                            <div class="action-buttons">
                                <?php if ($enrollment['status'] === 'pending'): ?>
                                    <form method="POST" style="display: inline-block;">
                                        <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <select name="assessor_id" class="assessor-select">
                                            <option value="">Select Assessor (Optional)</option>
                                            <?php foreach ($assessors as $assessor): ?>
                                                <option value="<?php echo $assessor['id']; ?>">
                                                    <?php echo escape($assessor['first_name'] . ' ' . $assessor['last_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-success">✓ Approve</button>
                                    </form>
                                    
                                    <form method="POST" style="display: inline-block;" onsubmit="return confirm('Reject this enrollment?');">
                                        <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <button type="submit" class="btn btn-danger">✗ Reject</button>
                                    </form>
                                    
                                <?php elseif ($enrollment['status'] === 'active'): ?>
                                    <form method="POST" style="display: inline-block;">
                                        <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                                        <input type="hidden" name="action" value="assign_assessor">
                                        <select name="assessor_id" class="assessor-select" required>
                                            <option value="">Select Assessor</option>
                                            <?php foreach ($assessors as $assessor): ?>
                                                <option value="<?php echo $assessor['id']; ?>" 
                                                    <?php echo ($enrollment['assessor_id'] == $assessor['id']) ? 'selected' : ''; ?>>
                                                    <?php echo escape($assessor['first_name'] . ' ' . $assessor['last_name']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <button type="submit" class="btn btn-primary">Assign/Update Assessor</button>
                                    </form>
                                    
                                    <form method="POST" style="display: inline-block;" onsubmit="return confirm('Suspend this enrollment?');">
                                        <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                                        <input type="hidden" name="action" value="suspend">
                                        <button type="submit" class="btn btn-warning">⏸ Suspend</button>
                                    </form>
                                    
                                <?php elseif ($enrollment['status'] === 'suspended'): ?>
                                    <form method="POST" style="display: inline-block;">
                                        <input type="hidden" name="enrollment_id" value="<?php echo $enrollment['id']; ?>">
                                        <input type="hidden" name="action" value="reactivate">
                                        <button type="submit" class="btn btn-success">▶ Reactivate</button>
                                    </form>
                                <?php endif; ?>
                                
                                <a href="manage_users.php?user_id=<?php echo $enrollment['user_id']; ?>" class="btn btn-secondary">View User Details</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
