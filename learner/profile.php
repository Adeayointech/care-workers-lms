<?php
header('Content-Type: text/html; charset=utf-8');
ini_set('display_errors', 1);
error_reporting(E_ALL);
/**
 * Learner Overview/Profile Dashboard
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

requireRole('learner');

$userId = getCurrentUserId();
$db = db();

// Get user info
$user = $db->fetchOne(
    "SELECT u.*, e.course_id, e.status as enrollment_status, e.enrolled_at,
            c.title as course_title, c.level
     FROM users u
     LEFT JOIN enrollments e ON u.id = e.user_id
     LEFT JOIN courses c ON e.course_id = c.id
     WHERE u.id = ?",
    [$userId]
);

if (!$user) {
    die("User profile not found.");
}

// Get overall progress
$courseId = $user['course_id'] ?? 0;
$progressStats = $db->fetchOne(
    "SELECT 
        COUNT(DISTINCT l.id) as total_lessons,
        COUNT(DISTINCT CASE WHEN p.status = 'completed' THEN l.id END) as completed_lessons,
        COUNT(DISTINCT CASE WHEN p.status = 'in_progress' THEN l.id END) as in_progress_lessons
     FROM lessons l
     JOIN units un ON l.unit_id = un.id
     LEFT JOIN progress p ON l.id = p.lesson_id AND p.user_id = ?
     WHERE un.course_id = ? AND l.is_published = 1",
    [$userId, $courseId]
);

// Ensure we have valid data
if (!$progressStats) {
    $progressStats = ['total_lessons' => 0, 'completed_lessons' => 0, 'in_progress_lessons' => 0];
}

$overallProgress = $progressStats['total_lessons'] > 0 
    ? round(($progressStats['completed_lessons'] / $progressStats['total_lessons']) * 100) 
    : 0;

// Get submissions
$submissions = $db->fetchAll(
    "SELECT s.*, l.title as lesson_title, un.title as unit_title,
            CONCAT(a.first_name, ' ', a.last_name) as reviewer_name
     FROM submissions s
     JOIN lessons l ON s.lesson_id = l.id
     JOIN units un ON l.unit_id = un.id
     LEFT JOIN users a ON s.reviewed_by = a.id
     WHERE s.user_id = ?
     ORDER BY s.submitted_at DESC
     LIMIT 10",
    [$userId]
);

// Ensure arrays are not null
$submissions = $submissions ?: [];

// Get recent feedback
$recentFeedback = $db->fetchAll(
    "SELECT f.*, l.title as lesson_title,
            CONCAT(u.first_name, ' ', u.last_name) as assessor_name
     FROM feedback f
     JOIN submissions s ON f.submission_id = s.id
     JOIN lessons l ON s.lesson_id = l.id
     JOIN users u ON f.assessor_id = u.id
     WHERE s.user_id = ?
     ORDER BY f.created_at DESC
     LIMIT 5",
    [$userId]
);

$recentFeedback = $recentFeedback ?: [];

// Get quiz results
try {
    $quizResults = $db->fetchAll(
        "SELECT qa.*, l.title as lesson_title
         FROM quiz_attempts qa
         JOIN lessons l ON qa.lesson_id = l.id
         WHERE qa.user_id = ?
         ORDER BY qa.completed_at DESC
         LIMIT 5",
        [$userId]
    );
} catch (Exception $e) {
    $quizResults = [];
}

$quizResults = $quizResults ?: [];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .profile-header {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            gap: 2rem;
        }
        .profile-avatar {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: rgba(255,255,255,0.3);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            font-weight: bold;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .stat-box {
            background: white;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .stat-number {
            font-size: 2rem;
            font-weight: bold;
            color: #3498db;
        }
        .submission-item {
            padding: 1rem;
            margin: 0.5rem 0;
            background: white;
            border-radius: 4px;
            border-left: 4px solid #3498db;
        }
        .feedback-item {
            padding: 1rem;
            margin: 0.5rem 0;
            background: #fff3cd;
            border-radius: 4px;
            border-left: 4px solid #f39c12;
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Sidebar remains same as dashboard.php -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>My Learning</h2>
            </div>
            <nav class="sidebar-nav">
                <div class="unit-item">
                    <a href="dashboard.php" class="unit-header">
                        <span class="unit-title">📚 Course Content</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="profile.php" class="unit-header active">
                        <span class="unit-title">👤 My Profile</span>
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
                    <h1>My Profile</h1>
                </div>
                <div class="header-actions">
                    <a href="../logout.php" class="btn btn-secondary">Logout</a>
                </div>
            </header>

            <div class="content-area">
                <!-- Profile Header -->
                <div class="profile-header">
                    <div class="profile-avatar">
                        <?php echo strtoupper(substr($user['first_name'] ?? 'U', 0, 1) . substr($user['last_name'] ?? 'U', 0, 1)); ?>
                    </div>
                    <div>
                        <h2><?php echo escape(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')); ?></h2>
                        <p style="margin: 0.5rem 0;"><strong>Email:</strong> <?php echo escape($user['email'] ?? 'N/A'); ?></p>
                        <?php if (!empty($user['course_title'])): ?>
                            <p style="margin: 0.5rem 0;"><strong>Course:</strong> <?php echo escape($user['course_title']); ?> (Level <?php echo $user['level'] ?? 'N/A'; ?>)</p>
                        <?php endif; ?>
                        <?php if (!empty($user['enrolled_at'])): ?>
                            <p style="margin: 0.5rem 0;"><strong>Enrolled:</strong> <?php echo date('M d, Y', strtotime($user['enrolled_at'])); ?></p>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Stats Grid -->
                <div class="stats-grid">
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $overallProgress; ?>%</div>
                        <p>Overall Progress</p>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $progressStats['completed_lessons'] ?? 0; ?></div>
                        <p>Lessons Completed</p>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo $progressStats['in_progress_lessons'] ?? 0; ?></div>
                        <p>In Progress</p>
                    </div>
                    <div class="stat-box">
                        <div class="stat-number"><?php echo count($submissions); ?></div>
                        <p>Submissions</p>
                    </div>
                </div>

                <!-- Submissions Status -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">📝 My Submissions</h2>
                    </div>
                    <div class="card-body">
                        <?php if (empty($submissions)): ?>
                            <p class="text-muted">No submissions yet.</p>
                        <?php else: ?>
                            <?php foreach ($submissions as $sub): ?>
                                <div class="submission-item">
                                    <div style="display: flex; justify-content: space-between; align-items: center;">
                                        <div>
                                            <strong><?php echo escape($sub['lesson_title']); ?></strong>
                                            <br>
                                            <small><?php echo escape($sub['unit_title']); ?></small>
                                            <br>
                                            <small>Submitted: <?php echo date('M d, Y g:i A', strtotime($sub['submitted_at'])); ?></small>
                                        </div>
                                        <div style="text-align: right;">
                                            <span class="badge" style="background: 
                                                <?php 
                                                echo $sub['status'] === 'approved' ? '#27ae60' : 
                                                    ($sub['status'] === 'rejected' ? '#e74c3c' : 
                                                    ($sub['status'] === 'resubmit' ? '#f39c12' : '#95a5a6')); 
                                                ?>;color:white;padding:0.25rem 0.75rem;border-radius:4px;">
                                                <?php echo ucfirst($sub['status']); ?>
                                            </span>
                                            <?php if ($sub['score']): ?>
                                                <br><strong style="color: #27ae60; font-size: 1.2rem;">
                                                    <?php echo $sub['score']; ?>/<?php echo $sub['max_score']; ?>
                                                </strong>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Recent Feedback -->
                <?php if (!empty($recentFeedback)): ?>
                    <div class="card" style="margin-top: 2rem;">
                        <div class="card-header">
                            <h2 class="card-title">💬 Recent Feedback</h2>
                        </div>
                        <div class="card-body">
                            <?php foreach ($recentFeedback as $fb): ?>
                                <div class="feedback-item">
                                    <strong><?php echo escape($fb['lesson_title']); ?></strong>
                                    <br>
                                    <small><strong><?php echo escape($fb['assessor_name']); ?></strong> - <?php echo date('M d, Y', strtotime($fb['created_at'])); ?></small>
                                    <p style="margin-top: 0.5rem;"><?php echo nl2br(escape($fb['feedback_text'])); ?></p>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Quiz Results -->
                <?php if (!empty($quizResults)): ?>
                    <div class="card" style="margin-top: 2rem;">
                        <div class="card-header">
                            <h2 class="card-title">❓ Recent Quiz Results</h2>
                        </div>
                        <div class="card-body">
                            <table class="data-table">
                                <thead>
                                    <tr>
                                        <th>Lesson</th>
                                        <th>Score</th>
                                        <th>Percentage</th>
                                        <th>Attempt</th>
                                        <th>Date</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($quizResults as $qr): ?>
                                        <tr>
                                            <td><?php echo escape($qr['lesson_title']); ?></td>
                                            <td><?php echo $qr['score']; ?>/<?php echo $qr['max_score']; ?></td>
                                            <td>
                                                <strong style="color: <?php echo ($qr['score']/$qr['max_score']*100) >= 60 ? '#27ae60' : '#e74c3c'; ?>">
                                                    <?php echo round(($qr['score']/$qr['max_score'])*100); ?>%
                                                </strong>
                                            </td>
                                            <td>Attempt #<?php echo $qr['attempt_number']; ?></td>
                                            <td><?php echo date('M d, Y', strtotime($qr['completed_at'])); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
