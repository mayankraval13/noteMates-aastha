<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_auth.php");

$discussionId = isset($_GET['discussion_id']) ? intval($_GET['discussion_id']) : 0;
if ($discussionId <= 0) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "discussion_id required"]);
    exit;
}

$stmt = $pdo->prepare("SELECT m.id, m.discussion_id, m.username, m.content, m.created_at, u.name AS user_display
    FROM discussion_messages m
    LEFT JOIN users u ON u.id = m.user_id
    WHERE m.discussion_id = ?
    ORDER BY m.created_at ASC
    LIMIT 200");
$stmt->execute([$discussionId]);
echo json_encode(["success" => true, "messages" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
