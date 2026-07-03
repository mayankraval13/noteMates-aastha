<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_admin.php");

$stmt = $pdo->query("SELECT id, name, email, role, status, created_at FROM users ORDER BY created_at DESC");
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo json_encode(["success" => true, "users" => $users]);
