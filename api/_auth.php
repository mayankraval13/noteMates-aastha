<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    header('Content-Type: application/json');
    http_response_code(401);
    echo json_encode(["error" => "Unauthorized"]);
    exit;
}

require_once(__DIR__ . "/../config/db.php");

$stmt = $pdo->prepare("SELECT status FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$status = $stmt->fetchColumn();

if ($status === 'banned') {
    session_unset();
    session_destroy();
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(["error" => "Your account has been banned. Contact an administrator."]);
    exit;
}
