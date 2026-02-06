<?php
/**
 * Admin Panel - Manage Courses, Units, and Lessons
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
$activeTab = $_GET['tab'] ?? 'courses';

// Handle Course Actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    try {
        // Course Actions
        if ($action === 'add_course') {
            $title = sanitize($_POST['title'] ?? '');
            $level = $_POST['level'] ?? '2';
            $provider = sanitize($_POST['provider'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            
            if (empty($title) || empty($provider)) {
                throw new Exception('Title and provider are required');
            }
            
            $db->query(
                "INSERT INTO courses (title, level, provider, description, is_active) VALUES (?, ?, ?, ?, 1)",
                [$title, $level, $provider, $description]
            );
            
            $message = "Course added successfully!";
            $messageType = "success";
            logAudit($userId, 'course_create', 'course', $db->lastInsertId(), "Created course: $title");
            
        } elseif ($action === 'edit_course') {
            $courseId = (int)$_POST['course_id'];
            $title = sanitize($_POST['title'] ?? '');
            $level = $_POST['level'] ?? '2';
            $provider = sanitize($_POST['provider'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            
            $db->query(
                "UPDATE courses SET title = ?, level = ?, provider = ?, description = ?, is_active = ? WHERE id = ?",
                [$title, $level, $provider, $description, $isActive, $courseId]
            );
            
            $message = "Course updated successfully!";
            $messageType = "success";
            logAudit($userId, 'course_update', 'course', $courseId, "Updated course: $title");
            
        } elseif ($action === 'delete_course') {
            $courseId = (int)$_POST['course_id'];
            
            // Check if course has enrollments
            $enrollmentCount = $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE course_id = ?", [$courseId])['count'];
            
            if ($enrollmentCount > 0) {
                throw new Exception("Cannot delete course with active enrollments. Deactivate instead.");
            }
            
            $db->query("DELETE FROM courses WHERE id = ?", [$courseId]);
            $message = "Course deleted successfully!";
            $messageType = "success";
            logAudit($userId, 'course_delete', 'course', $courseId, "Deleted course");
            
        } 
        // Unit Actions
        elseif ($action === 'add_unit') {
            $courseId = (int)$_POST['course_id'];
            $unitNumber = (int)$_POST['unit_number'];
            $title = sanitize($_POST['title'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            
            $db->query(
                "INSERT INTO units (course_id, unit_number, title, description, sort_order) VALUES (?, ?, ?, ?, ?)",
                [$courseId, $unitNumber, $title, $description, $sortOrder]
            );
            
            $message = "Unit added successfully!";
            $messageType = "success";
            $activeTab = 'units';
            logAudit($userId, 'unit_create', 'unit', $db->lastInsertId(), "Created unit: $title");
            
        } elseif ($action === 'edit_unit') {
            $unitId = (int)$_POST['unit_id'];
            $unitNumber = (int)$_POST['unit_number'];
            $title = sanitize($_POST['title'] ?? '');
            $description = sanitize($_POST['description'] ?? '');
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            
            $db->query(
                "UPDATE units SET unit_number = ?, title = ?, description = ?, sort_order = ? WHERE id = ?",
                [$unitNumber, $title, $description, $sortOrder, $unitId]
            );
            
            $message = "Unit updated successfully!";
            $messageType = "success";
            $activeTab = 'units';
            logAudit($userId, 'unit_update', 'unit', $unitId, "Updated unit: $title");
            
        } elseif ($action === 'delete_unit') {
            $unitId = (int)$_POST['unit_id'];
            
            // Check if unit has lessons
            $lessonCount = $db->fetchOne("SELECT COUNT(*) as count FROM lessons WHERE unit_id = ?", [$unitId])['count'];
            
            if ($lessonCount > 0) {
                throw new Exception("Cannot delete unit with lessons. Delete lessons first.");
            }
            
            $db->query("DELETE FROM units WHERE id = ?", [$unitId]);
            $message = "Unit deleted successfully!";
            $messageType = "success";
            $activeTab = 'units';
            logAudit($userId, 'unit_delete', 'unit', $unitId, "Deleted unit");
            
        }
        // Lesson Actions
        elseif ($action === 'add_lesson') {
            $unitId = (int)$_POST['unit_id'];
            $lessonNumber = sanitize($_POST['lesson_number'] ?? '');
            $title = sanitize($_POST['title'] ?? '');
            $contentType = $_POST['content_type'] ?? 'text';
            $content = $_POST['content'] ?? '';
            $videoUrl = sanitize($_POST['video_url'] ?? '');
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            $isPublished = isset($_POST['is_published']) ? 1 : 0;
            
            $db->query(
                "INSERT INTO lessons (unit_id, lesson_number, title, content_type, content, video_url, sort_order, is_published) 
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?)",
                [$unitId, $lessonNumber, $title, $contentType, $content, $videoUrl, $sortOrder, $isPublished]
            );
            
            $message = "Lesson added successfully!";
            $messageType = "success";
            $activeTab = 'lessons';
            logAudit($userId, 'lesson_create', 'lesson', $db->lastInsertId(), "Created lesson: $title");
            
        } elseif ($action === 'edit_lesson') {
            $lessonId = (int)$_POST['lesson_id'];
            $lessonNumber = sanitize($_POST['lesson_number'] ?? '');
            $title = sanitize($_POST['title'] ?? '');
            $contentType = $_POST['content_type'] ?? 'text';
            $content = $_POST['content'] ?? '';
            $videoUrl = sanitize($_POST['video_url'] ?? '');
            $sortOrder = (int)($_POST['sort_order'] ?? 0);
            $isPublished = isset($_POST['is_published']) ? 1 : 0;
            
            $db->query(
                "UPDATE lessons SET lesson_number = ?, title = ?, content_type = ?, content = ?, video_url = ?, sort_order = ?, is_published = ? 
                 WHERE id = ?",
                [$lessonNumber, $title, $contentType, $content, $videoUrl, $sortOrder, $isPublished, $lessonId]
            );
            
            $message = "Lesson updated successfully!";
            $messageType = "success";
            $activeTab = 'lessons';
            logAudit($userId, 'lesson_update', 'lesson', $lessonId, "Updated lesson: $title");
            
        } elseif ($action === 'delete_lesson') {
            $lessonId = (int)$_POST['lesson_id'];
            $db->query("DELETE FROM lessons WHERE id = ?", [$lessonId]);
            $message = "Lesson deleted successfully!";
            $messageType = "success";
            $activeTab = 'lessons';
            logAudit($userId, 'lesson_delete', 'lesson', $lessonId, "Deleted lesson");
        }
        
    } catch (Exception $e) {
        $message = "Error: " . $e->getMessage();
        $messageType = "error";
    }
}

// Get data for display
$courses = [];
try {
    $courses = $db->fetchAll("SELECT id, title, level, provider, description, is_active, created_at FROM courses ORDER BY level, provider, title");
} catch (Exception $e) {
    // Table might not exist or have different structure
    error_log("Error fetching courses: " . $e->getMessage());
    $courses = [];
}

$units = $db->fetchAll(
    "SELECT u.*, c.title as course_title, c.level, c.provider,
            (SELECT COUNT(*) FROM lessons WHERE unit_id = u.id) as lesson_count
     FROM units u
     JOIN courses c ON u.course_id = c.id
     ORDER BY c.level, c.provider, u.sort_order, u.unit_number"
);

$lessons = $db->fetchAll(
    "SELECT l.*, u.title as unit_title, u.unit_number, c.title as course_title, c.level, c.provider
     FROM lessons l
     JOIN units u ON l.unit_id = u.id
     JOIN courses c ON u.course_id = c.id
     ORDER BY c.level, c.provider, u.sort_order, l.sort_order"
);

// Get editing data
$editCourse = null;
$editUnit = null;
$editLesson = null;

if (isset($_GET['edit_course'])) {
    $editCourse = $db->fetchOne("SELECT * FROM courses WHERE id = ?", [(int)$_GET['edit_course']]);
}
if (isset($_GET['edit_unit'])) {
    $editUnit = $db->fetchOne("SELECT * FROM units WHERE id = ?", [(int)$_GET['edit_unit']]);
}
if (isset($_GET['edit_lesson'])) {
    $editLesson = $db->fetchOne("SELECT * FROM lessons WHERE id = ?", [(int)$_GET['edit_lesson']]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Content - <?php echo APP_NAME; ?></title>
    <link rel="stylesheet" href="../assets/css/style.css">
    <style>
        .tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            border-bottom: 2px solid var(--border-color);
        }
        .tab {
            padding: 0.75rem 1.5rem;
            background: none;
            border: none;
            color: var(--text-secondary);
            cursor: pointer;
            font-weight: 600;
            text-decoration: none;
            border-bottom: 3px solid transparent;
            transition: all 0.3s;
        }
        .tab.active {
            color: var(--primary-color);
            border-bottom-color: var(--primary-color);
        }
        .content-table {
            width: 100%;
            border-collapse: collapse;
        }
        .content-table th {
            background: var(--primary-color);
            color: white;
            padding: 0.75rem;
            text-align: left;
            font-weight: 600;
        }
        .content-table td {
            padding: 0.75rem;
            border-bottom: 1px solid var(--border-color);
        }
        .content-table tr:hover {
            background: var(--hover-bg);
        }
        .form-group {
            margin-bottom: 1rem;
        }
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
        }
        .form-group input,
        .form-group select,
        .form-group textarea {
            width: 100%;
            padding: 0.5rem;
            border: 1px solid var(--border-color);
            border-radius: var(--border-radius);
        }
        .form-group textarea {
            min-height: 100px;
            font-family: inherit;
        }
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.active {
            display: flex;
        }
        .modal {
            background: white;
            padding: 2rem;
            border-radius: var(--border-radius);
            max-width: 600px;
            width: 90%;
            max-height: 90vh;
            overflow-y: auto;
        }
        .badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 20px;
            font-size: 0.875rem;
            font-weight: 600;
        }
        .badge-level { background: var(--primary-color); color: white; }
        .badge-active { background: #27ae60; color: white; }
        .badge-inactive { background: #95a5a6; color: white; }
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
                    <a href="manage_courses.php" class="unit-header active">
                        <span class="unit-title">📚 Courses</span>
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
                    <h1>Manage Content</h1>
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

                <!-- Tabs -->
                <div class="tabs">
                    <a href="?tab=courses" class="tab <?php echo $activeTab === 'courses' ? 'active' : ''; ?>">
                        Courses (<?php echo count($courses); ?>)
                    </a>
                    <a href="?tab=units" class="tab <?php echo $activeTab === 'units' ? 'active' : ''; ?>">
                        Units (<?php echo count($units); ?>)
                    </a>
                    <a href="?tab=lessons" class="tab <?php echo $activeTab === 'lessons' ? 'active' : ''; ?>">
                        Lessons (<?php echo count($lessons); ?>)
                    </a>
                </div>

                <!-- Courses Tab -->
                <?php if ($activeTab === 'courses'): ?>
                    <div class="card">
                        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                            <h2 class="card-title">Courses</h2>
                            <button onclick="showAddCourse()" class="btn btn-primary">+ Add Course</button>
                        </div>
                        <div class="card-body">
                            <table class="content-table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Level</th>
                                        <th>Provider</th>
                                        <th>Status</th>
                                        <th>Enrollments</th>
                                        <th>Units</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($courses as $course): ?>
                                        <?php
                                        $enrollCount = $db->fetchOne("SELECT COUNT(*) as count FROM enrollments WHERE course_id = ?", [$course['id']])['count'];
                                        $unitCount = $db->fetchOne("SELECT COUNT(*) as count FROM units WHERE course_id = ?", [$course['id']])['count'];
                                        ?>
                                        <tr>
                                            <td><?php echo escape($course['title']); ?></td>
                                            <td><span class="badge badge-level">Level <?php echo $course['level']; ?></span></td>
                                            <td><?php echo escape($course['provider']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $course['is_active'] ? 'active' : 'inactive'; ?>">
                                                    <?php echo $course['is_active'] ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td><?php echo $enrollCount; ?></td>
                                            <td><?php echo $unitCount; ?></td>
                                            <td>
                                                <a href="?tab=courses&edit_course=<?php echo $course['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                                <?php if ($enrollCount == 0): ?>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this course?');">
                                                        <input type="hidden" name="action" value="delete_course">
                                                        <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Add/Edit Course Form -->
                    <?php if ($editCourse || isset($_GET['add'])): ?>
                        <div class="card" style="margin-top: 1rem;">
                            <div class="card-header">
                                <h2 class="card-title"><?php echo $editCourse ? 'Edit' : 'Add'; ?> Course</h2>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="<?php echo $editCourse ? 'edit_course' : 'add_course'; ?>">
                                    <?php if ($editCourse): ?>
                                        <input type="hidden" name="course_id" value="<?php echo $editCourse['id']; ?>">
                                    <?php endif; ?>
                                    
                                    <div class="form-group">
                                        <label>Course Title *</label>
                                        <input type="text" name="title" value="<?php echo escape($editCourse['title'] ?? ''); ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Level *</label>
                                        <select name="level" required>
                                            <option value="2" <?php echo ($editCourse['level'] ?? '2') == '2' ? 'selected' : ''; ?>>Level 2</option>
                                            <option value="3" <?php echo ($editCourse['level'] ?? '') == '3' ? 'selected' : ''; ?>>Level 3</option>
                                            <option value="4" <?php echo ($editCourse['level'] ?? '') == '4' ? 'selected' : ''; ?>>Level 4</option>
                                            <option value="5" <?php echo ($editCourse['level'] ?? '') == '5' ? 'selected' : ''; ?>>Level 5</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Provider *</label>
                                        <input type="text" name="provider" value="<?php echo escape($editCourse['provider'] ?? ''); ?>" placeholder="NCFE, TQUK, FOCUS, HIGHFIELD, etc." required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Description</label>
                                        <textarea name="description"><?php echo escape($editCourse['description'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <?php if ($editCourse): ?>
                                        <div class="form-group">
                                            <label>
                                                <input type="checkbox" name="is_active" <?php echo $editCourse['is_active'] ? 'checked' : ''; ?>>
                                                Active
                                            </label>
                                        </div>
                                    <?php endif; ?>
                                    
                                    <button type="submit" class="btn btn-primary">Save Course</button>
                                    <a href="?tab=courses" class="btn btn-secondary">Cancel</a>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>

                <!-- Units Tab -->
                <?php elseif ($activeTab === 'units'): ?>
                    <div class="card">
                        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                            <h2 class="card-title">Units (Sections)</h2>
                            <button onclick="showAddUnit()" class="btn btn-primary">+ Add Unit</button>
                        </div>
                        <div class="card-body">
                            <table class="content-table">
                                <thead>
                                    <tr>
                                        <th>Course</th>
                                        <th>Unit #</th>
                                        <th>Title</th>
                                        <th>Sort Order</th>
                                        <th>Lessons</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($units as $unit): ?>
                                        <tr>
                                            <td>
                                                <span class="badge badge-level">L<?php echo $unit['level']; ?></span>
                                                <?php echo escape($unit['provider']); ?> -
                                                <?php echo escape($unit['course_title']); ?>
                                            </td>
                                            <td><?php echo $unit['unit_number']; ?></td>
                                            <td><?php echo escape($unit['title']); ?></td>
                                            <td><?php echo $unit['sort_order']; ?></td>
                                            <td><?php echo $unit['lesson_count']; ?></td>
                                            <td>
                                                <a href="?tab=units&edit_unit=<?php echo $unit['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                                <?php if ($unit['lesson_count'] == 0): ?>
                                                    <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this unit?');">
                                                        <input type="hidden" name="action" value="delete_unit">
                                                        <input type="hidden" name="unit_id" value="<?php echo $unit['id']; ?>">
                                                        <button type="submit" class="btn btn-sm btn-danger">Delete</button>
                                                    </form>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Add/Edit Unit Form -->
                    <?php if ($editUnit || isset($_GET['add'])): ?>
                        <div class="card" style="margin-top: 1rem;">
                            <div class="card-header">
                                <h2 class="card-title"><?php echo $editUnit ? 'Edit' : 'Add'; ?> Unit</h2>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="<?php echo $editUnit ? 'edit_unit' : 'add_unit'; ?>">
                                    <?php if ($editUnit): ?>
                                        <input type="hidden" name="unit_id" value="<?php echo $editUnit['id']; ?>">
                                    <?php endif; ?>
                                    
                                    <div class="form-group">
                                        <label>Course *</label>
                                        <select name="course_id" required <?php echo $editUnit ? 'disabled' : ''; ?>>
                                            <option value="">Select a course</option>
                                            <?php foreach ($courses as $course): ?>
                                                <option value="<?php echo $course['id']; ?>" <?php echo ($editUnit['course_id'] ?? '') == $course['id'] ? 'selected' : ''; ?>>
                                                    Level <?php echo $course['level']; ?> - <?php echo escape($course['provider']); ?> - <?php echo escape($course['title']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if ($editUnit): ?>
                                            <input type="hidden" name="course_id" value="<?php echo $editUnit['course_id']; ?>">
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Unit Number *</label>
                                        <input type="number" name="unit_number" value="<?php echo $editUnit['unit_number'] ?? ''; ?>" min="1" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Unit Title *</label>
                                        <input type="text" name="title" value="<?php echo escape($editUnit['title'] ?? ''); ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Description</label>
                                        <textarea name="description"><?php echo escape($editUnit['description'] ?? ''); ?></textarea>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Sort Order</label>
                                        <input type="number" name="sort_order" value="<?php echo $editUnit['sort_order'] ?? '0'; ?>" min="0">
                                        <small>Used for ordering units in the course</small>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Save Unit</button>
                                    <a href="?tab=units" class="btn btn-secondary">Cancel</a>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>

                <!-- Lessons Tab -->
                <?php elseif ($activeTab === 'lessons'): ?>
                    <div class="card">
                        <div class="card-header" style="display: flex; justify-content: space-between; align-items: center;">
                            <h2 class="card-title">Lessons (Subsections)</h2>
                            <button onclick="showAddLesson()" class="btn btn-primary">+ Add Lesson</button>
                        </div>
                        <div class="card-body">
                            <table class="content-table">
                                <thead>
                                    <tr>
                                        <th>Unit</th>
                                        <th>Lesson #</th>
                                        <th>Title</th>
                                        <th>Type</th>
                                        <th>Published</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($lessons as $lesson): ?>
                                        <tr>
                                            <td>
                                                <small class="text-muted">
                                                    <?php echo escape($lesson['course_title']); ?><br>
                                                    Unit <?php echo $lesson['unit_number']; ?>: <?php echo escape($lesson['unit_title']); ?>
                                                </small>
                                            </td>
                                            <td><?php echo escape($lesson['lesson_number']); ?></td>
                                            <td><?php echo escape($lesson['title']); ?></td>
                                            <td><?php echo ucfirst($lesson['content_type']); ?></td>
                                            <td>
                                                <span class="badge badge-<?php echo $lesson['is_published'] ? 'active' : 'inactive'; ?>">
                                                    <?php echo $lesson['is_published'] ? 'Yes' : 'No'; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <a href="?tab=lessons&edit_lesson=<?php echo $lesson['id']; ?>" class="btn btn-sm btn-primary">Edit</a>
                                                <form method="POST" style="display: inline;" onsubmit="return confirm('Delete this lesson?');">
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

                    <!-- Add/Edit Lesson Form -->
                    <?php if ($editLesson || isset($_GET['add'])): ?>
                        <div class="card" style="margin-top: 1rem;">
                            <div class="card-header">
                                <h2 class="card-title"><?php echo $editLesson ? 'Edit' : 'Add'; ?> Lesson</h2>
                            </div>
                            <div class="card-body">
                                <form method="POST">
                                    <input type="hidden" name="action" value="<?php echo $editLesson ? 'edit_lesson' : 'add_lesson'; ?>">
                                    <?php if ($editLesson): ?>
                                        <input type="hidden" name="lesson_id" value="<?php echo $editLesson['id']; ?>">
                                    <?php endif; ?>
                                    
                                    <div class="form-group">
                                        <label>Unit *</label>
                                        <select name="unit_id" required <?php echo $editLesson ? 'disabled' : ''; ?>>
                                            <option value="">Select a unit</option>
                                            <?php foreach ($units as $unit): ?>
                                                <option value="<?php echo $unit['id']; ?>" <?php echo ($editLesson['unit_id'] ?? '') == $unit['id'] ? 'selected' : ''; ?>>
                                                    <?php echo escape($unit['course_title']); ?> - Unit <?php echo $unit['unit_number']; ?>: <?php echo escape($unit['title']); ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <?php if ($editLesson): ?>
                                            <input type="hidden" name="unit_id" value="<?php echo $editLesson['unit_id']; ?>">
                                        <?php endif; ?>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Lesson Number *</label>
                                        <input type="text" name="lesson_number" value="<?php echo escape($editLesson['lesson_number'] ?? ''); ?>" placeholder="1.1" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Lesson Title *</label>
                                        <input type="text" name="title" value="<?php echo escape($editLesson['title'] ?? ''); ?>" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Content Type *</label>
                                        <select name="content_type" required>
                                            <option value="text" <?php echo ($editLesson['content_type'] ?? 'text') == 'text' ? 'selected' : ''; ?>>Text Content</option>
                                            <option value="video" <?php echo ($editLesson['content_type'] ?? '') == 'video' ? 'selected' : ''; ?>>Video</option>
                                            <option value="quiz" <?php echo ($editLesson['content_type'] ?? '') == 'quiz' ? 'selected' : ''; ?>>Quiz</option>
                                            <option value="assignment" <?php echo ($editLesson['content_type'] ?? '') == 'assignment' ? 'selected' : ''; ?>>Assignment</option>
                                            <option value="download" <?php echo ($editLesson['content_type'] ?? '') == 'download' ? 'selected' : ''; ?>>Download</option>
                                        </select>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Content</label>
                                        <textarea name="content" rows="10"><?php echo escape($editLesson['content'] ?? ''); ?></textarea>
                                        <small>HTML content, quiz questions (JSON), or assignment instructions</small>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Video URL (if video type)</label>
                                        <input type="url" name="video_url" value="<?php echo escape($editLesson['video_url'] ?? ''); ?>" placeholder="https://...">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>Sort Order</label>
                                        <input type="number" name="sort_order" value="<?php echo $editLesson['sort_order'] ?? '0'; ?>" min="0">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label>
                                            <input type="checkbox" name="is_published" <?php echo ($editLesson['is_published'] ?? 1) ? 'checked' : ''; ?>>
                                            Published (visible to learners)
                                        </label>
                                    </div>
                                    
                                    <button type="submit" class="btn btn-primary">Save Lesson</button>
                                    <a href="?tab=lessons" class="btn btn-secondary">Cancel</a>
                                </form>
                            </div>
                        </div>
                    <?php endif; ?>
                <?php endif; ?>
            </div>
        </main>
    </div>

    <script>
        function showAddCourse() {
            window.location.href = '?tab=courses&add=1';
        }
        function showAddUnit() {
            window.location.href = '?tab=units&add=1';
        }
        function showAddLesson() {
            window.location.href = '?tab=lessons&add=1';
        }
    </script>
</body>
</html>
