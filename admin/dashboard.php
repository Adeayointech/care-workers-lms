<?php
/**
 * Admin Dashboard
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

// Get statistics
$stats = [
    'total_users' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'learner'")['count'],
    'active_enrollments' => $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE status = 'active'")['count'],
    'pending_enrollments' => $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE status = 'pending'")['count'],
    'total_courses' => $db->fetchOne("SELECT COUNT(*) as count FROM courses WHERE is_active = 1")['count'],
    'total_assessors' => $db->fetchOne("SELECT COUNT(*) as count FROM users WHERE role = 'assessor'")['count'],
    'suspended_users' => $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE status = 'suspended'")['count']
];

// Get recent registrations
$recentUsers = $db->fetchAll(
    "SELECT id, first_name, last_name, email, created_at, role 
     FROM users 
     ORDER BY created_at DESC 
     LIMIT 10"
);

// Get pending enrollments
$pendingEnrollments = [];
try {
    $pendingEnrollments = $db->fetchAll(
        "SELECT e.id, e.enrolled_at, u.first_name, u.last_name, u.email, c.title as course_title
         FROM enrollments e
         JOIN users u ON e.user_id = u.id
         JOIN courses c ON e.course_id = c.id
         WHERE e.status = 'pending'
         ORDER BY e.enrolled_at DESC
         LIMIT 10"
    );
} catch (Exception $e) {
    // Log error for debugging
    error_log("Pending enrollments error: " . $e->getMessage());
    $pendingEnrollments = [];
}

// Get courses summary
$coursesSummary = [];
try {
    $coursesSummary = $db->fetchAll(
        "SELECT c.id, c.title, c.level, c.provider,
                COUNT(DISTINCT e.user_id) as enrolled_count,
                COUNT(DISTINCT u.id) as unit_count
         FROM courses c
         LEFT JOIN enrollments e ON c.id = e.course_id AND e.status = 'active'
         LEFT JOIN units u ON c.id = u.course_id
         WHERE c.is_active = 1
         GROUP BY c.id, c.title, c.level, c.provider
         ORDER BY c.level, c.provider"
    );
} catch (Exception $e) {
    // No courses yet, that's ok
    $coursesSummary = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        .stat-card {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-hover));
            color: white;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .stat-card.warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
        }
        .stat-card.success {
            background: linear-gradient(135deg, #27ae60, #229954);
        }
        .stat-card.danger {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        .stat-card.info {
            background: linear-gradient(135deg, #3498db, #2980b9);
        }
        .stat-value {
            font-size: 2.5rem;
            font-weight: bold;
            margin: 0.5rem 0;
        }
        .stat-label {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        .admin-nav {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .nav-card {
            background: white;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            text-align: center;
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.3s ease;
        }
        .nav-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-3px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.1);
        }
        .nav-icon {
            font-size: 3rem;
            margin-bottom: 0.5rem;
        }
        .nav-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .nav-desc {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 1rem;
        }
        .data-table th {
            background: var(--primary-color);
            color: white;
            padding: 0.75rem;
            text-align: left;
            font-weight: 600;
        }
        .data-table td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }
        .data-table tr:hover {
            background: var(--hover-bg);
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .badge-pending {
            background: #f39c12;
            color: white;
        }
        .badge-active {
            background: #27ae60;
            color: white;
        }
        .badge-level {
            background: var(--primary-color);
            color: white;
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
                    <a href="dashboard.php" class="unit-header active">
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
                    <a href="manage_lessons.php" class="unit-header">
                        <span class="unit-title">📝 Lessons & Content</span>
                    </a>
                </div>
                
                <div class="unit-item">
                    <a href="manage_users.php" class="unit-header">
                        <span class="unit-title">👥 Users</span>
                    </a>
                </div>
                
                <div class="unit-item">
                    <a href="../assessor/dashboard.php" class="unit-header">
                        <span class="unit-title">📈 Reports</span>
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
                    <h1>Admin Dashboard</h1>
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
                <!-- Statistics Overview -->
                <div class="stats-grid">
                    <div class="stat-card info">
                        <div class="stat-label">Total Learners</div>
                        <div class="stat-value"><?php echo $stats['total_users']; ?></div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-label">Pending Enrollments</div>
                        <div class="stat-value"><?php echo $stats['pending_enrollments']; ?></div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-label">Active Enrollments</div>
                        <div class="stat-value"><?php echo $stats['active_enrollments']; ?></div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-label">Total Courses</div>
                        <div class="stat-value"><?php echo $stats['total_courses']; ?></div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-label">Assessors</div>
                        <div class="stat-value"><?php echo $stats['total_assessors']; ?></div>
                    </div>
                    <div class="stat-card danger">
                        <div class="stat-label">Suspended</div>
                        <div class="stat-value"><?php echo $stats['suspended_users']; ?></div>
                    </div>
                </div>

                <!-- Quick Actions -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Quick Actions</h2>
                    </div>
                    <div class="card-body">
                        <div class="admin-nav">
                            <a href="approve_enrollments.php" class="nav-card">
                                <div class="nav-icon">✅</div>
                                <div class="nav-title">Manage Enrollments</div>
                                <div class="nav-desc">Approve, reject, or suspend learner enrollments</div>
                            </a>
                            
                            <a href="manage_courses.php" class="nav-card">
                                <div class="nav-icon">📚</div>
                                <div class="nav-title">Manage Courses</div>
                                <div class="nav-desc">Add, edit, or delete courses</div>
                            </a>
                            
                            <a href="manage_courses.php#units" class="nav-card">
                                <div class="nav-icon">📑</div>
                                <div class="nav-title">Manage Units</div>
                                <div class="nav-desc">Add sections to courses</div>
                            </a>
                            
                            <a href="manage_courses.php#lessons" class="nav-card">
                                <div class="nav-icon">📝</div>
                                <div class="nav-title">Manage Lessons</div>
                                <div class="nav-desc">Add content and subsections</div>
                            </a>
                            
                            <a href="manage_users.php" class="nav-card">
                                <div class="nav-icon">👥</div>
                                <div class="nav-title">Manage Users</div>
                                <div class="nav-desc">View and edit user accounts</div>
                            </a>
                            
                            <a href="manage_users.php?role=assessor" class="nav-card">
                                <div class="nav-icon">👨‍🏫</div>
                                <div class="nav-title">Assign Assessors</div>
                                <div class="nav-desc">Assign assessors to learners</div>
                            </a>
                        </div>
                    </div>
                </div>

                <!-- Pending Enrollments -->
                <?php if (!empty($pendingEnrollments)): ?>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">⏳ Pending Enrollments (<?php echo count($pendingEnrollments); ?>)</h2>
                    </div>
                    <div class="card-body">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Learner</th>
                                    <th>Course</th>
                                    <th>Level</th>
                                    <th>Provider</th>
                                    <th>Enrolled</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingEnrollments as $enrollment): ?>
                                <tr>
                                    <td>
                                        <strong><?php echo escape($enrollment['first_name'] . ' ' . $enrollment['last_name']); ?></strong><br>
                                        <small class="text-muted"><?php echo escape($enrollment['email']); ?></small>
                                    </td>
                                    <td><?php echo escape($enrollment['course_title']); ?></td>
                                    <td><span class="badge badge-level">Level <?php echo escape($enrollment['level']); ?></span></td>
                                    <td><?php echo escape($enrollment['provider']); ?></td>
                                    <td><?php echo formatDateTime($enrollment['enrolled_at']); ?></td>
                                    <td>
                                        <a href="approve_enrollments.php#enrollment-<?php echo $enrollment['id']; ?>" class="btn btn-sm btn-primary">Review</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <br>
                        <a href="approve_enrollments.php" class="btn btn-primary">View All Enrollments →</a>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Courses Summary -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">📚 Courses Overview</h2>
                    </div>
                    <div class="card-body">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Course</th>
                                    <th>Level</th>
                                    <th>Provider</th>
                                    <th>Enrolled Learners</th>
                                    <th>Units</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($coursesSummary as $course): ?>
                                <tr>
                                    <td><?php echo escape($course['title']); ?></td>
                                    <td><span class="badge badge-level">Level <?php echo $course['level']; ?></span></td>
                                    <td><?php echo escape($course['provider']); ?></td>
                                    <td><?php echo $course['enrolled_count']; ?></td>
                                    <td><?php echo $course['unit_count']; ?></td>
                                    <td>
                                        <a href="manage_courses.php?edit=<?php echo $course['id']; ?>" class="btn btn-sm btn-secondary">Edit</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <br>
                        <a href="manage_courses.php" class="btn btn-primary">Manage Courses →</a>
                    </div>
                </div>

                <!-- Recent Users -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">👥 Recent Registrations</h2>
                    </div>
                    <div class="card-body">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Role</th>
                                    <th>Registered</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($recentUsers as $user): ?>
                                <tr>
                                    <td><?php echo escape($user['first_name'] . ' ' . $user['last_name']); ?></td>
                                    <td><?php echo escape($user['email']); ?></td>
                                    <td><span class="badge badge-active"><?php echo ucfirst($user['role']); ?></span></td>
                                    <td><?php echo formatDateTime($user['created_at']); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>


