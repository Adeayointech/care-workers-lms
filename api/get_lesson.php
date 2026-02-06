<?php
/**
 * API: Get Lesson Content
 */

require_once '../config/config.php';
require_once '../includes/auth.php';
require_once '../includes/functions.php';
require_once '../includes/db.php';

// Check authentication
requireAuth();

if (!isAjax()) {
    http_response_code(400);
    die('Invalid request');
}

$lessonId = $_GET['id'] ?? null;

if (!$lessonId) {
    jsonResponse(['success' => false, 'message' => 'Lesson ID required'], 400);
}

$db = db();
$userId = getCurrentUserId();

// Get lesson details
$lesson = $db->fetchOne(
    "SELECT l.*, u.title as unit_title, u.unit_number
     FROM lessons l
     JOIN units u ON l.unit_id = u.id
     WHERE l.id = ? AND l.is_published = 1",
    [$lessonId]
);

if (!$lesson) {
    jsonResponse(['success' => false, 'message' => 'Lesson not found'], 404);
}

// Check if user has access (enrolled in course)
$hasAccess = $db->fetchOne(
    "SELECT 1 FROM enrollments e
     JOIN units u ON e.course_id = u.course_id
     JOIN lessons l ON u.id = l.unit_id
     WHERE e.user_id = ? AND l.id = ? AND e.status = 'active'",
    [$userId, $lessonId]
);

if (!$hasAccess) {
    jsonResponse(['success' => false, 'message' => 'Access denied'], 403);
}

// Get progress for this lesson
$progress = $db->fetchOne(
    "SELECT status FROM progress WHERE user_id = ? AND lesson_id = ?",
    [$userId, $lessonId]
);

$lesson['progress_status'] = $progress['status'] ?? 'not_started';

jsonResponse([
    'success' => true,
    'lesson' => $lesson
]);
