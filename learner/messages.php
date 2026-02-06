<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * Learner Messages/Inbox
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

requireRole('learner');

$userId = getCurrentUserId();
$db = db();

// Handle send message
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['send_message'])) {
    $recipientId = (int)$_POST['recipient_id'];
    $subject = sanitize($_POST['subject'] ?? '');
    $message = sanitize($_POST['message'] ?? '');
    $submissionId = !empty($_POST['submission_id']) ? (int)$_POST['submission_id'] : null;
    $lessonId = !empty($_POST['lesson_id']) ? (int)$_POST['lesson_id'] : null;
    
    try {
        $db->query(
            "INSERT INTO messages (sender_id, recipient_id, subject, message, related_submission_id, related_lesson_id, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW())",
            [$userId, $recipientId, $subject, $message, $submissionId, $lessonId]
        );
        
        $successMessage = "Message sent successfully!";
    } catch (Exception $e) {
        $successMessage = "Unable to send message. Messaging feature is not available yet.";
    }
}

// Mark message as read
if (isset($_GET['mark_read'])) {
    $messageId = (int)$_GET['mark_read'];
    try {
        $db->query("UPDATE messages SET is_read = 1 WHERE id = ? AND recipient_id = ?", [$messageId, $userId]);
    } catch (Exception $e) {
        // Ignore if table doesn't exist
    }
    header("Location: messages.php");
    exit;
}

// Get my assessor
$assessor = $db->fetchOne(
    "SELECT u.id, CONCAT(u.first_name, ' ', u.last_name) as name, u.email
     FROM users u
     JOIN enrollments e ON u.id = e.assessor_id
     WHERE e.user_id = ? AND e.status = 'active'",
    [$userId]
);

// Check if composing about a submission
$composeSubmissionId = isset($_GET['submission']) ? (int)$_GET['submission'] : 0;
$composeSubmission = null;
if ($composeSubmissionId > 0) {
    $composeSubmission = $db->fetchOne(
        "SELECT s.*, l.title as lesson_title 
         FROM submissions s
         JOIN lessons l ON s.lesson_id = l.id
         WHERE s.id = ? AND s.user_id = ?",
        [$composeSubmissionId, $userId]
    );
}

// Get all messages (sent and received)
try {
    $messages = $db->fetchAll(
        "SELECT m.*, 
                CONCAT(s.first_name, ' ', s.last_name) as sender_name,
                CONCAT(r.first_name, ' ', r.last_name) as recipient_name,
                l.title as lesson_title,
                sub.status as submission_status
         FROM messages m
         JOIN users s ON m.sender_id = s.id
         JOIN users r ON m.recipient_id = r.id
         LEFT JOIN lessons l ON m.related_lesson_id = l.id
         LEFT JOIN submissions sub ON m.related_submission_id = sub.id
     WHERE m.sender_id = ? OR m.recipient_id = ?
     ORDER BY m.created_at DESC",
    [$userId, $userId]
);
} catch (Exception $e) {
    $messages = [];
}

// Count unread messages
try {
    $unreadCount = $db->fetchOne(
        "SELECT COUNT(*) as count FROM messages WHERE recipient_id = ? AND is_read = 0",
        [$userId]
    )['count'];
} catch (Exception $e) {
    $unreadCount = 0;
}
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
        .compose-form {
            background: #f8f9fa;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        .message-badge {
            display: inline-block;
            background: #e74c3c;
            color: white;
            padding: 0.25rem 0.5rem;
            border-radius: 50%;
            font-size: 0.75rem;
            margin-left: 0.5rem;
        }
    </style>
</head>
<body>
    <div class="app-container">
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
                    <a href="profile.php" class="unit-header">
                        <span class="unit-title">👤 My Profile</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="messages.php" class="unit-header active">
                        <span class="unit-title">
                            💬 Messages
                            <?php if ($unreadCount > 0): ?>
                                <span class="message-badge"><?php echo $unreadCount; ?></span>
                            <?php endif; ?>
                        </span>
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

                <!-- Compose Message -->
                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">✉️ Send New Message</h2>
                    </div>
                    <div class="card-body">
                        <div class="compose-form">
                            <form method="POST">
                                <input type="hidden" name="recipient_id" value="<?php echo $assessor['id'] ?? 0; ?>">
                                <?php if ($composeSubmission): ?>
                                    <input type="hidden" name="submission_id" value="<?php echo $composeSubmission['id']; ?>">
                                    <input type="hidden" name="lesson_id" value="<?php echo $composeSubmission['lesson_id']; ?>">
                                    
                                    <div style="padding: 1rem; background: #e8f4f8; border-radius: 4px; margin-bottom: 1.5rem;">
                                        <strong>📚 About:</strong> <?php echo escape($composeSubmission['lesson_title']); ?> Submission
                                        <br><strong>Status:</strong> 
                                        <span style="background: 
                                            <?php 
                                            echo $composeSubmission['status'] === 'approved' ? '#27ae60' : 
                                                ($composeSubmission['status'] === 'rejected' ? '#e74c3c' : 
                                                ($composeSubmission['status'] === 'resubmit' ? '#f39c12' : '#95a5a6')); 
                                            ?>;color:white;padding:0.25rem 0.5rem;border-radius:4px;font-size:0.875rem;">
                                            <?php echo ucfirst($composeSubmission['status']); ?>
                                        </span>
                                    </div>
                                <?php endif; ?>
                                
                                <div class="form-group">
                                    <label><strong>To:</strong></label>
                                    <input type="text" class="form-control" 
                                           value="<?php echo escape($assessor['name'] ?? 'Your Assessor'); ?>" 
                                           readonly style="background: #e9ecef;">
                                </div>
                                
                                <div class="form-group">
                                    <label><strong>Subject:</strong></label>
                                    <input type="text" name="subject" class="form-control" 
                                           value="<?php echo $composeSubmission ? 'Question about ' . escape($composeSubmission['lesson_title']) . ' Submission' : ''; ?>" 
                                           placeholder="e.g., Question about Assignment 1" required>
                                </div>
                                
                                <div class="form-group">
                                    <label><strong>Message:</strong></label>
                                    <textarea name="message" rows="6" class="form-control" 
                                              placeholder="Type your message here..." required></textarea>
                                </div>
                                
                                <button type="submit" name="send_message" class="btn btn-primary">
                                    📤 Send Message
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Messages List -->
                <div class="card" style="margin-top: 2rem;">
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
                            <p class="text-muted">No messages yet. Send your first message above!</p>
                        <?php else: ?>
                            <?php foreach ($messages as $msg): ?>
                                <?php 
                                $isSent = $msg['sender_id'] == $userId;
                                $isUnread = !$isSent && $msg['is_read'] == 0;
                                ?>
                                <div class="message-item <?php echo $isSent ? 'sent' : ($isUnread ? 'unread' : ''); ?>"
                                     onclick="<?php echo !$isSent && !$msg['is_read'] ? "window.location.href='messages.php?mark_read={$msg['id']}'" : ''; ?>">
                                    <div style="display: flex; justify-content: space-between; align-items: start;">
                                        <div style="flex: 1;">
                                            <div style="margin-bottom: 0.5rem;">
                                                <strong style="color: <?php echo $isSent ? '#7f8c8d' : '#2c3e50'; ?>">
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
                                                <?php echo nl2br(escape(substr($msg['message'], 0, 150))); ?>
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
            </div>
        </main>
    </div>
</body>
</html>
