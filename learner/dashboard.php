<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * Learner Dashboard
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

// Require learner authentication
requireRole('learner');

$userId = getCurrentUserId();
$userName = getCurrentUserName();

// Get user's enrolled course and units
$db = db();

// Get enrollment
$enrollment = $db->fetchOne(
    "SELECT e.*, c.title as course_title 
     FROM enrollments e 
     JOIN courses c ON e.course_id = c.id 
     WHERE e.user_id = ? AND e.status = 'active'
     LIMIT 1",
    [$userId]
);

if (!$enrollment) {
    header("Location: enroll.php");
    exit;
}

$courseId = $enrollment['course_id'];

// Get units with lessons
$units = $db->fetchAll(
    "SELECT * FROM units WHERE course_id = ? ORDER BY sort_order, unit_number",
    [$courseId]
);

// Get all lessons with progress
$lessons = [];
foreach ($units as $unit) {
    $unitLessons = $db->fetchAll(
        "SELECT l.*, 
                COALESCE(p.status, 'not_started') as progress_status,
                p.completed_at
         FROM lessons l
         LEFT JOIN progress p ON l.id = p.lesson_id AND p.user_id = ?
         WHERE l.unit_id = ? AND l.is_published = 1
         ORDER BY l.sort_order",
        [$userId, $unit['id']]
    );
    $lessons[$unit['id']] = $unitLessons;
}

// Calculate overall progress
$totalLessons = 0;
$completedLessons = 0;
foreach ($lessons as $unitLessons) {
    foreach ($unitLessons as $lesson) {
        $totalLessons++;
        if ($lesson['progress_status'] === 'completed') {
            $completedLessons++;
        }
    }
}
$overallProgress = calculateProgress($completedLessons, $totalLessons);

// Get last accessed lesson
$lastLesson = $db->fetchOne(
    "SELECT l.*, u.title as unit_title, p.last_accessed
     FROM progress p
     JOIN lessons l ON p.lesson_id = l.id
     JOIN units u ON l.unit_id = u.id
     WHERE p.user_id = ?
     ORDER BY p.last_accessed DESC
     LIMIT 1",
    [$userId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Learning - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/content.css">
    <style>
        /* Ensure navigation links are clickable */
        .unit-link {
            cursor: pointer !important;
            pointer-events: auto !important;
            display: block;
            text-decoration: none;
        }
        .unit-link:hover {
            background: rgba(255,255,255,0.1);
        }
    </style>
</head>
<body>
    <div class="app-container">
        <!-- Left Navigation -->
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2><?php echo escape($enrollment['course_title']); ?></h2>
                <div class="progress-bar mt-1">
                    <div class="progress-fill" style="width: <?php echo $overallProgress; ?>%"></div>
                </div>
                <small class="text-muted"><?php echo $overallProgress; ?>% Complete</small>
            </div>
            
            <nav class="sidebar-nav">
                <?php foreach ($units as $index => $unit): ?>
                    <?php 
                    $unitLessons = $lessons[$unit['id']] ?? [];
                    $unitCompleted = 0;
                    $unitTotal = count($unitLessons);
                    foreach ($unitLessons as $lesson) {
                        if ($lesson['progress_status'] === 'completed') {
                            $unitCompleted++;
                        }
                    }
                    $unitProgress = calculateProgress($unitCompleted, $unitTotal);
                    ?>
                    
                    <div class="unit-item">
                        <div class="unit-header <?php echo $index === 0 ? 'active' : ''; ?>">
                            <span class="unit-toggle <?php echo $index === 0 ? 'expanded' : ''; ?>">▸</span>
                            <div class="unit-info">
                                <div class="unit-number">Unit <?php echo $unit['unit_number']; ?></div>
                                <div class="unit-title"><?php echo escape($unit['title']); ?></div>
                            </div>
                            <?php if ($unitProgress > 0): ?>
                                <span class="unit-progress"><?php echo $unitProgress; ?>%</span>
                            <?php endif; ?>
                        </div>
                        
                        <div class="unit-lessons <?php echo $index === 0 ? 'expanded' : ''; ?>">
                            <?php foreach ($unitLessons as $lesson): ?>
                                <div class="lesson-item <?php echo $lesson['progress_status']; ?>" 
                                     data-lesson-id="<?php echo $lesson['id']; ?>">
                                    <span class="lesson-title">
                                        <?php echo escape($lesson['title']); ?>
                                    </span>
                                    <span class="lesson-status <?php echo $lesson['progress_status']; ?>">
                                        <?php if ($lesson['progress_status'] === 'completed'): ?>
                                            Completed
                                        <?php elseif ($lesson['progress_status'] === 'in_progress'): ?>
                                            •
                                        <?php endif; ?>
                                    </span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </nav>
        </aside>
        </aside>
        
        <!-- Main Content -->
        <main class="main-content">
            <header class="top-header">
                <div class="header-title">
                    <h1>My Learning</h1>
                </div>
                <div class="header-actions">
                    <a href="profile.php" class="btn btn-secondary" style="margin-right: 0.5rem;">👤 My Profile</a>
                    <a href="messages.php" class="btn btn-secondary" style="margin-right: 0.5rem;">💬 Messages</a>
                    <div class="user-info">
                        <div class="user-avatar">
                            <?php echo getUserInitials(explode(' ', $userName)[0] ?? 'U', explode(' ', $userName)[1] ?? 'U'); ?>
                        </div>
                        <span class="user-name"><?php echo escape($userName); ?></span>
                    </div>
                    <a href="../logout.php" class="btn btn-secondary">Logout</a>
                </div>
            </header>
            
            <div class="content-area">
                <!-- Welcome Card -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">Welcome back, <?php echo escape(explode(' ', $userName)[0]); ?>!</h2>
                    </div>
                    <div class="card-body">
                        <p>You're <?php echo $overallProgress; ?>% through the <?php echo escape($enrollment['course_title']); ?>.</p>
                        
                        <?php if ($lastLesson): ?>
                            <div class="alert alert-info">
                                <strong>Continue Learning:</strong> 
                                You were last viewing <em><?php echo escape($lastLesson['title']); ?></em> 
                                in <?php echo escape($lastLesson['unit_title']); ?>
                                <br>
                                <small>Last accessed: <?php echo formatDateTime($lastLesson['last_accessed']); ?></small>
                            </div>
                        <?php endif; ?>
                        
                        <div class="progress-stats">
                            <p><strong><?php echo $completedLessons; ?></strong> of <strong><?php echo $totalLessons; ?></strong> lessons completed</p>
                        </div>
                    </div>
                </div>
                
                <!-- Lesson Content Area (populated via JavaScript) -->
                <div class="lesson-content">
                    <div class="card">
                        <div class="card-body text-center">
                            <p class="text-muted">Select a lesson from the navigation to begin learning</p>
                        </div>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <script src="../assets/js/main.js"></script>
</body>
</html>
