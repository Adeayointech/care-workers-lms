<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * My Learners Page
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

requireAuth();
if (!hasRole('assessor') && !hasRole('admin')) {
    http_response_code(403);
    die("Access denied.");
}

$userId = getCurrentUserId();
$userName = getCurrentUserName();
$userRole = getCurrentUserRole();
$db = db();

// Get learners assigned to this assessor
if ($userRole === 'admin') {
    $learners = $db->fetchAll(
        "SELECT u.id, u.first_name, u.last_name, u.email, u.created_at,
                e.id as enrollment_id, e.enrolled_at, e.status as enrollment_status,
                c.id as course_id, c.title as course_title, c.level, c.provider,
                COUNT(DISTINCT p.id) as lessons_started,
                SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) as lessons_completed,
                (SELECT COUNT(*) FROM lessons WHERE unit_id IN (SELECT id FROM units WHERE course_id = c.id)) as total_lessons
         FROM users u
         JOIN enrollments e ON u.id = e.user_id
         JOIN courses c ON e.course_id = c.id
         LEFT JOIN progress p ON u.id = p.user_id AND p.lesson_id IN (SELECT id FROM lessons WHERE unit_id IN (SELECT id FROM units WHERE course_id = c.id))
         WHERE u.role = 'learner' AND e.status = 'active'
         GROUP BY u.id, u.first_name, u.last_name, u.email, u.created_at, e.id, e.enrolled_at, e.status, c.id, c.title, c.level, c.provider
         ORDER BY u.last_name, u.first_name"
    );
} else {
    $learners = $db->fetchAll(
        "SELECT u.id, u.first_name, u.last_name, u.email, u.created_at,
                e.id as enrollment_id, e.enrolled_at, e.status as enrollment_status,
                c.id as course_id, c.title as course_title, c.level, c.provider,
                COUNT(DISTINCT p.id) as lessons_started,
                SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) as lessons_completed,
                (SELECT COUNT(*) FROM lessons WHERE unit_id IN (SELECT id FROM units WHERE course_id = c.id)) as total_lessons
         FROM users u
         JOIN enrollments e ON u.id = e.user_id
         JOIN courses c ON e.course_id = c.id
         LEFT JOIN progress p ON u.id = p.user_id AND p.lesson_id IN (SELECT id FROM lessons WHERE unit_id IN (SELECT id FROM units WHERE course_id = c.id))
         WHERE e.assessor_id = ? AND e.status = 'active'
         GROUP BY u.id, u.first_name, u.last_name, u.email, u.created_at, e.id, e.enrolled_at, e.status, c.id, c.title, c.level, c.provider
         ORDER BY u.last_name, u.first_name",
        [$userId]
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Learners - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .learner-table {
            width: 100%;
            border-collapse: collapse;
        }
        .learner-table th {
            background: var(--primary-color);
            color: white;
            padding: 0.75rem;
            text-align: left;
            font-weight: 600;
        }
        .learner-table td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }
        .learner-table tr:hover {
            background: var(--hover-bg);
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .badge-level {
            background: var(--primary-color);
            color: white;
        }
        .progress-bar {
            background: #e0e0e0;
            border-radius: 10px;
            height: 20px;
            overflow: hidden;
            margin: 0.25rem 0;
        }
        .progress-fill {
            background: linear-gradient(90deg, #27ae60, #2ecc71);
            height: 100%;
            transition: width 0.3s;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Assessor Panel</h2>
            </div>
            <nav class="sidebar-nav">
                <div class="unit-item">
                    <a href="dashboard.php" class="unit-header">
                        <span class="unit-title">📊 Overview</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="learners.php" class="unit-header active">
                        <span class="unit-title">👥 My Learners</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="submissions.php" class="unit-header">
                        <span class="unit-title">📝 Pending Reviews</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="reports.php" class="unit-header">
                        <span class="unit-title">📊 Reports</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="messages.php" class="unit-header">
                        <span class="unit-title">💬 Messages</span>
                    </a>
                </div>
                <?php if ($userRole === 'admin'): ?>
                <div class="unit-item">
                    <a href="../admin/dashboard.php" class="unit-header">
                        <span class="unit-title">⚙️ Admin Panel</span>
                    </a>
                </div>
                <?php endif; ?>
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
                    <h1>My Learners</h1>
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
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">👥 Assigned Learners (<?php echo count($learners); ?>)</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($learners) > 0): ?>
                        <table class="learner-table">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Email</th>
                                    <th>Course</th>
                                    <th>Enrolled</th>
                                    <th>Progress</th>
                                    <th>Completion</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($learners as $learner): ?>
                                <?php
                                $progress = $learner['total_lessons'] > 0 ?
                                    round(($learner['lessons_completed'] / $learner['total_lessons']) * 100) : 0;
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo escape($learner['first_name'] . ' ' . $learner['last_name']); ?></strong>
                                    </td>
                                    <td><?php echo escape($learner['email']); ?></td>
                                    <td>
                                        <strong><?php echo escape($learner['course_title']); ?></strong><br>
                                        <span class="badge badge-level">Level <?php echo $learner['level']; ?></span>
                                        <small class="text-muted"><?php echo escape($learner['provider']); ?></small>
                                    </td>
                                    <td><?php echo formatDate($learner['enrolled_at']); ?></td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                                        </div>
                                        <small><?php echo $progress; ?>%</small>
                                    </td>
                                    <td>
                                        <?php echo $learner['lessons_completed']; ?> / <?php echo $learner['total_lessons']; ?> lessons
                                    </td>
                                    <td>
                                        <a href="learner_detail.php?id=<?php echo $learner['id']; ?>" class="btn btn-sm btn-primary">View Details</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p class="text-center text-muted" style="padding: 2rem;">
                            No learners assigned yet. Contact the administrator to assign learners to you.
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
