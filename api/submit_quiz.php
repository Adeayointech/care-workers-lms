<?php
/**
 * API: Submit Quiz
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
$answers = $input['answers'] ?? [];

if (!$lessonId) {
    jsonResponse(['success' => false, 'message' => 'Lesson ID required'], 400);
}

$db = db();
$userId = getCurrentUserId();

// Get lesson and quiz content
$lesson = $db->fetchOne(
    "SELECT content FROM lessons WHERE id = ? AND content_type = 'quiz' AND is_published = 1",
    [$lessonId]
);

if (!$lesson) {
    jsonResponse(['success' => false, 'message' => 'Quiz not found'], 404);
}

try {
    $quizData = json_decode($lesson['content'], true);
    
    if (!$quizData || !isset($quizData['questions'])) {
        jsonResponse(['success' => false, 'message' => 'Invalid quiz data'], 500);
    }
    
    // Calculate score
    $totalQuestions = count($quizData['questions']);
    $correctAnswers = 0;
    
    foreach ($quizData['questions'] as $index => $question) {
        $userAnswer = isset($answers["question_$index"]) ? (int)$answers["question_$index"] : -1;
        $correctAnswer = $question['correct'] ?? -1;
        
        if ($userAnswer === $correctAnswer) {
            $correctAnswers++;
        }
    }
    
    $score = $correctAnswers;
    $maxScore = $totalQuestions;
    
    // Save submission
    $db->query(
        "INSERT INTO submissions (user_id, lesson_id, submission_type, content, score, max_score, status) 
         VALUES (?, ?, 'quiz', ?, ?, ?, 'approved')",
        [$userId, $lessonId, json_encode($answers), $score, $maxScore]
    );
    
    // Update progress to completed if passed (70% or higher)
    $percentage = ($score / $maxScore) * 100;
    if ($percentage >= 70) {
        $db->query(
            "INSERT INTO progress (user_id, lesson_id, status, started_at, completed_at) 
             VALUES (?, ?, 'completed', NOW(), NOW())
             ON DUPLICATE KEY UPDATE status = 'completed', completed_at = NOW()",
            [$userId, $lessonId]
        );
    }
    
    logAudit($userId, 'quiz_submit', 'lesson', $lessonId, "Score: $score/$maxScore");
    
    jsonResponse([
        'success' => true,
        'score' => $score,
        'total' => $maxScore,
        'percentage' => round($percentage, 2),
        'passed' => $percentage >= 70
    ]);
    
} catch (Exception $e) {
    error_log('Quiz submission error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Failed to submit quiz'], 500);
}
