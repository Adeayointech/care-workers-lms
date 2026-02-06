<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * Course Enrollment Page for Learners
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

requireRole('learner');

$userId = getCurrentUserId();
$userName = getCurrentUserName();
$db = db();

// Handle enrollment request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['enroll_course'])) {
    $courseId = (int)$_POST['course_id'];
    
    // Check if already enrolled
    $existing = $db->fetchOne(
        "SELECT id FROM enrollments WHERE user_id = ? AND course_id = ?",
        [$userId, $courseId]
    );
    
    if ($existing) {
        $error = "You are already enrolled in this course.";
    } else {
        // Create enrollment with pending status
        $db->query(
            "INSERT INTO enrollments (user_id, course_id, status, enrolled_at) 
             VALUES (?, ?, 'pending', NOW())",
            [$userId, $courseId]
        );
        
        $successMessage = "Enrollment request submitted! Please wait for administrator approval.";
    }
}

// Get available courses
$courses = [];
try {
    $courses = $db->fetchAll(
        "SELECT c.id, c.title, c.level, c.provider, c.description, c.is_active, c.created_at,
                COUNT(DISTINCT u.id) as unit_count,
                COUNT(DISTINCT l.id) as lesson_count
         FROM courses c
         LEFT JOIN units u ON c.id = u.course_id
         LEFT JOIN lessons l ON u.id = l.unit_id AND l.is_published = 1
         WHERE c.is_active = 1
         GROUP BY c.id, c.title, c.level, c.provider, c.description, c.is_active, c.created_at
         ORDER BY c.level, c.title"
    );
} catch (Exception $e) {
    // No courses available
    $courses = [];
}
// Check if user has any enrollments (active or not)
$hasEnrollment = $db->fetchOne(
    "SELECT id FROM enrollments WHERE user_id = ?",
    [$userId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll in a Course - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .enroll-container {
            max-width: 1200px;
            margin: 2rem auto;
            padding: 2rem;
        }
        .welcome-banner {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem 2rem;
            border-radius: 12px;
            text-align: center;
            margin-bottom: 3rem;
        }
        .welcome-banner h1 {
            margin: 0 0 1rem 0;
            font-size: 2.5rem;
        }
        .welcome-banner p {
            font-size: 1.2rem;
            margin: 0;
            opacity: 0.95;
        }
        .course-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 2rem;
        }
        .course-card {
            background: white;
            border-radius: 12px;
            padding: 2rem;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            transition: transform 0.3s, box-shadow 0.3s;
        }
        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 12px rgba(0,0,0,0.15);
        }
        .course-level {
            display: inline-block;
            background: #667eea;
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            margin-bottom: 1rem;
        }
        .course-title {
            font-size: 1.5rem;
            margin: 0.5rem 0 1rem 0;
            color: #2c3e50;
        }
        .course-description {
            color: #7f8c8d;
            line-height: 1.6;
            margin-bottom: 1.5rem;
        }
        .course-stats {
            display: flex;
            gap: 1.5rem;
            margin-bottom: 1.5rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 8px;
        }
        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .stat-number {
            font-weight: bold;
            color: #667eea;
        }
        .enroll-btn {
            width: 100%;
            padding: 0.75rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: opacity 0.3s;
        }
        .enroll-btn:hover {
            opacity: 0.9;
        }
        .logout-section {
            text-align: center;
            margin-top: 3rem;
            padding-top: 2rem;
            border-top: 2px solid #e9ecef;
        }
    </style>
</head>
<body>
    <div class="enroll-container">
        <!-- Logout at top -->
        <div style="text-align: right; margin-bottom: 1rem;">
            <a href="../logout.php" class="btn btn-secondary">
                🚪 Logout
            </a>
        </div>

        <div class="welcome-banner">
            <h1>👋 Welcome, <?php echo escape(explode(' ', $userName)[0]); ?>!</h1>
            <p>Choose a course below to begin your learning journey</p>
        </div>

        <?php if (isset($successMessage)): ?>
            <div class="alert alert-success" style="margin-bottom: 2rem;">
                <?php echo $successMessage; ?>
            </div>
        <?php endif; ?>

        <?php if (isset($error)): ?>
            <div class="alert alert-danger" style="margin-bottom: 2rem;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <?php if (empty($courses)): ?>
            <div class="card">
                <div class="card-body text-center">
                    <h3>No Courses Available</h3>
                    <p class="text-muted">There are currently no courses available for enrollment. Please contact your administrator.</p>
                    <a href="../logout.php" class="btn btn-secondary" style="margin-top: 1rem;">Logout</a>
                </div>
            </div>
        <?php else: ?>
            <div class="course-grid">
                <?php foreach ($courses as $course): ?>
                    <div class="course-card">
                        <div class="course-level">
                            Level <?php echo $course['level']; ?>
                        </div>
                        <h2 class="course-title"><?php echo escape($course['title']); ?></h2>
                        <p class="course-description">
                            <?php echo escape($course['description'] ?? 'Comprehensive training program designed to help you achieve professional excellence.'); ?>
                        </p>
                        
                        <div class="course-stats">
                            <div class="stat-item">
                                <span>📚</span>
                                <span><span class="stat-number"><?php echo $course['unit_count']; ?></span> Units</span>
                            </div>
                            <div class="stat-item">
                                <span>📖</span>
                                <span><span class="stat-number"><?php echo $course['lesson_count']; ?></span> Lessons</span>
                            </div>
                        </div>

                        <form method="POST">
                            <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                            <button type="submit" name="enroll_course" class="enroll-btn">
                                📝 Enroll in This Course
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            </div>

            <div style="text-align: center; margin-top: 3rem; padding-top: 2rem; border-top: 2px solid #e9ecef;">
                <p style="color: #7f8c8d; margin: 0;">
                    Need help choosing? Contact your administrator for guidance.
                </p>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
