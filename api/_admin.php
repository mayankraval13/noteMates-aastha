<?php
require_once("_auth.php");
require_once("../config/db.php");

$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$role = $stmt->fetchColumn();

if ($role !== 'admin') {
    header('Content-Type: application/json');
    http_response_code(403);
    echo json_encode(["error" => "Admin access required"]);
    exit;
}
