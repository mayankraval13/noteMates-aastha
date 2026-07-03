<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_auth.php");
require_once("../config/contentFilter.php");

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) { $data = $_POST; }

$discussionId = intval($data['discussion_id'] ?? 0);
$content = trim($data['content'] ?? '');
$username = trim($data['username'] ?? ($_SESSION['user_name'] ?? ''));

if ($discussionId <= 0 || $content === '' || $username === '') {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "discussion_id, username, and content required"]);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM discussions WHERE id = ?");
$stmt->execute([$discussionId]);
if (!$stmt->fetch()) {
    http_response_code(404);
    echo json_encode(["success" => false, "error" => "Discussion not found"]);
    exit;
}

$filtered = filterBadWords($content);
$stmt = $pdo->prepare("INSERT INTO discussion_messages (discussion_id, user_id, username, content) VALUES (?, ?, ?, ?)");
$stmt->execute([$discussionId, $_SESSION['user_id'], $username, $filtered]);

echo json_encode([
    "success" => true,
    "message" => [
        "id" => $pdo->lastInsertId(),
        "username" => $username,
        "content" => $filtered,
        "created_at" => date('Y-m-d H:i:s')
    ],
    "filtered" => $filtered !== $content
]);
