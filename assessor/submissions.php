<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * Pending Submissions/Reviews Page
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

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $action = $_POST['action'];
    $submissionId = (int)$_POST['submission_id'];
    
    if ($action === 'approve') {
        $grade = (int)$_POST['grade'];
        $feedback = sanitize($_POST['feedback'] ?? '');
        
        $db->query(
            "UPDATE submissions SET status = 'approved', score = ?, reviewed_at = NOW(), reviewed_by = ? WHERE id = ?",
            [$grade, $userId, $submissionId]
        );
        
        // Add feedback
        if (!empty($feedback)) {
            $submissionData = $db->fetchOne("SELECT user_id, lesson_id FROM submissions WHERE id = ?", [$submissionId]);
            $db->query(
                "INSERT INTO feedback (submission_id, assessor_id, feedback_text, created_at) VALUES (?, ?, ?, NOW())",
                [$submissionId, $userId, $feedback]
            );
        }
        
        $message = "Submission approved successfully!";
        $messageType = "success";
    } elseif ($action === 'reject') {
        $feedback = sanitize($_POST['feedback'] ?? '');
        
        $db->query(
            "UPDATE submissions SET status = 'rejected', reviewed_at = NOW(), reviewed_by = ? WHERE id = ?",
            [$userId, $submissionId]
        );
        
        // Add feedback
        if (!empty($feedback)) {
            $submissionData = $db->fetchOne("SELECT user_id, lesson_id FROM submissions WHERE id = ?", [$submissionId]);
            $db->query(
                "INSERT INTO feedback (submission_id, assessor_id, feedback_text, created_at) VALUES (?, ?, ?, NOW())",
                [$submissionId, $userId, $feedback]
            );
        }
        
        $message = "Submission rejected. Feedback sent to learner.";
        $messageType = "warning";
    }
}

// Get pending submissions
if ($userRole === 'admin') {
    $submissions = $db->fetchAll(
        "SELECT s.id, s.submission_type, s.submitted_at, s.content as submission_content,
                u.id as user_id, u.first_name, u.last_name, u.email,
                l.id as lesson_id, l.title as lesson_title, l.lesson_number, l.content_type,
                un.title as unit_title,
                c.title as course_title
         FROM submissions s
         JOIN users u ON s.user_id = u.id
         JOIN lessons l ON s.lesson_id = l.id
         JOIN units un ON l.unit_id = un.id
         JOIN courses c ON un.course_id = c.id
         WHERE s.status = 'pending'
         ORDER BY s.submitted_at ASC"
    );
} else {
    $submissions = $db->fetchAll(
        "SELECT s.id, s.submission_type, s.submitted_at, s.content as submission_content,
                u.id as user_id, u.first_name, u.last_name, u.email,
                l.id as lesson_id, l.title as lesson_title, l.lesson_number, l.content_type,
                un.title as unit_title,
                c.title as course_title
         FROM submissions s
         JOIN users u ON s.user_id = u.id
         JOIN lessons l ON s.lesson_id = l.id
         JOIN units un ON l.unit_id = un.id
         JOIN courses c ON un.course_id = c.id
         JOIN enrollments e ON u.id = e.user_id AND e.course_id = c.id
         WHERE e.assessor_id = ? AND s.status = 'pending'
         ORDER BY s.submitted_at ASC",
        [$userId]
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pending Reviews - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .submission-card {
            background: white;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
            padding: 1.5rem;
            margin-bottom: 1rem;
        }
        .submission-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid var(--border-color);
        }
        .submission-info {
            flex: 1;
        }
        .submission-meta {
            text-align: right;
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .badge-assignment { background: #3498db; color: white; }
        .badge-quiz { background: #9b59b6; color: white; }
        .review-form {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: var(--border-radius);
            margin-top: 1rem;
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
                    <a href="learners.php" class="unit-header">
                        <span class="unit-title">👥 My Learners</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="submissions.php" class="unit-header active">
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
                    <h1>Pending Reviews</h1>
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
                <?php if (isset($message)): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <?php echo escape($message); ?>
                </div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">📝 Submissions Awaiting Review (<?php echo count($submissions); ?>)</h2>
                    </div>
                    <div class="card-body">
                        <?php if (count($submissions) > 0): ?>
                            <?php foreach ($submissions as $submission): ?>
                            <div class="submission-card">
                                <div class="submission-header">
                                    <div class="submission-info">
                                        <h3 style="margin: 0 0 0.5rem 0;">
                                            <?php echo escape($submission['first_name'] . ' ' . $submission['last_name']); ?>
                                        </h3>
                                        <p style="margin: 0 0 0.5rem 0;">
                                            <strong><?php echo escape($submission['course_title']); ?></strong> →
                                            <?php echo escape($submission['unit_title']); ?> →
                                            <?php echo escape($submission['lesson_title']); ?>
                                        </p>
                                        <span class="badge badge-<?php echo $submission['submission_type']; ?>">
                                            <?php echo ucfirst($submission['submission_type']); ?>
                                        </span>
                                    </div>
                                    <div class="submission-meta">
                                        <small class="text-muted">Submitted:</small><br>
                                        <strong><?php echo formatDateTime($submission['submitted_at']); ?></strong>
                                    </div>
                                </div>

                                <div style="margin-bottom: 1rem;">
                                    <strong>Submission Content:</strong>
                                    <div style="background: white; padding: 1rem; border: 1px solid var(--border-color); border-radius: 4px; margin-top: 0.5rem;">
                                        <?php echo nl2br(escape($submission['submission_content'])); ?>
                                    </div>
                                </div>

                                <div class="review-form">
                                    <form method="POST" style="display: grid; gap: 1rem;">
                                        <input type="hidden" name="submission_id" value="<?php echo $submission['id']; ?>">
                                        
                                        <div>
                                            <label><strong>Grade (0-100):</strong></label>
                                            <input type="number" name="grade" min="0" max="100" class="form-control" style="width: 150px;">
                                        </div>
                                        
                                        <div>
                                            <label><strong>Feedback:</strong></label>
                                            <textarea name="feedback" rows="3" class="form-control" placeholder="Provide feedback to the learner..."></textarea>
                                        </div>
                                        
                                        <div style="display: flex; gap: 0.5rem;">
                                            <button type="submit" name="action" value="approve" class="btn btn-success">✓ Approve</button>
                                            <button type="submit" name="action" value="reject" class="btn btn-danger">✗ Reject & Request Resubmission</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                        <p class="text-center text-muted" style="padding: 2rem;">
                            No pending submissions to review. All caught up! 🎉
                        </p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
</body>
</html>

