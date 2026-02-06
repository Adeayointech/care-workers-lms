<?php
/**
 * Course Enrollment Page - Select Level and Provider
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

// Require learner authentication
requireRole('learner');

$userId = getCurrentUserId();
$userName = getCurrentUserName();
$db = db();

// Check if user already has an enrollment
$existingEnrollment = $db->fetchOne(
    "SELECT id FROM enrollments WHERE user_id = ?",
    [$userId]
);

if ($existingEnrollment) {
    header('Location: dashboard.php');
    exit;
}

$error = '';
$success = '';
$selectedLevel = $_GET['level'] ?? $_POST['level'] ?? '';
$step = (!empty($selectedLevel)) ? 2 : 1;

// Handle course enrollment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['course_id'])) {
    $courseId = (int)($_POST['course_id'] ?? 0);

    if ($courseId === 0) {
        $error = 'Please select a course';
    } else {
        try {
            // Create enrollment with pending status
            $db->query(
                "INSERT INTO enrollments (user_id, course_id, status)
                 VALUES (?, ?, 'pending')",
                [$userId, $courseId]
            );

            logAudit($userId, 'course_enrollment', 'enrollment', $db->lastInsertId(), "Enrolled in course ID: $courseId");

            // Redirect to dashboard with pending message
            header('Location: dashboard.php');
            exit;

        } catch (Exception $e) {
            error_log('Enrollment error: ' . $e->getMessage());
            $error = 'Enrollment failed. Please try again.';
        }
    }
}

// Get courses based on selected level
$courses = [];
if ($step === 2) {
    $courses = $db->fetchAll(
        "SELECT id, title, provider, description 
         FROM courses 
         WHERE level = ? AND is_active = 1 
         ORDER BY provider, title",
        [$selectedLevel]
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enroll in Course - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/login.css">
    <style>
        .level-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
            margin: 2rem 0;
        }
        .level-card {
            background: var(--card-bg);
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 2rem 1rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            color: inherit;
        }
        .level-card:hover {
            border-color: var(--primary-color);
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        .level-number {
            font-size: 3rem;
            font-weight: bold;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        .level-title {
            font-size: 1rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        .course-card {
            background: var(--card-bg);
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
            cursor: pointer;
            transition: all 0.3s ease;
        }
        .course-card:hover {
            border-color: var(--primary-color);
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        .course-card input[type="radio"] {
            margin-right: 1rem;
            transform: scale(1.3);
        }
        .course-provider {
            display: inline-block;
            background: var(--primary-color);
            color: white;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
        }
        .course-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin: 0.5rem 0;
        }
        .course-description {
            color: var(--text-secondary);
            font-size: 0.9rem;
        }
    </style>
</head>
<body class="login-page">
    <div class="login-container" style="max-width: 800px;">
        <div class="login-card">
            <div class="login-header">
                <h1>📚 Enroll in a Course</h1>
                <p>
                    <?php if ($step === 1): ?>
                        Step 1: Select your course level
                    <?php else: ?>
                        Step 2: Select your course provider
                    <?php endif; ?>
                </p>
            </div>

            <?php if ($error): ?>
                <div class="alert alert-error">
                    <?php echo escape($error); ?>
                </div>
            <?php endif; ?>

            <?php if ($step === 1): ?>
                <!-- Step 1: Level Selection -->
                <div class="level-grid">
                    <a href="?level=2" class="level-card">
                        <div class="level-number">2</div>
                        <div class="level-title">Level 2</div>
                    </a>
                    <a href="?level=3" class="level-card">
                        <div class="level-number">3</div>
                        <div class="level-title">Level 3</div>
                    </a>
                    <a href="?level=4" class="level-card">
                        <div class="level-number">4</div>
                        <div class="level-title">Level 4</div>
                    </a>
                    <a href="?level=5" class="level-card">
                        <div class="level-number">5</div>
                        <div class="level-title">Level 5</div>
                    </a>
                </div>

            <?php else: ?>
                <!-- Step 2: Course Selection -->
                <form method="POST" action="">
                    <input type="hidden" name="level" value="<?php echo escape($selectedLevel); ?>">
                    
                    <p style="margin-bottom: 1.5rem; color: var(--text-secondary);">
                        <a href="enroll_course.php" style="color: var(--primary-color);">← Back to level selection</a>
                        <br><br>
                        <strong>Level <?php echo escape($selectedLevel); ?> Courses</strong> - Choose your course provider:
                    </p>

                    <?php if (empty($courses)): ?>
                        <div class="alert alert-info">
                            No courses available for Level <?php echo escape($selectedLevel); ?>
                        </div>
                    <?php else: ?>
                        <?php foreach ($courses as $course): ?>
                            <label class="course-card" for="course_<?php echo $course['id']; ?>">
                                <input 
                                    type="radio" 
                                    name="course_id" 
                                    id="course_<?php echo $course['id']; ?>" 
                                    value="<?php echo $course['id']; ?>"
                                    required
                                >
                                <div style="display: inline-block; width: calc(100% - 2rem);">
                                    <span class="course-provider"><?php echo escape($course['provider']); ?></span>
                                    <div class="course-title"><?php echo escape($course['title']); ?></div>
                                    <div class="course-description"><?php echo escape($course['description']); ?></div>
                                </div>
                            </label>
                        <?php endforeach; ?>

                        <button type="submit" class="btn btn-primary btn-block" style="margin-top: 1.5rem;">
                            Submit Enrollment Request
                        </button>
                    <?php endif; ?>
                </form>
            <?php endif; ?>

            <div class="login-footer" style="margin-top: 2rem;">
                <p><a href="dashboard.php" style="color: var(--primary-color); font-weight: 600;">← Back to Dashboard</a></p>
            </div>
        </div>
    </div>
</body>
</html>
