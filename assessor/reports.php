<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * Reports Page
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

// Get statistics
if ($userRole === 'admin') {
    $stats = [
        'total_learners' => $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE status = 'active'")['count'],
        'total_submissions' => $db->fetchOne("SELECT COUNT(*) as count FROM submissions")['count'],
        'pending_reviews' => $db->fetchOne("SELECT COUNT(*) as count FROM submissions WHERE status = 'pending'")['count'],
        'completed_lessons' => $db->fetchOne("SELECT COUNT(*) as count FROM progress WHERE status = 'completed'")['count'],
    ];
} else {
    $stats = [
        'total_learners' => $db->fetchOne(
            "SELECT COUNT(DISTINCT user_id) as count FROM enrollments WHERE assessor_id = ? AND status = 'active'",
            [$userId]
        )['count'],
        'total_submissions' => $db->fetchOne(
            "SELECT COUNT(*) as count FROM submissions s 
             JOIN enrollments e ON s.user_id = e.user_id 
             WHERE e.assessor_id = ?",
            [$userId]
        )['count'],
        'pending_reviews' => $db->fetchOne(
            "SELECT COUNT(*) as count FROM submissions s 
             JOIN enrollments e ON s.user_id = e.user_id 
             WHERE e.assessor_id = ? AND s.status = 'pending'",
            [$userId]
        )['count'],
        'completed_lessons' => $db->fetchOne(
            "SELECT COUNT(*) as count FROM progress p
             JOIN enrollments e ON p.user_id = e.user_id
             WHERE e.assessor_id = ? AND p.status = 'completed'",
            [$userId]
        )['count'],
    ];
}

// Get learner performance data
if ($userRole === 'admin') {
    $learnerPerformance = $db->fetchAll(
        "SELECT u.id, u.first_name, u.last_name,
                c.title as course_title,
                COUNT(DISTINCT p.id) as lessons_started,
                SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) as lessons_completed,
                (SELECT COUNT(*) FROM lessons WHERE unit_id IN (SELECT id FROM units WHERE course_id = c.id)) as total_lessons,
                AVG(s.score) as avg_grade,
                COUNT(DISTINCT s.id) as total_submissions
         FROM users u
         JOIN enrollments e ON u.id = e.user_id
         JOIN courses c ON e.course_id = c.id
         LEFT JOIN progress p ON u.id = p.user_id
         LEFT JOIN submissions s ON u.id = s.user_id AND s.status = 'approved'
         WHERE u.role = 'learner' AND e.status = 'active'
         GROUP BY u.id, u.first_name, u.last_name, c.title
         ORDER BY u.last_name, u.first_name"
    );
} else {
    $learnerPerformance = $db->fetchAll(
        "SELECT u.id, u.first_name, u.last_name,
                c.title as course_title,
                COUNT(DISTINCT p.id) as lessons_started,
                SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) as lessons_completed,
                (SELECT COUNT(*) FROM lessons WHERE unit_id IN (SELECT id FROM units WHERE course_id = c.id)) as total_lessons,
                AVG(s.score) as avg_grade,
                COUNT(DISTINCT s.id) as total_submissions
         FROM users u
         JOIN enrollments e ON u.id = e.user_id
         JOIN courses c ON e.course_id = c.id
         LEFT JOIN progress p ON u.id = p.user_id
         LEFT JOIN submissions s ON u.id = s.user_id AND s.status = 'approved'
         WHERE e.assessor_id = ? AND e.status = 'active'
         GROUP BY u.id, u.first_name, u.last_name, c.title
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
    <title>Reports - <?php echo APP_NAME; ?></title>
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
        .stat-card.success {
            background: linear-gradient(135deg, #27ae60, #229954);
        }
        .stat-card.warning {
            background: linear-gradient(135deg, #f39c12, #e67e22);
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
        .report-table {
            width: 100%;
            border-collapse: collapse;
        }
        .report-table th {
            background: var(--primary-color);
            color: white;
            padding: 0.75rem;
            text-align: left;
            font-weight: 600;
        }
        .report-table td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }
        .report-table tr:hover {
            background: var(--hover-bg);
        }
        .progress-bar {
            background: #e0e0e0;
            border-radius: 10px;
            height: 20px;
            overflow: hidden;
        }
        .progress-fill {
            background: linear-gradient(90deg, #27ae60, #2ecc71);
            height: 100%;
        }
        .grade-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-weight: 600;
        }
        .grade-excellent { background: #27ae60; color: white; }
        .grade-good { background: #3498db; color: white; }
        .grade-average { background: #f39c12; color: white; }
        .grade-poor { background: #e74c3c; color: white; }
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
                    <a href="learners.php" class="unit-header">
                        <span class="unit-title">👥 My Learners</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="submissions.php" class="unit-header">
                        <span class="unit-title">📝 Pending Reviews</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="reports.php" class="unit-header active">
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
                    <h1>Reports & Analytics</h1>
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
                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card info">
                        <div class="stat-label">Active Learners</div>
                        <div class="stat-value"><?php echo $stats['total_learners']; ?></div>
                    </div>
                    <div class="stat-card success">
                        <div class="stat-label">Completed Lessons</div>
                        <div class="stat-value"><?php echo $stats['completed_lessons']; ?></div>
                    </div>
                    <div class="stat-card warning">
                        <div class="stat-label">Pending Reviews</div>
                        <div class="stat-value"><?php echo $stats['pending_reviews']; ?></div>
                    </div>
                    <div class="stat-card info">
                        <div class="stat-label">Total Submissions</div>
                        <div class="stat-value"><?php echo $stats['total_submissions']; ?></div>
                    </div>
                </div>

                <!-- Learner Performance -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">📈 Learner Performance Overview</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($learnerPerformance) > 0): ?>
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th>Learner</th>
                                    <th>Course</th>
                                    <th>Progress</th>
                                    <th>Completion Rate</th>
                                    <th>Avg Grade</th>
                                    <th>Submissions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($learnerPerformance as $learner): ?>
                                <?php
                                $completionRate = $learner['total_lessons'] > 0 ?
                                    round(($learner['lessons_completed'] / $learner['total_lessons']) * 100) : 0;
                                $avgGrade = $learner['avg_grade'] ? round($learner['avg_grade']) : null;
                                
                                $gradeClass = '';
                                if ($avgGrade >= 80) $gradeClass = 'grade-excellent';
                                elseif ($avgGrade >= 70) $gradeClass = 'grade-good';
                                elseif ($avgGrade >= 60) $gradeClass = 'grade-average';
                                else $gradeClass = 'grade-poor';
                                ?>
                                <tr>
                                    <td>
                                        <strong><?php echo escape($learner['first_name'] . ' ' . $learner['last_name']); ?></strong>
                                    </td>
                                    <td><?php echo escape($learner['course_title']); ?></td>
                                    <td>
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $completionRate; ?>%"></div>
                                        </div>
                                        <small><?php echo $completionRate; ?>%</small>
                                    </td>
                                    <td>
                                        <?php echo $learner['lessons_completed']; ?> / <?php echo $learner['total_lessons']; ?> lessons
                                    </td>
                                    <td>
                                        <?php if ($avgGrade !== null): ?>
                                            <span class="grade-badge <?php echo $gradeClass; ?>">
                                                <?php echo $avgGrade; ?>%
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted">N/A</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?php echo $learner['total_submissions']; ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p class="text-center text-muted" style="padding: 2rem;">
                            No learner data available yet.
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>
