<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * Learner Detail Page - View individual learner progress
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

$learnerId = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get learner details
if ($userRole === 'admin') {
    $learner = $db->fetchOne(
        "SELECT u.id, u.first_name, u.last_name, u.email, u.created_at,
                e.id as enrollment_id, e.enrolled_at, e.status as enrollment_status,
                e.assessor_id,
                c.id as course_id, c.title as course_title, c.level, c.provider,
                a.first_name as assessor_first, a.last_name as assessor_last
         FROM users u
         JOIN enrollments e ON u.id = e.user_id
         JOIN courses c ON e.course_id = c.id
         LEFT JOIN users a ON e.assessor_id = a.id
         WHERE u.id = ? AND e.status = 'active'
         LIMIT 1",
        [$learnerId]
    );
} else {
    $learner = $db->fetchOne(
        "SELECT u.id, u.first_name, u.last_name, u.email, u.created_at,
                e.id as enrollment_id, e.enrolled_at, e.status as enrollment_status,
                e.assessor_id,
                c.id as course_id, c.title as course_title, c.level, c.provider,
                a.first_name as assessor_first, a.last_name as assessor_last
         FROM users u
         JOIN enrollments e ON u.id = e.user_id
         JOIN courses c ON e.course_id = c.id
         LEFT JOIN users a ON e.assessor_id = a.id
         WHERE u.id = ? AND e.assessor_id = ? AND e.status = 'active'
         LIMIT 1",
        [$learnerId, $userId]
    );
}

if (!$learner) {
    die("Learner not found or you don't have permission to view this learner.");
}

// Get course units and progress
$units = $db->fetchAll(
    "SELECT u.id, u.unit_number, u.title, u.description,
            COUNT(DISTINCT l.id) as total_lessons,
            COUNT(DISTINCT p.id) as lessons_started,
            SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) as lessons_completed
     FROM units u
     LEFT JOIN lessons l ON u.id = l.unit_id
     LEFT JOIN progress p ON l.id = p.lesson_id AND p.user_id = ?
     WHERE u.course_id = ?
     GROUP BY u.id, u.unit_number, u.title, u.description
     ORDER BY u.unit_number",
    [$learnerId, $learner['course_id']]
);

// Get recent submissions
$submissions = $db->fetchAll(
    "SELECT s.id, s.submission_type, s.submitted_at, s.status, s.score, s.max_score,
            l.title as lesson_title,
            un.title as unit_title
     FROM submissions s
     JOIN lessons l ON s.lesson_id = l.id
     JOIN units un ON l.unit_id = un.id
     WHERE s.user_id = ? AND un.course_id = ?
     ORDER BY s.submitted_at DESC
     LIMIT 20",
    [$learnerId, $learner['course_id']]
);

// Get recent activity
$activity = $db->fetchAll(
    "SELECT al.action, al.entity_type, al.details, al.created_at
     FROM audit_log al
     WHERE al.user_id = ?
     ORDER BY al.created_at DESC
     LIMIT 15",
    [$learnerId]
);

// Calculate overall progress
$totalLessons = $db->fetchOne(
    "SELECT COUNT(*) as count FROM lessons WHERE unit_id IN (SELECT id FROM units WHERE course_id = ?)",
    [$learner['course_id']]
)['count'];

$completedLessons = $db->fetchOne(
    "SELECT COUNT(*) as count FROM progress WHERE user_id = ? AND status = 'completed' AND lesson_id IN (SELECT id FROM lessons WHERE unit_id IN (SELECT id FROM units WHERE course_id = ?))",
    [$learnerId, $learner['course_id']]
)['count'];

$overallProgress = $totalLessons > 0 ? round(($completedLessons / $totalLessons) * 100) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($learner['first_name'] . ' ' . $learner['last_name']); ?> - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .learner-header {
            background: linear-gradient(135deg, #2c3e50, #34495e) !important;
            color: white !important;
            padding: 2rem;
            border-radius: var(--border-radius);
            margin-bottom: 2rem;
        }
        .learner-header *,
        .learner-header h2,
        .learner-header p,
        .learner-header strong,
        .learner-header div {
            color: white !important;
            text-shadow: 0 1px 2px rgba(0,0,0,0.2);
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-top: 1rem;
        }
        .stat-box {
            background: rgba(255,255,255,0.2);
            padding: 1rem;
            border-radius: var(--border-radius);
            text-align: center;
            border: 1px solid rgba(255,255,255,0.3);
        }
        .stat-box h3 {
            font-size: 2rem;
            margin: 0.5rem 0;
            color: white;
            font-weight: 700;
        }
        .stat-box div {
            color: white;
            font-weight: 600;
        }
        .progress-bar {
            background: #e0e0e0;
            border-radius: 10px;
            height: 25px;
            overflow: hidden;
            margin: 0.5rem 0;
        }
        .progress-fill {
            background: linear-gradient(90deg, #27ae60, #2ecc71);
            height: 100%;
            transition: width 0.3s;
        }
        .unit-card {
            background: #f8f9fa;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        .unit-card h3 {
            color: #2c3e50 !important;
            margin: 0 0 0.5rem 0;
        }
        .unit-card p,
        .unit-card small {
            color: #5a6c7d !important;
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .badge-pending { background: #f39c12; color: white; }
        .badge-approved { background: #27ae60; color: white; }
        .badge-rejected { background: #e74c3c; color: white; }
        .badge-resubmit { background: #e67e22; color: white; }
        table { width: 100%; border-collapse: collapse; }
        th { background: var(--primary-color); color: white; padding: 0.75rem; text-align: left; font-weight: 600; }
        td { padding: 0.75rem; border-bottom: 1px solid var(--border-color); color: #2c3e50; }
        td strong { color: #2c3e50; }
        tr:hover { background: var(--hover-bg); }
        /* Ensure all card content is visible */
        .card {
            background: white;
            color: #2c3e50;
        }
        .card-title {
            color: #2c3e50 !important;
        }
        .card-body {
            color: #2c3e50;
        }
        .card-body p,
        .card-body ul,
        .card-body li,
        .card-body small,
        .text-muted {
            color: #5a6c7d !important;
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
                    <h1>Learner Details</h1>
                </div>
                <div class="header-actions">
                    <a href="learners.php" class="btn btn-secondary">← Back to Learners</a>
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
                <!-- Learner Header -->
                <div class="learner-header">
                    <h2 style="margin: 0 0 0.5rem 0;"><?php echo escape($learner['first_name'] . ' ' . $learner['last_name']); ?></h2>
                    <p style="margin: 0 0 1rem 0; opacity: 0.9;">
                        📧 <?php echo escape($learner['email']); ?> | 
                        📅 Enrolled: <?php echo formatDate($learner['enrolled_at']); ?>
                    </p>
                    <p style="margin: 0 0 1rem 0;">
                        <strong>Course:</strong> <?php echo escape($learner['course_title']); ?> (Level <?php echo $learner['level']; ?> - <?php echo escape($learner['provider']); ?>)
                    </p>
                    <?php if ($learner['assessor_id']): ?>
                    <p style="margin: 0; opacity: 0.9;">
                        <strong>Assessor:</strong> <?php echo escape($learner['assessor_first'] . ' ' . $learner['assessor_last']); ?>
                    </p>
                    <?php endif; ?>
                    
                    <div class="stats-grid">
                        <div class="stat-box">
                            <div>Overall Progress</div>
                            <h3><?php echo $overallProgress; ?>%</h3>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $overallProgress; ?>%"></div>
                            </div>
                        </div>
                        <div class="stat-box">
                            <div>Lessons Completed</div>
                            <h3><?php echo $completedLessons; ?> / <?php echo $totalLessons; ?></h3>
                        </div>
                        <div class="stat-box">
                            <div>Submissions</div>
                            <h3><?php echo count($submissions); ?></h3>
                        </div>
                        <div class="stat-box">
                            <div>Units</div>
                            <h3><?php echo count($units); ?></h3>
                        </div>
                    </div>
                </div>

                <!-- Unit Progress -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">📚 Unit Progress</h2>
                    </div>
                    <div class="card-body">
                        <?php foreach ($units as $unit): ?>
                        <?php
                        $unitProgress = $unit['total_lessons'] > 0 ?
                            round(($unit['lessons_completed'] / $unit['total_lessons']) * 100) : 0;
                        ?>
                        <div class="unit-card">
                            <h3>Unit <?php echo $unit['unit_number']; ?>: <?php echo escape($unit['title']); ?></h3>
                            <p class="text-muted"><?php echo escape($unit['description']); ?></p>
                            <div class="progress-bar">
                                <div class="progress-fill" style="width: <?php echo $unitProgress; ?>%"></div>
                            </div>
                            <small>
                                <?php echo $unit['lessons_completed']; ?> of <?php echo $unit['total_lessons']; ?> lessons completed (<?php echo $unitProgress; ?>%)
                            </small>
                        </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Recent Submissions -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">📝 Recent Submissions</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($submissions) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Date</th>
                                    <th>Unit/Lesson</th>
                                    <th>Type</th>
                                    <th>Status</th>
                                    <th>Score</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($submissions as $submission): ?>
                                <tr>
                                    <td><?php echo formatDateTime($submission['submitted_at']); ?></td>
                                    <td>
                                        <strong><?php echo escape($submission['unit_title']); ?></strong><br>
                                        <small><?php echo escape($submission['lesson_title']); ?></small>
                                    </td>
                                    <td><?php echo ucfirst($submission['submission_type']); ?></td>
                                    <td>
                                        <span class="badge badge-<?php echo $submission['status']; ?>">
                                            <?php echo ucfirst($submission['status']); ?>
                                        </span>
                                    </td>
                                    <td>
                                        <?php if ($submission['score'] !== null): ?>
                                            <?php echo $submission['score']; ?><?php echo $submission['max_score'] ? ' / ' . $submission['max_score'] : ''; ?>
                                        <?php else: ?>
                                            <span class="text-muted">Not graded</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p class="text-center text-muted" style="padding: 2rem;">No submissions yet.</p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Activity -->
                <?php if (count($activity) > 0): ?>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">📋 Recent Activity</h2>
                    </div>
                    <div class="card-body">
                        <ul style="list-style: none; padding: 0; margin: 0;">
                            <?php foreach ($activity as $act): ?>
                            <li style="padding: 0.5rem 0; border-bottom: 1px solid var(--border-color);">
                                <strong><?php echo ucfirst(str_replace('_', ' ', $act['action'])); ?></strong>
                                <?php if ($act['details']): ?>
                                - <?php echo escape($act['details']); ?>
                                <?php endif; ?>
                                <br>
                                <small class="text-muted"><?php echo formatDateTime($act['created_at']); ?></small>
                            </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
