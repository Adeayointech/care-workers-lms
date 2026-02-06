<?php
/**
 * Admin Panel - Enhanced Lesson Management with Quiz Builder
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

requireRole('admin');

$userId = getCurrentUserId();
$userName = getCurrentUserName();
$db = db();

$message = '';
$messageType = '';

// Handle lesson actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        if ($action === 'save_lesson') {
            $lessonId = !empty($_POST['lesson_id']) ? (int)$_POST['lesson_id'] : 0;
            $unitId = (int)$_POST['unit_id'];
            $title = sanitize($_POST['title'] ?? '');
            $contentType = $_POST['content_type'] ?? 'text';
            $content = $_POST['content'] ?? ''; // Rich HTML content
            $videoUrl = sanitize($_POST['video_url'] ?? '');
            $iframeCode = $_POST['iframe_code'] ?? '';
            
            // If iframe code is provided, use it as the video_url
            if (!empty($iframeCode)) {
                $videoUrl = $iframeCode;
            }
            
            $isDownloadable = isset($_POST['is_downloadable']) ? 1 : 0;
            $allowSubmission = isset($_POST['allow_submission']) ? 1 : 0;
            $isPublished = isset($_POST['is_published']) ? 1 : 0;
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            
            // Handle file upload
            $filePath = '';
            if (isset($_FILES['lesson_file']) && $_FILES['lesson_file']['error'] === UPLOAD_ERR_OK) {
                // Determine upload directory based on content type
                if ($contentType === 'video') {
                    $uploadDir = '../uploads/videos/';
                } else {
                    $uploadDir = '../uploads/lessons/';
                }
                
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                $fileName = time() . '_' . basename($_FILES['lesson_file']['name']);
                $targetPath = $uploadDir . $fileName;
                
                if (move_uploaded_file($_FILES['lesson_file']['tmp_name'], $targetPath)) {
                    if ($contentType === 'video') {
                        $filePath = 'uploads/videos/' . $fileName;
                    } else {
                        $filePath = 'uploads/lessons/' . $fileName;
                    }
                }
            }
            
            if ($lessonId > 0) {
                // Update existing lesson
                
                $db->query(
                    "UPDATE lessons SET unit_id = ?, title = ?, content = ?, content_type = ?, video_url = ?, 
                     file_path = ?, is_downloadable = ?, iframe_code = ?, allow_submission = ?, is_published = ?, sort_order = ?
                     WHERE id = ?",
                    [$unitId, $title, $content, $contentType, $videoUrl, $filePath, $isDownloadable, $iframeCode, 
                     $allowSubmission, $isPublished, $sortOrder, $lessonId]
                );
                $message = "Lesson updated successfully!";
            } else {
                // Create new lesson
                $lessonNumber = $db->fetchOne(
                    "SELECT COALESCE(MAX(lesson_number), 0) + 1 as next_num FROM lessons WHERE unit_id = ?",
                    [$unitId]
                )['next_num'];
                
                $db->query(
                    "INSERT INTO lessons (unit_id, lesson_number, title, content, content_type, video_url, file_path, 
                     is_downloadable, iframe_code, allow_submission, sort_order, is_published) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$unitId, $lessonNumber, $title, $content, $contentType, $videoUrl, $filePath, 
                     $isDownloadable, $iframeCode, $allowSubmission, $sortOrder, $isPublished]
                );
                $lessonId = $db->lastInsertId();
                $message = "Lesson created successfully!";
            }
            
            $messageType = "success";
            logAudit($userId, 'lesson_save', 'lesson', $lessonId, "Saved lesson: $title");
            
        } elseif ($action === 'delete_lesson') {
            $lessonId = (int)$_POST['lesson_id'];
            $db->query("DELETE FROM lessons WHERE id = ?", [$lessonId]);
            $message = "Lesson deleted successfully!";
            $messageType = "success";
            
        } elseif ($action === 'save_quiz_question') {
            $questionId = !empty($_POST['question_id']) ? (int)$_POST['question_id'] : 0;
            $lessonId = (int)$_POST['lesson_id'];
            $questionText = sanitize($_POST['question_text'] ?? '');
            $questionType = $_POST['question_type'] ?? 'multiple_choice';
            $optionA = sanitize($_POST['option_a'] ?? '');
            $optionB = sanitize($_POST['option_b'] ?? '');
            $optionC = sanitize($_POST['option_c'] ?? '');
            $optionD = sanitize($_POST['option_d'] ?? '');
            $correctAnswer = sanitize($_POST['correct_answer'] ?? '');
            $points = (int)($_POST['points'] ?? 1);
            $explanation = sanitize($_POST['explanation'] ?? '');
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            
            if ($questionId > 0) {
                $db->query(
                    "UPDATE quiz_questions SET question_text = ?, question_type = ?, option_a = ?, option_b = ?, 
                     option_c = ?, option_d = ?, correct_answer = ?, points = ?, explanation = ?, sort_order = ?
                     WHERE id = ?",
                    [$questionText, $questionType, $optionA, $optionB, $optionC, $optionD, $correctAnswer, 
                     $points, $explanation, $sortOrder, $questionId]
                );
                $message = "Question updated!";
            } else {
                $db->query(
                    "INSERT INTO quiz_questions (lesson_id, question_text, question_type, option_a, option_b, 
                     option_c, option_d, correct_answer, points, explanation, sort_order) 
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
                    [$lessonId, $questionText, $questionType, $optionA, $optionB, $optionC, $optionD, 
                     $correctAnswer, $points, $explanation, $sortOrder]
                );
                $message = "Question added!";
            }
            
            $messageType = "success";
            
        } elseif ($action === 'delete_question') {
            $questionId = (int)$_POST['question_id'];
            $db->query("DELETE FROM quiz_questions WHERE id = ?", [$questionId]);
            $message = "Question deleted!";
            $messageType = "success";
        }
        
    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Get lesson for editing
$editLesson = null;
$editLessonId = isset($_GET['edit_lesson']) ? (int)$_GET['edit_lesson'] : 0;
if ($editLessonId > 0) {
    $editLesson = $db->fetchOne("SELECT * FROM lessons WHERE id = ?", [$editLessonId]);
}

// Get quiz questions for a lesson
$quizLessonId = isset($_GET['quiz_lesson']) ? (int)$_GET['quiz_lesson'] : 0;
// Also check lesson_id parameter (used when adding questions)
if ($quizLessonId == 0 && isset($_GET['lesson_id']) && isset($_GET['add_question'])) {
    $quizLessonId = (int)$_GET['lesson_id'];
}
$quizQuestions = [];
if ($quizLessonId > 0) {
    $quizQuestions = $db->fetchAll(
        "SELECT * FROM quiz_questions WHERE lesson_id = ? ORDER BY sort_order, id",
        [$quizLessonId]
    );
}

// Get all courses with units and lessons
$courses = $db->fetchAll(
    "SELECT c.id, c.title, c.level, c.provider,
            COUNT(DISTINCT u.id) as unit_count,
            COUNT(DISTINCT l.id) as lesson_count
     FROM courses c
     LEFT JOIN units u ON c.id = u.course_id
     LEFT JOIN lessons l ON u.id = l.unit_id
     WHERE c.is_active = 1
     GROUP BY c.id, c.title, c.level, c.provider
     ORDER BY c.level, c.provider"
);

// Get units for dropdown
$units = $db->fetchAll(
    "SELECT u.id, u.title, u.unit_number, c.title as course_title, c.level
     FROM units u
     JOIN courses c ON u.course_id = c.id
     WHERE c.is_active = 1
     ORDER BY c.level, c.id, u.unit_number"
);

// Get lessons for a specific unit if requested
$viewUnitId = isset($_GET['view_unit']) ? (int)$_GET['view_unit'] : 0;
$unitLessons = [];
if ($viewUnitId > 0) {
    $unitLessons = $db->fetchAll(
        "SELECT l.*
         FROM lessons l
         WHERE l.unit_id = ?
         ORDER BY l.sort_order, l.lesson_number",
        [$viewUnitId]
    );
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Enhanced Lesson Manager - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <!-- Quill Rich Text Editor (Free, No API Key Required) -->
    <link href="https://cdn.quilljs.com/1.3.6/quill.snow.css" rel="stylesheet">
    <script src="https://cdn.quilljs.com/1.3.6/quill.js"></script>
    <style>
        .lesson-type-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin: 1rem 0;
        }
        .type-card {
            padding: 1rem;
            border: 2px solid var(--border-color);
            border-radius: var(--border-radius);
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
        }
        .type-card:hover, .type-card.selected {
            border-color: var(--primary-color);
            background: var(--hover-bg);
        }
        .type-icon {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        .form-section {
            background: #f8f9fa;
            padding: 1.5rem;
            border-radius: var(--border-radius);
            margin-bottom: 1rem;
        }
        .quiz-question-card {
            background: white;
            border: 1px solid var(--border-color);
            padding: 1rem;
            margin-bottom: 1rem;
            border-radius: var(--border-radius);
        }
    </style>
</head>
<body>
    <div class="app-container">
        <aside class="sidebar">
            <div class="sidebar-header">
                <h2>Admin Panel</h2>
            </div>
            <nav class="sidebar-nav">
                <div class="unit-item">
                    <a href="dashboard.php" class="unit-header">
                        <span class="unit-title">📊 Dashboard</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="approve_enrollments.php" class="unit-header">
                        <span class="unit-title">✅ Enrollments</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="manage_courses.php" class="unit-header">
                        <span class="unit-title">📚 Courses & Units</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="manage_lessons.php" class="unit-header active">
                        <span class="unit-title">📝 Lessons & Content</span>
                    </a>
                </div>
                <div class="unit-item">
                    <a href="manage_users.php" class="unit-header">
                        <span class="unit-title">👥 Users</span>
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
                    <h1>Enhanced Lesson Manager</h1>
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
                <?php if ($message): ?>
                    <div class="alert alert-<?php echo $messageType; ?>">
                        <?php echo escape($message); ?>
                    </div>
                <?php endif; ?>

                <?php if ($editLesson || isset($_GET['add_lesson'])): ?>
                    <!-- Add/Edit Lesson Form -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title"><?php echo $editLesson ? 'Edit' : 'Add'; ?> Lesson</h2>
                        </div>
                        <div class="card-body">
                            <form method="POST" enctype="multipart/form-data" id="lessonForm">
                                <input type="hidden" name="action" value="save_lesson">
                                <?php if ($editLesson): ?>
                                    <input type="hidden" name="lesson_id" value="<?php echo $editLesson['id']; ?>">
                                <?php endif; ?>
                                
                                <div class="form-group">
                                    <label>Unit *</label>
                                    <select name="unit_id" required class="form-control">
                                        <option value="">Select Unit</option>
                                        <?php foreach ($units as $unit): ?>
                                            <option value="<?php echo $unit['id']; ?>" 
                                                <?php echo ($editLesson && $editLesson['unit_id'] == $unit['id']) ? 'selected' : ''; ?>>
                                                Level <?php echo $unit['level']; ?> - <?php echo escape($unit['course_title']); ?> → 
                                                Unit <?php echo $unit['unit_number']; ?>: <?php echo escape($unit['title']); ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="form-group">
                                    <label>Lesson Title *</label>
                                    <input type="text" name="title" value="<?php echo escape($editLesson['title'] ?? ''); ?>" 
                                           required class="form-control">
                                </div>
                                
                                <div class="form-section">
                                    <h3>Content Type</h3>
                                    <div class="lesson-type-grid">
                                        <div class="type-card <?php echo (!$editLesson || $editLesson['content_type'] == 'handout') ? 'selected' : ''; ?>" 
                                             onclick="selectType('handout')">
                                            <div class="type-icon">📄</div>
                                            <strong>Self Study Handout</strong>
                                            <small>Readable + Downloadable</small>
                                        </div>
                                        <div class="type-card <?php echo ($editLesson && $editLesson['content_type'] == 'video') ? 'selected' : ''; ?>" 
                                             onclick="selectType('video')">
                                            <div class="type-icon">🎥</div>
                                            <strong>Video Explanation</strong>
                                            <small>Iframe/URL</small>
                                        </div>
                                        <div class="type-card <?php echo ($editLesson && $editLesson['content_type'] == 'quiz') ? 'selected' : ''; ?>" 
                                             onclick="selectType('quiz')">
                                            <div class="type-icon">❓</div>
                                            <strong>Quiz Questions</strong>
                                            <small>Interactive Quiz</small>
                                        </div>
                                        <div class="type-card <?php echo ($editLesson && $editLesson['content_type'] == 'reading') ? 'selected' : ''; ?>" 
                                             onclick="selectType('reading')">
                                            <div class="type-icon">📚</div>
                                            <strong>Reading Materials</strong>
                                            <small>Articles/Resources</small>
                                        </div>
                                        <div class="type-card <?php echo ($editLesson && $editLesson['content_type'] == 'case_study') ? 'selected' : ''; ?>" 
                                             onclick="selectType('case_study')">
                                            <div class="type-icon">💼</div>
                                            <strong>Case Study</strong>
                                            <small>Activities</small>
                                        </div>
                                        <div class="type-card <?php echo ($editLesson && $editLesson['content_type'] == 'presentation') ? 'selected' : ''; ?>" 
                                             onclick="selectType('presentation')">
                                            <div class="type-icon">📊</div>
                                            <strong>Presentation</strong>
                                            <small>PowerPoint</small>
                                        </div>
                                        <div class="type-card <?php echo ($editLesson && $editLesson['content_type'] == 'assignment') ? 'selected' : ''; ?>" 
                                             onclick="selectType('assignment')">
                                            <div class="type-icon">📝</div>
                                            <strong>Assignment Activity</strong>
                                            <small>Tasks</small>
                                        </div>
                                        <div class="type-card <?php echo ($editLesson && $editLesson['content_type'] == 'brief') ? 'selected' : ''; ?>" 
                                             onclick="selectType('brief')">
                                            <div class="type-icon">📋</div>
                                            <strong>Assignment Brief</strong>
                                            <small>Instructions</small>
                                        </div>
                                        <div class="type-card <?php echo ($editLesson && $editLesson['content_type'] == 'workbook') ? 'selected' : ''; ?>" 
                                             onclick="selectType('workbook')">
                                            <div class="type-icon">📓</div>
                                            <strong>Workbook</strong>
                                            <small>Downloadable</small>
                                        </div>
                                        <div class="type-card <?php echo ($editLesson && $editLesson['content_type'] == 'recording') ? 'selected' : ''; ?>" 
                                             onclick="selectType('recording')">
                                            <div class="type-icon">🎬</div>
                                            <strong>Class Recording</strong>
                                            <small>Video</small>
                                        </div>
                                    </div>
                                    <input type="hidden" name="content_type" id="content_type" 
                                           value="<?php echo escape($editLesson['content_type'] ?? 'handout'); ?>">
                                </div>
                                
                                <div class="form-section">
                                    <h3>Content</h3>
                                    <div id="textContent">
                                        <label>Rich Text Content</label>
                                        <div id="richEditor" style="height: 300px; background: white;"></div>
                                        <textarea name="content" id="hiddenContent" style="display:none;"><?php echo $editLesson['content'] ?? ''; ?></textarea>
                                    </div>
                                    
                                    <div id="videoContent" style="display:none;">
                                        <label>Video URL (YouTube, Vimeo, etc.)</label>
                                        <input type="text" name="video_url" value="<?php echo escape($editLesson['video_url'] ?? ''); ?>" 
                                               class="form-control" placeholder="https://www.youtube.com/watch?v=...">
                                        <small>Paste YouTube or Vimeo URL</small>
                                        
                                        <div style="margin-top: 1.5rem;">
                                            <label><strong>OR Upload Video File</strong></label>
                                            <input type="file" name="lesson_file" class="form-control" accept="video/*">
                                            <small>Upload MP4, WebM, or other video formats (max 500MB)</small>
                                            <?php if ($editLesson && !empty($editLesson['file_path'] ?? '') && $editLesson['content_type'] === 'video'): ?>
                                                <br><small style="color: #27ae60;">Current: <?php echo basename($editLesson['file_path']); ?></small>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                    
                                    <div id="iframeContent" style="display:none; margin-top:1rem;">
                                        <label>Iframe Code (for embedded videos)</label>
                                        <textarea name="iframe_code" rows="4" class="form-control" 
                                                  placeholder='<iframe src="..." width="100%" height="400"></iframe>'><?php echo $editLesson['iframe_code'] ?? ''; ?></textarea>
                                    </div>
                                    
                                    <div id="fileContent" style="display:none; margin-top:1rem;">
                                        <label>Upload File</label>
                                        <input type="file" name="lesson_file" class="form-control">
                                        <?php if ($editLesson && !empty($editLesson['file_path'] ?? '')): ?>
                                            <small>Current: <?php echo basename($editLesson['file_path']); ?></small>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                
                                <div class="form-group">
                                    <label>
                                        <input type="checkbox" name="is_downloadable" 
                                               <?php echo ($editLesson && !empty($editLesson['is_downloadable'] ?? false)) ? 'checked' : ''; ?>>
                                        Allow Download
                                    </label>
                                </div>
                                
                                <div class="form-group">
                                    <label>
                                        <input type="checkbox" name="allow_submission" 
                                               <?php echo ($editLesson && !empty($editLesson['allow_submission'] ?? false)) ? 'checked' : ''; ?>>
                                        Require Learner Submission
                                    </label>
                                </div>
                                
                                <div class="form-group">
                                    <label>Sort Order</label>
                                    <input type="number" name="sort_order" value="<?php echo $editLesson['sort_order'] ?? 0; ?>" 
                                           class="form-control" style="width:100px;">
                                </div>
                                
                                <div class="form-group">
                                    <label>
                                        <input type="checkbox" name="is_published" 
                                               <?php echo (!$editLesson || $editLesson['is_published']) ? 'checked' : ''; ?>>
                                        Published (visible to learners)
                                    </label>
                                </div>
                                
                                <button type="submit" class="btn btn-primary">Save Lesson</button>
                                <a href="manage_lessons.php" class="btn btn-secondary">Cancel</a>
                            </form>
                        </div>
                    </div>
                    
                <?php elseif ($quizLessonId > 0): ?>
                    <!-- Quiz Question Manager -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">Quiz Questions</h2>
                        </div>
                        <div class="card-body">
                            <a href="?add_question=1&lesson_id=<?php echo $quizLessonId; ?>" class="btn btn-primary" style="margin-bottom:1rem;">+ Add Question</a>
                            <a href="manage_lessons.php" class="btn btn-secondary" style="margin-bottom:1rem;">← Back to Lessons</a>
                            
                            <?php if (isset($_GET['add_question'])): ?>
                                <!-- Add Question Form -->
                                <div class="form-section">
                                    <h3>Add Question</h3>
                                    <form method="POST">
                                        <input type="hidden" name="action" value="save_quiz_question">
                                        <input type="hidden" name="lesson_id" value="<?php echo $quizLessonId; ?>">
                                        
                                        <div class="form-group">
                                            <label>Question Type</label>
                                            <select name="question_type" class="form-control" onchange="toggleOptions(this.value)">
                                                <option value="multiple_choice">Multiple Choice</option>
                                                <option value="true_false">True/False</option>
                                                <option value="short_answer">Short Answer</option>
                                            </select>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Question Text *</label>
                                            <textarea name="question_text" rows="3" required class="form-control"></textarea>
                                        </div>
                                        
                                        <div id="mcOptions">
                                            <div class="form-group">
                                                <label>Option A</label>
                                                <input type="text" name="option_a" class="form-control">
                                            </div>
                                            <div class="form-group">
                                                <label>Option B</label>
                                                <input type="text" name="option_b" class="form-control">
                                            </div>
                                            <div class="form-group">
                                                <label>Option C</label>
                                                <input type="text" name="option_c" class="form-control">
                                            </div>
                                            <div class="form-group">
                                                <label>Option D</label>
                                                <input type="text" name="option_d" class="form-control">
                                            </div>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Correct Answer *</label>
                                            <input type="text" name="correct_answer" required class="form-control" 
                                                   placeholder="Enter A, B, C, D or the answer text">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Points</label>
                                            <input type="number" name="points" value="1" class="form-control" style="width:100px;">
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Explanation (shown after answer)</label>
                                            <textarea name="explanation" rows="2" class="form-control"></textarea>
                                        </div>
                                        
                                        <div class="form-group">
                                            <label>Sort Order</label>
                                            <input type="number" name="sort_order" value="0" class="form-control" style="width:100px;">
                                        </div>
                                        
                                        <button type="submit" class="btn btn-primary">Add Question</button>
                                        <a href="?quiz_lesson=<?php echo $quizLessonId; ?>" class="btn btn-secondary">Cancel</a>
                                    </form>
                                </div>
                            <?php endif; ?>
                            
                            <!-- Questions List -->
                            <h3>Questions (<?php echo count($quizQuestions); ?>)</h3>
                            <?php foreach ($quizQuestions as $idx => $q): ?>
                                <div class="quiz-question-card">
                                    <strong>Q<?php echo $idx + 1; ?>:</strong> <?php echo escape($q['question_text']); ?>
                                    <br><small>Type: <?php echo ucfirst(str_replace('_', ' ', $q['question_type'])); ?> | Points: <?php echo $q['points']; ?></small>
                                    <?php if ($q['question_type'] == 'multiple_choice'): ?>
                                        <ul style="margin:0.5rem 0;">
                                            <li>A: <?php echo escape($q['option_a']); ?></li>
                                            <li>B: <?php echo escape($q['option_b']); ?></li>
                                            <li>C: <?php echo escape($q['option_c']); ?></li>
                                            <li>D: <?php echo escape($q['option_d']); ?></li>
                                        </ul>
                                    <?php endif; ?>
                                    <strong>Correct: </strong><?php echo escape($q['correct_answer']); ?>
                                    <div style="margin-top:0.5rem;">
                                        <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this question?');">
                                            <input type="hidden" name="action" value="delete_question">
                                            <input type="hidden" name="question_id" value="<?php echo $q['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                        </form>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                
                <?php elseif ($viewUnitId > 0): ?>
                    <!-- Lessons List -->
                        <div class="card">
                            <div class="card-header">
                                <h2 class="card-title">Lessons</h2>
                            </div>
                            <div class="card-body">
                                <a href="manage_lessons.php" class="btn btn-secondary" style="margin-bottom:1rem;">← Back</a>
                                <a href="?add_lesson=1&unit_id=<?php echo $viewUnitId; ?>" class="btn btn-primary" style="margin-bottom:1rem;">+ Add Lesson</a>
                                
                                <table class="data-table">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Title</th>
                                            <th>Type</th>
                                            <th>Status</th>
                                            <th>Quiz Questions</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($unitLessons as $lesson): ?>
                                            <tr>
                                                <td><?php echo $lesson['lesson_number']; ?></td>
                                                <td><?php echo escape($lesson['title']); ?></td>
                                                <td>
                                                    <span class="badge" style="background:#9b59b6;color:white;">
                                                        <?php echo ucfirst(str_replace('_', ' ', $lesson['content_type'])); ?>
                                                    </span>
                                                </td>
                                                <td>
                                                    <?php if ($lesson['is_published']): ?>
                                                        <span class="badge" style="background:#27ae60;color:white;">Published</span>
                                                    <?php else: ?>
                                                        <span class="badge" style="background:#95a5a6;color:white;">Draft</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($lesson['content_type'] == 'quiz'): ?>
                                                        Quiz
                                                    <?php else: ?>
                                                        -
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <a href="?edit_lesson=<?php echo $lesson['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                                    <?php if ($lesson['content_type'] == 'quiz'): ?>
                                                        <a href="?quiz_lesson=<?php echo $lesson['id']; ?>" class="btn btn-sm btn-success">Questions</a>
                                                    <?php endif; ?>
                                                    <form method="POST" style="display:inline;" onsubmit="return confirm('Delete this lesson?');">
                                                        <input type="hidden" name="action" value="delete_lesson">
                                                        <input type="hidden" name="lesson_id" value="<?php echo $lesson['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    
                <?php else: ?>
                    <!-- Course/Unit Selector -->
                    <div class="card">
                        <div class="card-header">
                            <h2 class="card-title">Select Course & Unit</h2>
                        </div>
                        <div class="card-body">
                            <?php foreach ($courses as $course): ?>
                                <div style="margin-bottom:2rem; padding:1rem; border:1px solid var(--border-color); border-radius:var(--border-radius);">
                                    <h3>Level <?php echo $course['level']; ?>: <?php echo escape($course['title']); ?></h3>
                                    <small><?php echo escape($course['provider']); ?> | 
                                           <?php echo $course['unit_count']; ?> units, <?php echo $course['lesson_count']; ?> lessons</small>
                                    
                                    <?php
                                    $courseUnits = $db->fetchAll(
                                        "SELECT u.*, COUNT(l.id) as lesson_count 
                                         FROM units u 
                                         LEFT JOIN lessons l ON u.id = l.unit_id 
                                         WHERE u.course_id = ? 
                                         GROUP BY u.id 
                                         ORDER BY u.unit_number",
                                        [$course['id']]
                                    );
                                    ?>
                                    
                                    <div style="margin-top:1rem;">
                                        <?php foreach ($courseUnits as $unit): ?>
                                            <div style="padding:0.5rem; margin:0.5rem 0; background:#f8f9fa; border-radius:4px;">
                                                <strong>Unit <?php echo $unit['unit_number']; ?>:</strong> 
                                                <?php echo escape($unit['title']); ?>
                                                <span class="badge" style="background:#3498db;color:white;margin-left:0.5rem;">
                                                    <?php echo $unit['lesson_count']; ?> lessons
                                                </span>
                                                <div style="margin-top:0.5rem;">
                                                    <a href="?view_unit=<?php echo $unit['id']; ?>" class="btn btn-sm btn-primary">View Lessons</a>
                                                    <a href="?add_lesson=1&unit_id=<?php echo $unit['id']; ?>" class="btn btn-sm btn-success">+ Add Lesson</a>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        // Initialize Quill Rich Text Editor
        var quill;
        document.addEventListener('DOMContentLoaded', function() {
            var toolbarOptions = [
                [{ 'header': [1, 2, 3, false] }],
                ['bold', 'italic', 'underline', 'strike'],
                [{ 'color': [] }, { 'background': [] }],
                [{ 'list': 'ordered'}, { 'list': 'bullet' }],
                [{ 'align': [] }],
                ['link', 'image'],
                ['clean']
            ];
            
            quill = new Quill('#richEditor', {
                theme: 'snow',
                modules: {
                    toolbar: toolbarOptions
                }
            });
            
            // Load existing content
            var existingContent = document.getElementById('hiddenContent').value;
            if (existingContent) {
                quill.root.innerHTML = existingContent;
            }
            
            // Sync content to hidden textarea before form submit
            document.getElementById('lessonForm').addEventListener('submit', function() {
                document.getElementById('hiddenContent').value = quill.root.innerHTML;
            });
        });
        
        // Content type selection
        function selectType(type) {
            document.querySelectorAll('.type-card').forEach(card => card.classList.remove('selected'));
            event.currentTarget.classList.add('selected');
            document.getElementById('content_type').value = type;
            
            // Show/hide relevant fields
            const showVideo = ['video', 'recording'].includes(type);
            const showFile = ['handout', 'reading', 'presentation', 'brief', 'workbook', 'assignment'].includes(type);
            
            document.getElementById('videoContent').style.display = showVideo ? 'block' : 'none';
            document.getElementById('iframeContent').style.display = showVideo ? 'block' : 'none';
            document.getElementById('fileContent').style.display = showFile ? 'block' : 'none';
        }
        
        function toggleOptions(type) {
            document.getElementById('mcOptions').style.display = type === 'multiple_choice' ? 'block' : 'none';
        }
        
        // Initialize field visibility on load (separate from Quill init)
        window.addEventListener('load', function() {
            const currentType = document.getElementById('content_type').value;
            const showVideo = ['video', 'recording'].includes(currentType);
            const showFile = ['handout', 'reading', 'presentation', 'brief', 'workbook', 'assignment'].includes(currentType);
            
            if (showVideo) {
                document.getElementById('videoContent').style.display = 'block';
                document.getElementById('iframeContent').style.display = 'block';
            }
            if (showFile) {
                document.getElementById('fileContent').style.display = 'block';
            }
        });
    </script>
</body>
</html>

