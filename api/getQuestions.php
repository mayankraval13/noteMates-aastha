<?php
header('Content-Type: application/json');
require_once("../config/db.php");
require_once("_auth.php");

$noteId = isset($_GET['note_id']) ? intval($_GET['note_id']) : 0;
if ($noteId <= 0) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "Missing or invalid note_id"]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, note_id, question_text, created_at FROM questions WHERE note_id = ? ORDER BY created_at DESC");
$stmt->execute([$noteId]);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(["success" => true, "questions" => $rows]);
