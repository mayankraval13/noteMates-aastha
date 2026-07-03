<?php
header("Content-Type: application/json");
require_once("../config/db.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user_id'])) {
    echo json_encode(["authenticated" => false]);
    exit;
}

$stmt = $pdo->prepare("SELECT role, status FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$_SESSION['user_id']]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row || $row['status'] === 'banned') {
    session_unset();
    session_destroy();
    echo json_encode(["authenticated" => false, "banned" => true]);
    exit;
}

$role = $row['role'] ?? 'student';
$_SESSION['user_role'] = $role;

echo json_encode([
    "authenticated" => true,
    "user" => [
        "id" => $_SESSION['user_id'],
        "name" => $_SESSION['user_name'],
        "email" => $_SESSION['user_email'],
        "role" => $role
    ]
]);
