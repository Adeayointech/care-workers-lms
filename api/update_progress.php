<?php
/**
 * API: Update Lesson Progress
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

$input = json_decode(file_get_contents('php://input'), true);
$lessonId = $input['lesson_id'] ?? null;
$status = $input['status'] ?? 'in_progress';

if (!$lessonId) {
    jsonResponse(['success' => false, 'message' => 'Lesson ID required'], 400);
}

// Validate status
$validStatuses = ['not_started', 'in_progress', 'completed'];
if (!in_array($status, $validStatuses)) {
    jsonResponse(['success' => false, 'message' => 'Invalid status'], 400);
}

$db = db();
$userId = getCurrentUserId();

// Check if progress record exists
$exists = $db->fetchOne(
    "SELECT id FROM progress WHERE user_id = ? AND lesson_id = ?",
    [$userId, $lessonId]
);

try {
    if ($exists) {
        // Update existing progress
        $sql = "UPDATE progress SET status = ?, last_accessed = NOW()";
        $params = [$status];
        
        if ($status === 'in_progress' && !$exists['started_at']) {
            $sql .= ", started_at = NOW()";
        }
        
        if ($status === 'completed') {
            $sql .= ", completed_at = NOW()";
        }
        
        $sql .= " WHERE user_id = ? AND lesson_id = ?";
        $params[] = $userId;
        $params[] = $lessonId;
        
        $db->query($sql, $params);
    } else {
        // Insert new progress record
        $db->query(
            "INSERT INTO progress (user_id, lesson_id, status, started_at, completed_at, last_accessed) 
             VALUES (?, ?, ?, ?, ?, NOW())",
            [
                $userId,
                $lessonId,
                $status,
                ($status !== 'not_started' ? date('Y-m-d H:i:s') : null),
                ($status === 'completed' ? date('Y-m-d H:i:s') : null)
            ]
        );
    }
    
    logAudit($userId, 'progress_update', 'lesson', $lessonId, "Status: $status");
    
    jsonResponse(['success' => true, 'status' => $status]);
    
} catch (Exception $e) {
    error_log('Progress update error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Failed to update progress'], 500);
}
