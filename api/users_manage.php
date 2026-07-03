<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_admin.php");

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) { $data = $_POST; }

$action = $data['action'] ?? '';
$userId = intval($data['user_id'] ?? 0);

if ($userId <= 0) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "user_id required"]);
    exit;
}

if ($userId === (int)$_SESSION['user_id']) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "You cannot modify your own account"]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, role, status FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$target = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$target) {
    http_response_code(404);
    echo json_encode(["success" => false, "error" => "User not found"]);
    exit;
}

if ($target['role'] === 'admin') {
    http_response_code(403);
    echo json_encode(["success" => false, "error" => "Admin accounts cannot be banned or deleted"]);
    exit;
}

if ($action === 'ban') {
    $upd = $pdo->prepare("UPDATE users SET status = 'banned' WHERE id = ?");
    $upd->execute([$userId]);
    echo json_encode(["success" => true, "status" => "banned"]);
    exit;
}

if ($action === 'unban') {
    $upd = $pdo->prepare("UPDATE users SET status = 'active' WHERE id = ?");
    $upd->execute([$userId]);
    echo json_encode(["success" => true, "status" => "active"]);
    exit;
}

if ($action === 'delete') {
    $del = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $del->execute([$userId]);
    echo json_encode(["success" => true, "deleted" => true]);
    exit;
}

http_response_code(400);
echo json_encode(["success" => false, "error" => "Unknown action. Use ban, unban, or delete."]);
