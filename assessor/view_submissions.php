<?php
header('Content-Type: text/html; charset=utf-8');
/**
 * Assessor - View and Grade Assignment Submissions
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

requireRole('assessor');

$userId = getCurrentUserId();
$userName = getCurrentUserName();
$db = db();

// Handle grading
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['grade_submission'])) {
    $submissionId = (int)$_POST['submission_id'];
    $status = $_POST['status'];
    $score = !empty($_POST['score']) ? (float)$_POST['score'] : null;
    $maxScore = !empty($_POST['max_score']) ? (float)$_POST['max_score'] : null;
    
    $db->query(
        "UPDATE submissions SET status = ?, score = ?, max_score = ?, reviewed_by = ?, reviewed_at = NOW()
         WHERE id = ?",
        [$status, $score, $maxScore, $userId, $submissionId]
    );
    
    // If approved, mark lesson as complete
    if ($status === 'approved') {
        $submission = $db->fetchOne("SELECT user_id, lesson_id FROM submissions WHERE id = ?", [$submissionId]);
        $db->query(
            "UPDATE progress SET status = 'completed', completed_at = NOW() 
             WHERE user_id = ? AND lesson_id = ?",
            [$submission['user_id'], $submission['lesson_id']]
        );
    }
    
    $message = "Submission graded successfully!";
}

// Get all submissions
$submissions = $db->fetchAll(
    "SELECT s.*, 
            CONCAT(u.first_name, ' ', u.last_name) as learner_name, 
            l.title as lesson_title, 
            un.title as unit_title, un.unit_number, c.title as course_title,
            CONCAT(r.first_name, ' ', r.last_name) as reviewer_name
     FROM submissions s
     JOIN users u ON s.user_id = u.id
     JOIN lessons l ON s.lesson_id = l.id
     JOIN units un ON l.unit_id = un.id
     JOIN courses c ON un.course_id = c.id
     LEFT JOIN users r ON s.reviewed_by = r.id
     ORDER BY s.submitted_at DESC"
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Assignment Submissions - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .submission-card {
            background: white;
            padding: 1.5rem;
            margin: 1rem 0;
            border-radius: 8px;
            border-left: 4px solid #3498db;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .submission-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #dee2e6;
        }
        .grading-form {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 4px;
            margin-top: 1rem;
        }
        .filter-tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
        }
        .filter-tab {
            padding: 0.5rem 1rem;
            background: #e9ecef;
            border: none;
            border-radius: 4px;
            cursor: pointer;
        }
        .filter-tab.active {
            background: #3498db;
            color: white;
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
                    <a href="view_submissions.php" class="unit-header active">
                        <span class="unit-title">📝 Submissions</span>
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
                    <a href="../logout.php" class="unit-header">
                        <span class="unit-title">🚪 Logout</span>
                    </a>
                </div>
            </nav>
        </aside>

        <main class="main-content">
            <header class="top-header">
                <div class="header-title">
                    <h1>Assignment Submissions</h1>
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
                    <div class="alert alert-success"><?php echo escape($message); ?></div>
                <?php endif; ?>

                <div class="card">
                    <div class="card-header">
                        <h2 class="card-title">All Submissions (<?php echo count($submissions); ?>)</h2>
                    </div>
                    <div class="card-body">
                        <div class="filter-tabs">
                            <button class="filter-tab active" onclick="filterSubmissions('all')">All</button>
                            <button class="filter-tab" onclick="filterSubmissions('pending')">Pending</button>
                            <button class="filter-tab" onclick="filterSubmissions('approved')">Approved</button>
                            <button class="filter-tab" onclick="filterSubmissions('rejected')">Rejected</button>
                        </div>

                        <?php if (empty($submissions)): ?>
                            <p class="text-muted">No submissions yet.</p>
                        <?php else: ?>
                            <?php foreach ($submissions as $sub): ?>
                                <div class="submission-card" data-status="<?php echo $sub['status']; ?>">
                                    <div class="submission-header">
                                        <div>
                                            <h3><?php echo escape($sub['learner_name']); ?></h3>
                                            <p>
                                                <strong><?php echo escape($sub['lesson_title']); ?></strong>
                                                <br>
                                                <small>Unit <?php echo $sub['unit_number']; ?>: <?php echo escape($sub['unit_title']); ?> - <?php echo escape($sub['course_title']); ?></small>
                                            </p>
                                            <small>Submitted: <?php echo date('M d, Y g:i A', strtotime($sub['submitted_at'])); ?></small>
                                        </div>
                                        <div>
                                            <span class="badge" style="background: 
                                                <?php 
                                                echo $sub['status'] === 'approved' ? '#27ae60' : 
                                                    ($sub['status'] === 'rejected' ? '#e74c3c' : 
                                                    ($sub['status'] === 'resubmit' ? '#f39c12' : '#95a5a6')); 
                                                ?>;color:white;padding:0.5rem 1rem;border-radius:4px;font-size:1rem;">
                                                <?php echo ucfirst($sub['status']); ?>
                                            </span>
                                        </div>
                                    </div>

                                    <?php if ($sub['content']): ?>
                                        <div style="background: #f8f9fa; padding: 1rem; border-radius: 4px; margin: 1rem 0;">
                                            <strong>Response:</strong>
                                            <div style="margin-top: 0.5rem; white-space: pre-wrap;">
                                                <?php echo escape($sub['content']); ?>
                                            </div>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($sub['file_path']): ?>
                                        <div style="margin: 1rem 0;">
                                            <strong>Attached File:</strong>
                                            <a href="../<?php echo escape($sub['file_path']); ?>" 
                                               class="btn btn-sm btn-secondary" download>
                                                📄 Download Submission
                                            </a>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($sub['reviewed_at']): ?>
                                        <div style="margin-top: 1rem; padding-top: 1rem; border-top: 1px solid #dee2e6;">
                                            <small>
                                                <strong>Reviewed by:</strong> <?php echo escape($sub['reviewer_name']); ?>
                                                on <?php echo date('M d, Y g:i A', strtotime($sub['reviewed_at'])); ?>
                                                <?php if ($sub['score']): ?>
                                                    <br><strong>Score:</strong> <?php echo $sub['score']; ?>/<?php echo $sub['max_score']; ?>
                                                <?php endif; ?>
                                            </small>
                                        </div>
                                    <?php endif; ?>

                                    <div class="grading-form">
                                        <form method="POST">
                                            <input type="hidden" name="submission_id" value="<?php echo $sub['id']; ?>">
                                            <div style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 1rem; align-items: end;">
                                                <div class="form-group">
                                                    <label>Status</label>
                                                    <select name="status" class="form-control">
                                                        <option value="pending" <?php echo $sub['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                                        <option value="approved" <?php echo $sub['status'] === 'approved' ? 'selected' : ''; ?>>Approved</option>
                                                        <option value="rejected" <?php echo $sub['status'] === 'rejected' ? 'selected' : ''; ?>>Rejected</option>
                                                        <option value="resubmit" <?php echo $sub['status'] === 'resubmit' ? 'selected' : ''; ?>>Needs Resubmission</option>
                                                    </select>
                                                </div>
                                                <div class="form-group">
                                                    <label>Score</label>
                                                    <input type="number" name="score" step="0.1" 
                                                           value="<?php echo $sub['score'] ?? ''; ?>" 
                                                           class="form-control" placeholder="e.g., 85">
                                                </div>
                                                <div class="form-group">
                                                    <label>Max Score</label>
                                                    <input type="number" name="max_score" step="0.1" 
                                                           value="<?php echo $sub['max_score'] ?? '100'; ?>" 
                                                           class="form-control">
                                                </div>
                                                <button type="submit" name="grade_submission" class="btn btn-primary">
                                                    Save Grade
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>

    <script>
        function filterSubmissions(status) {
            const cards = document.querySelectorAll('.submission-card');
            const tabs = document.querySelectorAll('.filter-tab');
            
            tabs.forEach(tab => tab.classList.remove('active'));
            event.target.classList.add('active');
            
            cards.forEach(card => {
                if (status === 'all' || card.dataset.status === status) {
                    card.style.display = 'block';
                } else {
                    card.style.display = 'none';
                }
            });
        }
    </script>
</body>
</html>
