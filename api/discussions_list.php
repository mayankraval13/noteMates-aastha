<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_auth.php");

$semester = isset($_GET['semester']) ? intval($_GET['semester']) : 0;

if ($semester >= 1 && $semester <= 8) {
    $stmt = $pdo->prepare("SELECT d.id, d.title, d.semester_number, d.created_at, u.name AS created_by_name
        FROM discussions d
        LEFT JOIN users u ON u.id = d.created_by
        WHERE d.semester_number = ? OR d.semester_number IS NULL
        ORDER BY d.created_at DESC");
    $stmt->execute([$semester]);
} else {
    $stmt = $pdo->query("SELECT d.id, d.title, d.semester_number, d.created_at, u.name AS created_by_name
        FROM discussions d
        LEFT JOIN users u ON u.id = d.created_by
        ORDER BY d.created_at DESC");
}

echo json_encode(["success" => true, "discussions" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
