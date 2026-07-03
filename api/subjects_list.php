<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_auth.php");

$semester = isset($_GET['semester']) ? intval($_GET['semester']) : 0;

if ($semester >= 1 && $semester <= 8) {
    $stmt = $pdo->prepare("SELECT id, semester_number, name, created_at FROM subjects WHERE semester_number = ? ORDER BY name ASC");
    $stmt->execute([$semester]);
} else {
    $stmt = $pdo->query("SELECT id, semester_number, name, created_at FROM subjects ORDER BY semester_number ASC, name ASC");
}

echo json_encode(["success" => true, "subjects" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
