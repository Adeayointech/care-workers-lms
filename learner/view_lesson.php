<?php
/**
 * Enhanced Lesson Viewer - Displays all content types with rich formatting
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

// Enable error display for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

requireRole('learner');

$userId = getCurrentUserId();
$lessonId = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$db = db();

// Get lesson details
$lesson = $db->fetchOne(
    "SELECT l.*, u.title as unit_title, u.unit_number, c.title as course_title
     FROM lessons l
     JOIN units u ON l.unit_id = u.id
     JOIN courses c ON u.course_id = c.id
     WHERE l.id = ? AND l.is_published = 1",
    [$lessonId]
);

if (!$lesson) {
    echo "<h1>Error</h1><p>Lesson not found or not published. Lesson ID: $lessonId</p>";
    exit;
}

// Get quiz questions if it's a quiz
$quizQuestions = [];
if ($lesson['content_type'] === 'quiz') {
    $quizQuestions = $db->fetchAll(
        "SELECT * FROM quiz_questions WHERE lesson_id = ? ORDER BY sort_order, id",
        [$lessonId]
    );
}

// Mark lesson as in progress
$db->query(
    "INSERT INTO progress (user_id, lesson_id, status, last_accessed) 
     VALUES (?, ?, 'in_progress', NOW())
     ON DUPLICATE KEY UPDATE last_accessed = NOW(), status = IF(status = 'completed', 'completed', 'in_progress')",
    [$userId, $lessonId]
);

// Handle assignment submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_assignment'])) {
    $submissionText = $_POST['submission_text'] ?? '';
    $filePath = '';
    
    // Handle file upload
    if (isset($_FILES['submission_file']) && $_FILES['submission_file']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../uploads/submissions/';
        if (!file_exists($uploadDir)) {
            mkdir($uploadDir, 0755, true);
        }
        
        $fileName = time() . '_' . $userId . '_' . basename($_FILES['submission_file']['name']);
        $targetPath = $uploadDir . $fileName;
        
        if (move_uploaded_file($_FILES['submission_file']['tmp_name'], $targetPath)) {
            $filePath = 'uploads/submissions/' . $fileName;
        }
    }
    
    // Save submission
    $db->query(
        "INSERT INTO submissions (user_id, lesson_id, submission_type, content, file_path, status, submitted_at)
         VALUES (?, ?, 'assignment', ?, ?, 'pending', NOW())",
        [$userId, $lessonId, $submissionText, $filePath]
    );
    
    $submissionSuccess = true;
}

// Get existing submissions for this lesson
$existingSubmissions = $db->fetchAll(
    "SELECT * FROM submissions WHERE user_id = ? AND lesson_id = ? ORDER BY submitted_at DESC",
    [$userId, $lessonId]
);

// Handle quiz submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_quiz'])) {
    $answers = $_POST['answers'] ?? [];
    $score = 0;
    $maxScore = 0;
    
    foreach ($quizQuestions as $question) {
        $maxScore += $question['points'];
        $userAnswer = $answers[$question['id']] ?? '';
        
        if (strtolower(trim($userAnswer)) === strtolower(trim($question['correct_answer']))) {
            $score += $question['points'];
        }
    }
    
    // Save quiz attempt
    $attemptNumber = $db->fetchOne(
        "SELECT COALESCE(MAX(attempt_number), 0) + 1 as next_attempt 
         FROM quiz_attempts WHERE user_id = ? AND lesson_id = ?",
        [$userId, $lessonId]
    )['next_attempt'];
    
    $db->query(
        "INSERT INTO quiz_attempts (user_id, lesson_id, score, max_score, answers, attempt_number, completed_at)
         VALUES (?, ?, ?, ?, ?, ?, NOW())",
        [$userId, $lessonId, $score, $maxScore, json_encode($answers), $attemptNumber]
    );
    
    // Mark as completed if passed (60% or higher)
    if ($score >= ($maxScore * 0.6)) {
        $db->query(
            "UPDATE progress SET status = 'completed', completed_at = NOW() WHERE user_id = ? AND lesson_id = ?",
            [$userId, $lessonId]
        );
    }
    
    $quizResult = [
        'score' => $score,
        'max_score' => $maxScore,
        'percentage' => round(($score / $maxScore) * 100),
        'passed' => $score >= ($maxScore * 0.6)
    ];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo escape($lesson['title']); ?> - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .lesson-viewer {
            max-width: 900px;
            margin: 0 auto;
            padding: 2rem;
        }
        .lesson-header {
            background: linear-gradient(135deg, #3498db, #2980b9);
            color: white;
            padding: 2rem;
            border-radius: 8px;
            margin-bottom: 2rem;
        }
        .lesson-meta {
            display: flex;
            gap: 1rem;
            margin-top: 1rem;
            font-size: 0.9rem;
        }
        .lesson-type-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            background: rgba(255,255,255,0.2);
            border-radius: 20px;
            font-size: 0.85rem;
        }
        .rich-content {
            background: white;
            padding: 2rem;
            border-radius: 8px;
            line-height: 1.8;
            font-size: 1.05rem;
        }
        .rich-content h1, .rich-content h2, .rich-content h3 {
            margin-top: 1.5rem;
            margin-bottom: 1rem;
        }
        .rich-content ul, .rich-content ol {
            margin: 1rem 0;
            padding-left: 2rem;
        }
        .rich-content table {
            width: 100%;
            border-collapse: collapse;
            margin: 1rem 0;
        }
        .rich-content table td, .rich-content table th {
            padding: 0.75rem;
            border: 1px solid #ddd;
        }
        .video-container {
            position: relative;
            padding-bottom: 56.25%;
            height: 0;
            overflow: hidden;
            margin: 1rem 0;
        }
        .video-container iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
        }
        .download-box {
            background: #f8f9fa;
            border: 2px dashed #3498db;
            padding: 1.5rem;
            border-radius: 8px;
            text-align: center;
            margin: 1rem 0;
        }
        .quiz-question {
            background: #f8f9fa;
            padding: 1.5rem;
            margin: 1.5rem 0;
            border-radius: 8px;
            border-left: 4px solid #3498db;
        }
        .quiz-options {
            margin-top: 1rem;
        }
        .quiz-option {
            padding: 0.75rem;
            margin: 0.5rem 0;
            background: white;
            border: 2px solid #dee2e6;
            border-radius: 4px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .quiz-option:hover {
            border-color: #3498db;
            background: #e3f2fd;
        }
        .quiz-option input[type="radio"] {
            margin-right: 0.5rem;
        }
        .quiz-result {
            background: linear-gradient(135deg, #27ae60, #229954);
            color: white;
            padding: 2rem;
            border-radius: 8px;
            text-align: center;
            margin: 2rem 0;
        }
        .quiz-result.failed {
            background: linear-gradient(135deg, #e74c3c, #c0392b);
        }
        .lesson-actions {
            margin-top: 2rem;
            display: flex;
            gap: 1rem;
            justify-content: space-between;
        }
    </style>
</head>
<body>
    <div class="lesson-viewer">
        <a href="dashboard.php" class="btn btn-secondary" style="margin-bottom: 1rem;">← Back to Dashboard</a>
        
        <div class="lesson-header">
            <div>
                <small>Unit <?php echo $lesson['unit_number']; ?> - <?php echo escape($lesson['unit_title']); ?></small>
            </div>
            <h1><?php echo escape($lesson['title']); ?></h1>
            <div class="lesson-meta">
                <span class="lesson-type-badge">
                    <?php 
                    $typeIcons = [
                        'handout' => '📄 Handout',
                        'video' => '🎥 Video',
                        'quiz' => '❓ Quiz',
                        'reading' => '📚 Reading',
                        'case_study' => '💼 Case Study',
                        'presentation' => '📊 Presentation',
                        'assignment' => '📝 Assignment',
                        'brief' => '📋 Brief',
                        'workbook' => '📓 Workbook',
                        'recording' => '🎬 Recording'
                    ];
                    echo $typeIcons[$lesson['content_type']] ?? ucfirst($lesson['content_type']);
                    ?>
                </span>
            </div>
        </div>

        <?php if (isset($quizResult)): ?>
            <!-- Quiz Result -->
            <div class="quiz-result <?php echo $quizResult['passed'] ? '' : 'failed'; ?>">
                <h2><?php echo $quizResult['passed'] ? '🎉 Congratulations!' : '📝 Keep Trying!'; ?></h2>
                <p style="font-size: 2rem; margin: 1rem 0;">
                    <?php echo $quizResult['score']; ?> / <?php echo $quizResult['max_score']; ?> points
                </p>
                <p style="font-size: 1.2rem;">
                    <?php echo $quizResult['percentage']; ?>%
                </p>
                <?php if ($quizResult['passed']): ?>
                    <p>You've passed this quiz! Well done!</p>
                <?php else: ?>
                    <p>You need 60% to pass. Review the material and try again.</p>
                    <a href="view_lesson.php?id=<?php echo $lessonId; ?>" class="btn btn-light" style="margin-top: 1rem;">Retry Quiz</a>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <?php if ($lesson['content_type'] === 'quiz' && !isset($quizResult)): ?>
            <!-- Quiz Content -->
            <div class="card">
                <div class="card-body">
                    <form method="POST">
                        <?php foreach ($quizQuestions as $index => $question): ?>
                            <div class="quiz-question">
                                <strong>Question <?php echo $index + 1; ?>:</strong> <?php echo escape($question['question_text']); ?>
                                <span style="float: right; color: #7f8c8d;">(<?php echo $question['points']; ?> points)</span>
                                
                                <div class="quiz-options">
                                    <?php if ($question['question_type'] === 'multiple_choice'): ?>
                                        <?php foreach (['a' => $question['option_a'], 'b' => $question['option_b'], 
                                                       'c' => $question['option_c'], 'd' => $question['option_d']] as $key => $option): ?>
                                            <?php if (!empty($option)): ?>
                                                <label class="quiz-option">
                                                    <input type="radio" name="answers[<?php echo $question['id']; ?>]" 
                                                           value="<?php echo $key; ?>" required>
                                                    <strong><?php echo strtoupper($key); ?>.</strong> <?php echo escape($option); ?>
                                                </label>
                                            <?php endif; ?>
                                        <?php endforeach; ?>
                                    <?php elseif ($question['question_type'] === 'true_false'): ?>
                                        <label class="quiz-option">
                                            <input type="radio" name="answers[<?php echo $question['id']; ?>]" value="true" required>
                                            True
                                        </label>
                                        <label class="quiz-option">
                                            <input type="radio" name="answers[<?php echo $question['id']; ?>]" value="false" required>
                                            False
                                        </label>
                                    <?php else: ?>
                                        <input type="text" name="answers[<?php echo $question['id']; ?>]" 
                                               class="form-control" placeholder="Type your answer" required>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="lesson-actions">
                            <a href="dashboard.php" class="btn btn-secondary">Cancel</a>
                            <button type="submit" name="submit_quiz" class="btn btn-primary">Submit Quiz</button>
                        </div>
                    </form>
                </div>
            </div>
        <?php else: ?>
            <!-- Regular Content -->
            <div class="card">
                <div class="card-body">
                    <?php if (!empty($lesson['file_path']) && $lesson['content_type'] === 'video'): ?>
                        <!-- Uploaded Video File -->
                        <div class="video-container">
                            <video controls style="width: 100%; height: 100%;">
                                <source src="../<?php echo escape($lesson['file_path']); ?>" type="video/mp4">
                                <source src="../<?php echo escape($lesson['file_path']); ?>" type="video/webm">
                                Your browser does not support the video tag.
                            </video>
                        </div>
                    <?php elseif (!empty($lesson['video_url'])): ?>
                        <div class="video-container">
                            <?php
                            $videoUrl = $lesson['video_url'];
                            
                            // Check if it's an iframe code (contains <iframe tag)
                            if (strpos($videoUrl, '<iframe') !== false) {
                                // It's iframe HTML code, display it directly
                                $iframeCode = $videoUrl;
                                // Ensure iframe has proper attributes
                                if (strpos($iframeCode, 'allowfullscreen') === false) {
                                    $iframeCode = str_replace('<iframe', '<iframe allowfullscreen', $iframeCode);
                                }
                                if (strpos($iframeCode, 'allow=') === false) {
                                    $iframeCode = str_replace('<iframe', '<iframe allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"', $iframeCode);
                                }
                                echo $iframeCode;
                            } else {
                                // It's a URL, convert YouTube URLs to embed format
                                if (strpos($videoUrl, 'youtube.com/watch') !== false) {
                                    preg_match('/[?&]v=([^&]+)/', $videoUrl, $matches);
                                    if (!empty($matches[1])) {
                                        $videoUrl = 'https://www.youtube.com/embed/' . $matches[1];
                                    }
                                } elseif (strpos($videoUrl, 'youtu.be/') !== false) {
                                    $videoId = substr($videoUrl, strrpos($videoUrl, '/') + 1);
                                    $videoUrl = 'https://www.youtube.com/embed/' . $videoId;
                                }
                                ?>
                                <iframe src="<?php echo escape($videoUrl); ?>" 
                                        frameborder="0" 
                                        allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture" 
                                        allowfullscreen
                                        style="width: 100%; height: 100%;"></iframe>
                                <?php
                            }
                            ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($lesson['file_path'] ?? '') && !empty($lesson['is_downloadable'] ?? false)): ?>
                        <div class="download-box">
                            <h3>📥 Downloadable Resource</h3>
                            <p>Download this file to access additional materials for this lesson.</p>
                            <?php
                            $fileName = basename($lesson['file_path'] ?? '');
                            ?>
                            <a href="download.php?lesson_id=<?php echo $lessonId; ?>" 
                               class="btn btn-primary">
                                📄 Download File
                            </a>
                            <br><small style="margin-top:0.5rem;display:block;">File: <?php echo escape($fileName); ?></small>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($lesson['content'])): ?>
                        <div class="rich-content">
                            <?php echo $lesson['content']; // Rich HTML content ?>
                        </div>
                    <?php endif; ?>
                    
                    <?php if (!empty($lesson['allow_submission'] ?? false)): ?>
                        <!-- Assignment Submission Section -->
                        <div style="margin-top: 2rem; padding: 2rem; background: #f8f9fa; border-radius: 8px; border-left: 4px solid #3498db;">
                            <h3>📝 Assignment Submission</h3>
                            
                            <?php if (isset($submissionSuccess)): ?>
                                <div class="alert alert-success">
                                    ✅ Your submission has been received! Your assessor will review it soon.
                                </div>
                            <?php endif; ?>
                            
                            <?php if (!empty($existingSubmissions)): ?>
                                <div style="margin-bottom: 1.5rem;">
                                    <h4>Previous Submissions</h4>
                                    <?php foreach ($existingSubmissions as $sub): ?>
                                        <div style="padding: 1rem; margin: 0.5rem 0; background: white; border-radius: 4px; border: 1px solid #dee2e6;">
                                            <div style="display: flex; justify-content: space-between; align-items: center;">
                                                <div>
                                                    <strong>Submitted:</strong> <?php echo date('M d, Y g:i A', strtotime($sub['submitted_at'])); ?>
                                                    <br>
                                                    <strong>Status:</strong> 
                                                    <span class="badge" style="background: 
                                                        <?php 
                                                        echo $sub['status'] === 'approved' ? '#27ae60' : 
                                                            ($sub['status'] === 'rejected' ? '#e74c3c' : 
                                                            ($sub['status'] === 'resubmit' ? '#f39c12' : '#95a5a6')); 
                                                        ?>;color:white;padding:0.25rem 0.5rem;border-radius:4px;">
                                                        <?php echo ucfirst($sub['status']); ?>
                                                    </span>
                                                    <?php if ($sub['score']): ?>
                                                        <br><strong>Score:</strong> <?php echo $sub['score']; ?>/<?php echo $sub['max_score']; ?>
                                                    <?php endif; ?>
                                                </div>
                                                <div>
                                                    <?php if ($sub['file_path']): ?>
                                                        <a href="../<?php echo escape($sub['file_path']); ?>" class="btn btn-sm btn-secondary" download style="margin-right: 0.5rem;">
                                                            📄 View File
                                                        </a>
                                                    <?php endif; ?>
                                                    <a href="messages.php?submission=<?php echo $sub['id']; ?>" class="btn btn-sm btn-primary">
                                                        💬 Message Assessor
                                                    </a>
                                                </div>
                                            </div>
                                            <?php if ($sub['content']): ?>
                                                <div style="margin-top: 0.5rem; padding-top: 0.5rem; border-top: 1px solid #dee2e6;">
                                                    <?php echo nl2br(escape($sub['content'])); ?>
                                                </div>
                                            <?php endif; ?>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                            
                            <form method="POST" enctype="multipart/form-data">
                                <div class="form-group">
                                    <label><strong>Your Response:</strong></label>
                                    <textarea name="submission_text" rows="8" class="form-control" 
                                              placeholder="Type your assignment answer or reflection here..."><?php echo isset($_POST['submission_text']) ? escape($_POST['submission_text']) : ''; ?></textarea>
                                </div>
                                
                                <div class="form-group">
                                    <label><strong>Upload File (Optional):</strong></label>
                                    <input type="file" name="submission_file" class="form-control" 
                                           accept=".pdf,.doc,.docx,.txt,.jpg,.jpeg,.png,.zip">
                                    <small>Accepted formats: PDF, Word, Images, Text, ZIP</small>
                                </div>
                                
                                <button type="submit" name="submit_assignment" class="btn btn-primary">
                                    📤 Submit Assignment
                                </button>
                            </form>
                        </div>
                    <?php endif; ?>
                    
                    <div class="lesson-actions">
                        <a href="dashboard.php" class="btn btn-secondary">Back</a>
                        <?php if (empty($lesson['allow_submission'] ?? false)): ?>
                            <button onclick="markComplete()" class="btn btn-success">Mark as Complete</button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function markComplete() {
            if (confirm('Mark this lesson as complete?')) {
                fetch('../includes/api.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        action: 'mark_complete',
                        lesson_id: <?php echo $lessonId; ?>
                    })
                })
                .then(response => {
                    console.log('Response status:', response.status);
                    return response.text();
                })
                .then(text => {
                    console.log('Response text:', text);
                    try {
                        const data = JSON.parse(text);
                        if (data.success) {
                            alert('Lesson marked as complete!');
                            window.location.href = 'dashboard.php';
                        } else {
                            alert('Error: ' + (data.message || 'Unknown error'));
                        }
                    } catch (e) {
                        console.error('JSON parse error:', e);
                        alert('Server error. Check console for details.');
                    }
                })
                .catch(error => {
                    console.error('Fetch error:', error);
                    alert('Failed to mark lesson as complete. Check console for details.');
                });
            }
        }
    </script>
</body>
</html>
