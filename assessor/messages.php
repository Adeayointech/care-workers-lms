<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * Assessor Messages/Inbox
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

requireAuth();
if (!hasRole('assessor') && !hasRole('admin')) {
    die("Access denied.");
}

$userId = getCurrentUserId();
$db = db();

// Handle send reply
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $recipientId = (int)$_POST['recipient_id'];
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $submissionId = !empty($_POST['submission_id']) ? (int)$_POST['submission_id'] : null;
    $lessonId = !empty($_POST['lesson_id']) ? (int)$_POST['lesson_id'] : null;
    
    $db->query(
        "INSERT INTO messages (sender_id, recipient_id, subject, message, related_submission_id, related_lesson_id, created_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())",
        [$userId, $recipientId, $subject, $message, $submissionId, $lessonId]
    );
    
    $successMessage = "Reply sent successfully!";
}

// Mark message as read
if (isset($_GET['mark_read'])) {
    $messageId = (int)$_GET['mark_read'];
    $db->query("UPDATE messages SET is_read = 1 WHERE id = ? AND recipient_id = ?", [$messageId, $userId]);
    header("Location: messages.php");
    exit;
}

// Get compose details
$composeLearnerId = isset($_GET['compose']) ? (int)$_GET['compose'] : 0;
$composeSubmissionId = isset($_GET['submission']) ? (int)$_GET['submission'] : 0;
$composeLearner = null;
$composeSubmission = null;

if ($composeLearnerId > 0) {
    $composeLearner = $db->fetchOne(
        "SELECT id, CONCAT(first_name, ' ', last_name) as name, email 
         FROM users WHERE id = ?",
        [$composeLearnerId]
    );
}

if ($composeSubmissionId > 0) {
    $composeSubmission = $db->fetchOne(
        "SELECT s.*, l.title as lesson_title 
         FROM submissions s
         JOIN lessons l ON s.lesson_id = l.id
         WHERE s.id = ?",
        [$composeSubmissionId]
    );
}

// Get all my learners for compose dropdown
$myLearners = $db->fetchAll(
    "SELECT DISTINCT u.id, CONCAT(u.first_name, ' ', u.last_name) as name, u.email
     FROM users u
     JOIN enrollments e ON u.id = e.user_id
     WHERE e.assessor_id = ? AND u.role = 'learner'
     ORDER BY u.first_name, u.last_name",
    [$userId]
);

// Get view message details
$viewMessageId = isset($_GET['view']) ? (int)$_GET['view'] : 0;
$viewMessage = null;
if ($viewMessageId > 0) {
    $viewMessage = $db->fetchOne(
        "SELECT m.*, 
                CONCAT(s.first_name, ' ', s.last_name) as sender_name,
                s.email as sender_email,
                l.title as lesson_title,
                sub.status as submission_status
         FROM messages m
         JOIN users s ON m.sender_id = s.id
         LEFT JOIN lessons l ON m.related_lesson_id = l.id
         LEFT JOIN submissions sub ON m.related_submission_id = sub.id
         WHERE m.id = ? AND m.recipient_id = ?",
        [$viewMessageId, $userId]
    );
    
    // Mark as read
    if ($viewMessage && $viewMessage['is_read'] == 0) {
        $db->query("UPDATE messages SET is_read = 1 WHERE id = ?", [$viewMessageId]);
    }
}

// Get all messages
$messages = $db->fetchAll(
    "SELECT m.*, 
            CONCAT(s.first_name, ' ', s.last_name) as sender_name,
            CONCAT(r.first_name, ' ', r.last_name) as recipient_name,
            l.title as lesson_title
     FROM messages m
     JOIN users s ON m.sender_id = s.id
     JOIN users r ON m.recipient_id = r.id
     LEFT JOIN lessons l ON m.related_lesson_id = l.id
     WHERE m.sender_id = ? OR m.recipient_id = ?
     ORDER BY m.created_at DESC",
    [$userId, $userId]
);

// Count unread
$unreadCount = $db->fetchOne(
    "SELECT COUNT(*) as count FROM messages WHERE recipient_id = ? AND is_read = 0",
    [$userId]
)['count'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .message-item {
            padding: 1rem;
            margin: 0.5rem 0;
            background: white;
            border-radius: 4px;
            border-left: 4px solid #3498db;
            cursor: pointer;
            transition: all 0.3s;
        }
        .message-item:hover {
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }
        .message-item.unread {
            background: #e3f2fd;
            border-left-color: #f39c12;
            font-weight: bold;
        }
        .message-item.sent {
            border-left-color: #95a5a6;
            background: #f8f9fa;
        }
        .message-detail {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            border: 1px solid #dee2e6;
        }
        .reply-form {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: 4px;
            margin-top: 2rem;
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
                        <span class="unit-title">📊 Dashboard</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="view_submissions.php" class="unit-header">
                        <span class="unit-title">📝 Submissions</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="messages.php" class="unit-header active">
                        <span class="unit-title">
                            💬 Messages
                            <?php if ($unreadCount > 0): ?>
                                <span style="background:#e74c3c;color:white;padding:0.25rem 0.5rem;border-radius:50%;font-size:0.75rem;margin-left:0.5rem;"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="reports.php" class="unit-header">
                        <span class="unit-title">📈 Reports</span>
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
                    <h1>💬 Messages</h1>
                </div>
                <div class="header-actions">
                    <a href="../logout.php" class="btn btn-secondary">Logout</a>
                </div>
            </header>

            <div class="content-area">
                <?php if (isset($successMessage)): ?>
                    <div class="alert alert-success"><?php echo $successMessage; ?></div>
                <?php endif; ?>

                <?php if ($composeLearner): ?>
                    <!-- Compose Message -->
                    <a href="messages.php" class="btn btn-secondary" style="margin-bottom: 1rem;">← Back to Messages</a>
                    
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">✉️ New Message to <?php echo escape($composeLearner['name']); ?></h2>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <input type="hidden" name="recipient_id" value="<?php echo $composeLearner['id']; ?>">
                                <?php if ($composeSubmission): ?>
                                    <input type="hidden" name="submission_id" value="<?php echo $composeSubmission['id']; ?>">
                                    <input type="hidden" name="lesson_id" value="<?php echo $composeSubmission['lesson_id']; ?>">
                                    
                                    <div style="padding: 1rem; background: #e8f4f8; border-radius: 4px; margin-bottom: 1.5rem;">
                                        <strong>📚 Related to:</strong> <?php echo escape($composeSubmission['lesson_title']); ?> Submission
                                    </div>
                                <?php endif; ?>
                                
                                <div class="form-group">
                                    <label>To:</label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo escape($composeLearner['name'] . ' (' . $composeLearner['email'] . ')'); ?>" 
                                           readonly>
                                </div>
                                
                                <div class="form-group">
                                    <label>Subject: *</label>
                                    <input type="text" name="subject" class="form-control" 
                                           value="<?php echo $composeSubmission ? 'Regarding: ' . escape($composeSubmission['lesson_title']) . ' Submission' : ''; ?>" 
                                           required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Message: *</label>
                                    <textarea name="message" rows="8" class="form-control" 
                                              placeholder="Type your message..." required></textarea>
                                </div>
                                
                                <button type="submit" name="send_message" class="btn btn-primary">
                                    📤 Send Message
                                </button>
                            </form>
                        </div>
                    </div>
                <?php elseif ($viewMessage): ?>
                    <!-- Message Detail View -->
                    <a href="messages.php" class="btn btn-secondary" style="margin-bottom: 1rem;">← Back to Messages</a>
                    
                    <div class="message-detail">
                        <div style="border-bottom: 2px solid #dee2e6; padding-bottom: 1rem; margin-bottom: 1rem;">
                            <h2><?php echo escape($viewMessage['subject']); ?></h2>
                            <div style="margin-top: 0.5rem;">
                                <strong>From:</strong> <?php echo escape($viewMessage['sender_name']); ?> 
                                (<?php echo escape($viewMessage['sender_email']); ?>)
                                <br>
                                <strong>Date:</strong> <?php echo date('M d, Y g:i A', strtotime($viewMessage['created_at'])); ?>
                                <?php if ($viewMessage['lesson_title']): ?>
                                    <br><strong>Related Lesson:</strong> <?php echo escape($viewMessage['lesson_title']); ?>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div style="white-space: pre-wrap; line-height: 1.6;">
                            <?php echo nl2br(escape($viewMessage['message'])); ?>
                        </div>
                        
                        <!-- Reply Form -->
                        <div class="reply-form">
                            <h3>Reply</h3>
                            <form method="POST">
                                <input type="hidden" name="recipient_id" value="<?php echo $viewMessage['sender_id']; ?>">
                                <input type="hidden" name="subject" value="Re: <?php echo escape($viewMessage['subject']); ?>">
                                <?php if ($viewMessage['related_submission_id']): ?>
                                    <input type="hidden" name="submission_id" value="<?php echo $viewMessage['related_submission_id']; ?>">
                                <?php endif; ?>
                                <?php if ($viewMessage['related_lesson_id']): ?>
                                    <input type="hidden" name="lesson_id" value="<?php echo $viewMessage['related_lesson_id']; ?>">
                                <?php endif; ?>
                                
                                <div class="form-group">
                                    <textarea name="message" rows="6" class="form-control" 
                                              placeholder="Type your reply..." required></textarea>
                                </div>
                                
                                <button type="submit" name="send_message" class="btn btn-primary">
                                    📤 Send Reply
                                </button>
                            </form>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Compose New Message -->
                    <div class="card" style="margin-bottom: 1.5rem;">
                        <div class="card-header">
                            <h2 class="card-title">✉️ Send New Message to Learner</h2>
                        </div>
                        <div class="card-body">
                            <form method="POST">
                                <div class="form-group">
                                    <label><strong>Select Learner: *</strong></label>
                                    <select name="recipient_id" class="form-control" required>
                                        <option value="">-- Choose a learner --</option>
                                        <?php foreach ($myLearners as $learner): ?>
                                            <option value="<?php echo $learner['id']; ?>">
                                                <?php echo escape($learner['name']) . ' (' . escape($learner['email']) . ')'; ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <?php if (empty($myLearners)): ?>
                                        <small class="text-muted">No learners assigned to you yet.</small>
                                    <?php endif; ?>
                                </div>
                                
                                <div class="form-group">
                                    <label><strong>Subject: *</strong></label>
                                    <input type="text" name="subject" class="form-control" 
                                           placeholder="e.g., Checking on your progress" required>
                                </div>
                                
                                <div class="form-group">
                                    <label><strong>Message: *</strong></label>
                                    <textarea name="message" rows="6" class="form-control" 
                                              placeholder="Type your message here..." required></textarea>
                                </div>
                                
                                <button type="submit" name="send_message" class="btn btn-primary">
                                    📤 Send Message
                                </button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Messages List -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">
                                📬 All Messages (<?php echo count($messages); ?>)
                                <?php if ($unreadCount > 0): ?>
                                    <span style="color: #e74c3c;"><?php echo $unreadCount; ?> unread</span>
                                <?php endif; ?>
                            </h2>
                        </div>
                        <div class="card-body">
                            <?php if (empty($messages)): ?>
                                <p class="text-muted">No messages yet.</p>
                            <?php else: ?>
                                <?php foreach ($messages as $msg): ?>
                                    <?php 
                                    $isSent = $msg['sender_id'] == $userId;
                                    $isUnread = !$isSent && $msg['is_read'] == 0;
                                    ?>
                                    <div class="message-item <?php echo $isSent ? 'sent' : ($isUnread ? 'unread' : ''); ?>"
                                         onclick="window.location.href='messages.php?view=<?php echo $msg['id']; ?>'">
                                        <div style="display: flex; justify-content: space-between;">
                                            <div style="flex: 1;">
                                                <div style="margin-bottom: 0.5rem;">
                                                    <strong>
                                                        <?php echo $isSent ? 'To: ' : 'From: '; ?>
                                                        <?php echo escape($isSent ? $msg['recipient_name'] : $msg['sender_name']); ?>
                                                    </strong>
                                                    <span style="float: right; font-size: 0.875rem; color: #7f8c8d;">
                                                        <?php echo date('M d, Y g:i A', strtotime($msg['created_at'])); ?>
                                                    </span>
                                                </div>
                                                <div style="font-size: 1.1rem; margin-bottom: 0.5rem;">
                                                    <strong><?php echo escape($msg['subject']); ?></strong>
                                                    <?php if ($isUnread): ?>
                                                        <span style="background: #e74c3c; color: white; padding: 0.25rem 0.5rem; border-radius: 4px; font-size: 0.75rem; margin-left: 0.5rem;">NEW</span>
                                                    <?php endif; ?>
                                                </div>
                                                <div style="color: #7f8c8d;">
                                                    <?php echo escape(substr($msg['message'], 0, 150)); ?>
                                                    <?php if (strlen($msg['message']) > 150): ?>...<?php endif; ?>
                                                </div>
                                                <?php if ($msg['lesson_title']): ?>
                                                    <small style="color: #3498db;">
                                                        📚 Related to: <?php echo escape($msg['lesson_title']); ?>
                                                    </small>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
</body>
</html>
