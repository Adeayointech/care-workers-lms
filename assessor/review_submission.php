<?php
/**
 * Review Individual Submission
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
$submissionId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = db();

if (!$submissionId) {
    header("Location: dashboard.php");
    exit;
}

// Handle review submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'];
    $feedback = sanitize($_POST['feedback'] ?? '');
    
    if ($action === 'approve') {
        $grade = !empty($_POST['grade']) ? (int)$_POST['grade'] : null;
        
        $db->query(
            "UPDATE submissions SET status = 'approved', score = ?, reviewed_at = NOW(), reviewed_by = ? WHERE id = ?",
            [$grade, $userId, $submissionId]
        );
        
        // Add feedback
        if (!empty($feedback)) {
            $db->query(
                "INSERT INTO feedback (submission_id, assessor_id, feedback_text, created_at) VALUES (?, ?, ?, NOW())",
                [$submissionId, $userId, $feedback]
            );
        }
        
        $message = "Submission approved successfully!";
        header("Location: submissions.php?message=" . urlencode($message));
        exit;
        
    } elseif ($action === 'reject') {
        $db->query(
            "UPDATE submissions SET status = 'rejected', reviewed_at = NOW(), reviewed_by = ? WHERE id = ?",
            [$userId, $submissionId]
        );
        
        // Add feedback
        if (!empty($feedback)) {
            $db->query(
                "INSERT INTO feedback (submission_id, assessor_id, feedback_text, created_at) VALUES (?, ?, ?, NOW())",
                [$submissionId, $userId, $feedback]
            );
        }
        
        $message = "Submission rejected.";
        header("Location: submissions.php?message=" . urlencode($message));
        exit;
    }
}

// Get submission details
$submission = $db->fetchOne(
    "SELECT s.*, 
            CONCAT(u.first_name, ' ', u.last_name) as learner_name, 
            u.email as learner_email,
            l.title as lesson_title, un.title as unit_title, un.unit_number, 
            c.title as course_title
     FROM submissions s
     JOIN users u ON s.user_id = u.id
     JOIN lessons l ON s.lesson_id = l.id
     JOIN units un ON l.unit_id = un.id
     JOIN courses c ON un.course_id = c.id
     WHERE s.id = ?",
    [$submissionId]
);

if (!$submission) {
    die("Submission not found");
}

// Get existing fCONCAT(u.first_name, ' ', u.last_name)k
$feedbacks = $db->fetchAll(
    "SELECT f.*, u.name as assessor_name 
     FROM feedback f
     JOIN users u ON f.assessor_id = u.id
     WHERE f.submission_id = ?
     ORDER BY f.created_at DESC",
    [$submissionId]
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Review Submission - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .submission-detail {
            max-width: 1000px;
            margin: 0 auto;
            padding: 2rem;
        }
        .learner-info {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        .submission-content {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .feedback-section {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        .action-buttons {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
        }
    </style>
</head>
<body>
    <div class="submission-detail">
        <a href="dashboard.php" class="btn btn-secondary" style="margin-bottom: 1rem;">← Back to Dashboard</a>
        <a href="messages.php?compose=<?php echo $submission['user_id']; ?>&submission=<?php echo $submission['id']; ?>" 
           class="btn btn-primary" style="margin-bottom: 1rem; margin-left: 0.5rem;">
            💬 Send Message to Learner
        </a>
        
        <div class="learner-info">
            <h1><?php echo escape($submission['learner_name']); ?></h1>
            <p style="margin: 0.5rem 0;">
                <strong>Email:</strong> <?php echo escape($submission['learner_email']); ?>
            </p>
            <p style="margin: 0.5rem 0;">
                <strong>Lesson:</strong> <?php echo escape($submission['lesson_title']); ?>
            </p>
            <p style="margin: 0.5rem 0;">
                <strong>Course:</strong> Unit <?php echo $submission['unit_number']; ?>: <?php echo escape($submission['unit_title']); ?> - <?php echo escape($submission['course_title']); ?>
            </p>
            <p style="margin: 0.5rem 0;">
                <strong>Submitted:</strong> <?php echo date('M d, Y g:i A', strtotime($submission['submitted_at'])); ?>
            </p>
            <p style="margin: 0.5rem 0;">
                <strong>Status:</strong> 
                <span style="background: rgba(255,255,255,0.3); padding: 0.25rem 0.75rem; border-radius: 4px;">
                    <?php echo ucfirst($submission['status']); ?>
                </span>
            </p>
        </div>

        <div class="submission-content">
            <h2>Submission Content</h2>
            
            <?php if ($submission['content']): ?>
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 4px; margin: 1rem 0; white-space: pre-wrap;">
                    <?php echo escape($submission['content']); ?>
                </div>
            <?php endif; ?>
            
            <?php if ($submission['file_path']): ?>
                <div style="margin: 1.5rem 0;">
                    <strong>Attached File:</strong><br>
                    <a href="../<?php echo escape($submission['file_path']); ?>" 
                       class="btn btn-primary" style="margin-top: 0.5rem;" download>
                        📄 Download Submission File
                    </a>
                </div>
            <?php endif; ?>
        </div>

        <?php if (!empty($feedbacks)): ?>
            <div class="submission-content">
                <h3>Previous Feedback</h3>
                <?php foreach ($feedbacks as $fb): ?>
                    <div style="padding: 1rem; margin: 0.5rem 0; background: #f8f9fa; border-radius: 4px; border-left: 3px solid #3498db;">
                        <small><strong><?php echo escape($fb['assessor_name']); ?></strong> - <?php echo date('M d, Y g:i A', strtotime($fb['created_at'])); ?></small>
                        <p style="margin-top: 0.5rem;"><?php echo nl2br(escape($fb['feedback_text'])); ?></p>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <div class="feedback-section">
            <h2>Your Review</h2>
            <form method="POST">
                <div class="form-group">
                    <label><strong>Grade (Optional):</strong></label>
                    <input type="number" name="grade" min="0" max="100" 
                           value="<?php echo $submission['score'] ?? ''; ?>" 
                           class="form-control" style="max-width: 200px;" 
                           placeholder="e.g., 85">
                    <small>Leave blank if not graded</small>
                </div>
                
                <div class="form-group">
                    <label><strong>Feedback/Comments:</strong></label>
                    <textarea name="feedback" rows="6" class="form-control" 
                              placeholder="Provide constructive feedback to the learner..."></textarea>
                </div>
                
                <div class="action-buttons">
                    <button type="submit" name="action" value="approve" class="btn btn-success">
                        ✅ Approve Submission
                    </button>
                    <button type="submit" name="action" value="reject" class="btn btn-danger" 
                            onclick="return confirm('Are you sure you want to reject this submission?')">
                        ❌ Reject Submission
                    </button>
                    <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                </div>
            </form>
        </div>
    </div>
</body>
</html>
