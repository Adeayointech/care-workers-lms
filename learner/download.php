<?php
/**
 * Secure File Download Handler
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/db.php';

requireRole('learner');

$lessonId = isset($_GET['lesson_id']) ? (int)$_GET['lesson_id'] : 0;

if (!$lessonId) {
    die("Invalid lesson ID");
}

$db = db();
$userId = getCurrentUserId();

// Get lesson and verify access
$lesson = $db->fetchOne(
    "SELECT l.file_path, l.title, l.is_downloadable
     FROM lessons l
     JOIN units u ON l.unit_id = u.id
     JOIN enrollments e ON u.course_id = e.course_id
     WHERE l.id = ? AND e.user_id = ? AND e.status = 'active' AND l.is_published = 1",
    [$lessonId, $userId]
);

if (!$lesson || !$lesson['is_downloadable'] || empty($lesson['file_path'])) {
    die("File not available or access denied");
}

$filePath = __DIR__ . '/../' . $lesson['file_path'];

if (!file_exists($filePath)) {
    die("File not found on server");
}

// Get file info
$fileName = basename($filePath);
$fileSize = filesize($filePath);
$mimeType = mime_content_type($filePath);

// Set headers for download
header('Content-Type: ' . $mimeType);
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Length: ' . $fileSize);
header('Cache-Control: must-revalidate');
header('Pragma: public');

// Output file
readfile($filePath);
exit;
