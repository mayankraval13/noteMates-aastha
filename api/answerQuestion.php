<?php
header('Content-Type: application/json');
require_once("../config/db.php");
require_once("_auth.php");
require_once("../config/aiHelper.php");

$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!$payload) { $payload = $_POST; }

$questionId = isset($payload['question_id']) ? intval($payload['question_id']) : 0;
$userName = isset($payload['user_name']) ? trim($payload['user_name']) : '';
$answerText = isset($payload['answer_text']) ? trim($payload['answer_text']) : '';

if ($questionId <= 0 || $userName === '' || $answerText === '') {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "Missing required fields"]);
    exit;
}

$stmtQ = $pdo->prepare("SELECT id, question_text, correct_answer, source_context FROM questions WHERE id = ?");
$stmtQ->execute([$questionId]);
$q = $stmtQ->fetch(PDO::FETCH_ASSOC);
if (!$q) {
    http_response_code(404);
    echo json_encode(["success" => false, "error" => "Question not found"]);
    exit;
}

$stmtC = $pdo->prepare("SELECT COUNT(*) FROM answers WHERE question_id = ? AND user_name = ?");
$stmtC->execute([$questionId, $userName]);
$attempts = (int)$stmtC->fetchColumn();

if ($attempts >= 2) {
    echo json_encode([
        "success" => true,
        "retry" => false,
        "correct_answer" => $q['correct_answer'],
        "feedback" => "Maximum attempts reached."
    ]);
    exit;
}

$attemptNo = $attempts + 1;
$correct = $q['correct_answer'];
$isCorrect = 0;
$feedback = '';

$aiGrade = gradeAnswerWithAI(
    $q['question_text'],
    $correct,
    $answerText,
    $q['source_context'] ?? ''
);
if ($aiGrade !== null) {
    $isCorrect = $aiGrade['correct'] ? 1 : 0;
    $feedback = $aiGrade['feedback'];
} else {
    $isCorrect = gradeAnswerLocally($answerText, $correct) ? 1 : 0;
}

$stmtIns = $pdo->prepare("INSERT INTO answers (question_id, user_name, attempt_no, answer_text, is_correct) VALUES (?, ?, ?, ?, ?)");
$stmtIns->execute([$questionId, $userName, $attemptNo, $answerText, $isCorrect]);

if ($isCorrect) {
    echo json_encode([
        "success" => true,
        "retry" => false,
        "is_correct" => true,
        "feedback" => $feedback ?: "Correct!"
    ]);
} elseif ($attemptNo < 2) {
    echo json_encode([
        "success" => true,
        "retry" => true,
        "is_correct" => false,
        "feedback" => $feedback ?: "Not quite — try again with more detail."
    ]);
} else {
    echo json_encode([
        "success" => true,
        "retry" => false,
        "is_correct" => false,
        "correct_answer" => $correct,
        "feedback" => $feedback ?: "Here is the correct answer."
    ]);
}
