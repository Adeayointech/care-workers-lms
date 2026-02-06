<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * Assessor Dashboard
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

// Require assessor authentication
requireRole('assessor');

$userId = getCurrentUserId();
$userName = getCurrentUserName();

$db = db();

// Get learners assigned to this assessor
$learners = $db->fetchAll(
    "SELECT u.id, u.first_name, u.last_name, u.email, 
            e.enrolled_at, e.status as enrollment_status,
            c.title as course_title,
            COUNT(DISTINCT p.id) as total_progress,
            SUM(CASE WHEN p.status = 'completed' THEN 1 ELSE 0 END) as completed_lessons
     FROM users u
     JOIN enrollments e ON u.id = e.user_id
     JOIN courses c ON e.course_id = c.id
     LEFT JOIN progress p ON u.id = p.user_id
     WHERE e.assessor_id = ? AND e.status = 'active'
     GROUP BY u.id, u.first_name, u.last_name, u.email, e.enrolled_at, e.status, c.title
     ORDER BY u.last_name, u.first_name",
    [$userId]
);

// Get pending submissions
$pendingSubmissions = $db->fetchAll(
    "SELECT s.id, s.submission_type, s.submitted_at,
            u.first_name, u.last_name,
            l.title as lesson_title, l.lesson_number,
            un.title as unit_title
     FROM submissions s
     JOIN users u ON s.user_id = u.id
     JOIN lessons l ON s.lesson_id = l.id
     JOIN units un ON l.unit_id = un.id
     JOIN enrollments e ON u.id = e.user_id AND e.course_id = un.course_id
     WHERE e.assessor_id = ? AND s.status = 'pending'
     ORDER BY s.submitted_at DESC
     LIMIT 10",
    [$userId]
);

// Get recent activity
$recentActivity = $db->fetchAll(
    "SELECT al.action, al.created_at,
            u.first_name, u.last_name,
            al.entity_type, al.details
     FROM audit_log al
     JOIN users u ON al.user_id = u.id
     JOIN enrollments e ON u.id = e.user_id
     WHERE e.assessor_id = ? 
     AND al.action IN ('assignment_submit', 'quiz_submit', 'progress_update')
     ORDER BY al.created_at DESC
     LIMIT 15",
    [$userId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assessor Dashboard - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <div class="app-container">
        <!-- Left Navigation -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Assessor Panel</h2>
            </div>
            
            <nav class="sidebar-nav">
                <div class="unit-item">
                    <a href="dashboard.php" class="unit-header active">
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
                    <a href="reports.php" class="unit-header">
                        <span class="unit-title">📈 Reports</span>
                    </a>
                </div>
                
                <div class="unit-item">
                    <a href="messages.php" class="unit-header">
                        <span class="unit-title">💬 Messages</span>
                    </a>
                </div>
                
                <div class="unit-item">
                    <a href="view_submissions.php" class="unit-header">
                        <span class="unit-title">📄 Submissions</span>
                    </a>
                </div>
            </nav>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <div class="header-title">
                    <h1>Assessor Dashboard</h1>
                </div>
                <div class="header-actions">
                    <a href="messages.php" class="btn btn-primary" style="margin-right: 0.5rem;">💬 Messages</a>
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
                <!-- Statistics Cards -->
                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 1.5rem; margin-bottom: 2rem;">
                    <div class="card">
                        <div class="card-body text-center">
                            <h3 style="color: var(--primary-color); font-size: 2.5rem; margin: 0;"><?php echo count($learners); ?></h3>
                            <p class="text-muted" style="margin: 0;">Active Learners</p>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-body text-center">
                            <h3 style="color: var(--warning-color); font-size: 2.5rem; margin: 0;"><?php echo count($pendingSubmissions); ?></h3>
                            <p class="text-muted" style="margin: 0;">Pending Reviews</p>
                        </div>
                    </div>
                    
                    <div class="card">
                        <div class="card-body text-center">
                            <h3 style="color: var(--success-color); font-size: 2.5rem; margin: 0;">
                                <?php 
                                $totalCompleted = array_sum(array_column($learners, 'completed_lessons'));
                                echo $totalCompleted;
                                ?>
                            </h3>
                            <p class="text-muted" style="margin: 0;">Completed Lessons</p>
                        </div>
                    </div>
                </div>
                
                <!-- Pending Submissions -->
                <?php if (count($pendingSubmissions) > 0): ?>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">⚠️ Pending Reviews</h2>
                    </div>
                    <div class="card-body">
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="border-bottom: 2px solid var(--border-color);">
                                    <th style="text-align: left; padding: 0.75rem;">Learner</th>
                                    <th style="text-align: left; padding: 0.75rem;">Lesson</th>
                                    <th style="text-align: left; padding: 0.75rem;">Type</th>
                                    <th style="text-align: left; padding: 0.75rem;">Submitted</th>
                                    <th style="text-align: center; padding: 0.75rem;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($pendingSubmissions as $submission): ?>
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td style="padding: 0.75rem;">
                                        <?php echo escape($submission['first_name'] . ' ' . $submission['last_name']); ?>
                                    </td>
                                    <td style="padding: 0.75rem;">
                                        <strong><?php echo escape($submission['unit_title']); ?></strong><br>
                                        <small class="text-muted"><?php echo escape($submission['lesson_title']); ?></small>
                                    </td>
                                    <td style="padding: 0.75rem;">
                                        <?php echo ucfirst($submission['submission_type']); ?>
                                    </td>
                                    <td style="padding: 0.75rem;">
                                        <?php echo formatDateTime($submission['submitted_at']); ?>
                                    </td>
                                    <td style="padding: 0.75rem; text-align: center;">
                                        <a href="review_submission.php?id=<?php echo $submission['id']; ?>" class="btn btn-primary">Review</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <?php endif; ?>
                
                <!-- My Learners -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">👥 My Learners</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($learners) > 0): ?>
                        <table style="width: 100%; border-collapse: collapse;">
                            <thead>
                                <tr style="border-bottom: 2px solid var(--border-color);">
                                    <th style="text-align: left; padding: 0.75rem;">Name</th>
                                    <th style="text-align: left; padding: 0.75rem;">Email</th>
                                    <th style="text-align: left; padding: 0.75rem;">Course</th>
                                    <th style="text-align: center; padding: 0.75rem;">Progress</th>
                                    <th style="text-align: center; padding: 0.75rem;">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($learners as $learner): ?>
                                <?php 
                                $progress = $learner['total_progress'] > 0 ? 
                                    calculateProgress($learner['completed_lessons'], $learner['total_progress']) : 0;
                                ?>
                                <tr style="border-bottom: 1px solid var(--border-color);">
                                    <td style="padding: 0.75rem;">
                                        <?php echo escape($learner['first_name'] . ' ' . $learner['last_name']); ?>
                                    </td>
                                    <td style="padding: 0.75rem;">
                                        <?php echo escape($learner['email']); ?>
                                    </td>
                                    <td style="padding: 0.75rem;">
                                        <?php echo escape($learner['course_title']); ?>
                                    </td>
                                    <td style="padding: 0.75rem; text-align: center;">
                                        <div class="progress-bar">
                                            <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                                        </div>
                                        <small><?php echo $progress; ?>%</small>
                                    </td>
                                    <td style="padding: 0.75rem; text-align: center;">
                                        <a href="learner_detail.php?id=<?php echo $learner['id']; ?>" class="btn btn-secondary">View</a>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <p class="text-muted text-center">No learners assigned yet.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Recent Activity -->
                <?php if (count($recentActivity) > 0): ?>
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">📋 Recent Activity</h2>
                    </div>
                    <div class="card-body">
                        <ul style="list-style: none; padding: 0; margin: 0;">
                            <?php foreach ($recentActivity as $activity): ?>
                            <li style="padding: 0.5rem 0; border-bottom: 1px solid var(--border-color);">
                                <strong><?php echo escape($activity['first_name'] . ' ' . $activity['last_name']); ?></strong>
                                <?php 
                                $actionText = [
                                    'assignment_submit' => 'submitted an assignment',
                                    'quiz_submit' => 'completed a quiz',
                                    'progress_update' => 'updated their progress'
                                ];
                                echo $actionText[$activity['action']] ?? $activity['action'];
                                ?>
                                <br>
                                <small class="text-muted"><?php echo formatDateTime($activity['created_at']); ?></small>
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
