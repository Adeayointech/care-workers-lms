<?php
/**
 * API: Submit Assignment
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

// Check authentication
requireAuth();

if (!isAjax() || $_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(400);
    die('Invalid request');
}

$lessonId = $_POST['lesson_id'] ?? null;
$submission = $_POST['submission'] ?? '';

if (!$lessonId || empty($submission)) {
    jsonResponse(['success' => false, 'message' => 'Lesson ID and submission content required'], 400);
}

$db = db();
$userId = getCurrentUserId();

// Verify lesson exists and is an assignment
$lesson = $db->fetchOne(
    "SELECT id FROM lessons WHERE id = ? AND content_type = 'assignment' AND is_published = 1",
    [$lessonId]
);

if (!$lesson) {
    jsonResponse(['success' => false, 'message' => 'Assignment not found'], 404);
}

try {
    $filePath = null;
    
    // Handle file upload if provided
    if (isset($_FILES['evidence']) && $_FILES['evidence']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['evidence'];
        
        // Validate file
        if ($file['size'] > UPLOAD_MAX_SIZE) {
            jsonResponse(['success' => false, 'message' => 'File too large'], 400);
        }
        
        if (!isAllowedFileType($file['name'])) {
            jsonResponse(['success' => false, 'message' => 'File type not allowed'], 400);
        }
        
        // Generate unique filename
        $ext = getFileExtension($file['name']);
        $filename = $userId . '_' . $lessonId . '_' . time() . '.' . $ext;
        $destination = UPLOAD_PATH . $filename;
        
        // Create upload directory if it doesn't exist
        if (!file_exists(UPLOAD_PATH)) {
            mkdir(UPLOAD_PATH, 0755, true);
        }
        
        // Move uploaded file
        if (move_uploaded_file($file['tmp_name'], $destination)) {
            $filePath = $filename;
        }
    }
    
    // Insert submission
    $db->query(
        "INSERT INTO submissions (user_id, lesson_id, submission_type, content, file_path, status, submitted_at) 
         VALUES (?, ?, 'assignment', ?, ?, 'pending', NOW())",
        [$userId, $lessonId, $submission, $filePath]
    );
    
    // Update progress to completed
    $db->query(
        "INSERT INTO progress (user_id, lesson_id, status, started_at, completed_at) 
         VALUES (?, ?, 'completed', NOW(), NOW())
         ON DUPLICATE KEY UPDATE status = 'completed', completed_at = NOW()",
        [$userId, $lessonId]
    );
    
    logAudit($userId, 'assignment_submit', 'lesson', $lessonId, "Submitted assignment");
    
    jsonResponse([
        'success' => true,
        'message' => 'Assignment submitted successfully'
    ]);
    
} catch (Exception $e) {
    error_log('Assignment submission error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Failed to submit assignment'], 500);
}
