<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/db.php';
require_once __DIR__ . '/functions.php';
require_once __DIR__ . '/auth.php';

// Check authentication
requireAuth();

header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$action = $input['action'] ?? '';

try {
    $db = db();
    $userId = $_SESSION['user_id'];
    
    if ($action === 'mark_complete') {
        $lessonId = (int)($input['lesson_id'] ?? 0);
        
        if ($lessonId <= 0) {
            echo json_encode(['success' => false, 'message' => 'Invalid lesson ID']);
            exit;
        }
        
        // Check if progress record exists
        $existing = $db->fetchOne(
            "SELECT id, status FROM progress WHERE user_id = ? AND lesson_id = ?",
            [$userId, $lessonId]
        );
        
        if ($existing) {
            // Update existing progress
            $db->query(
                "UPDATE progress SET status = 'completed', completed_at = NOW() WHERE id = ?",
                [$existing['id']]
            );
        } else {
            // Create new progress record
            $db->query(
                "INSERT INTO progress (user_id, lesson_id, status, completed_at) VALUES (?, ?, 'completed', NOW())",
                [$userId, $lessonId]
            );
        }
        
        echo json_encode(['success' => true, 'message' => 'Lesson marked as complete']);
        
    } else {
        echo json_encode(['success' => false, 'message' => 'Unknown action']);
    }
    
} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}
