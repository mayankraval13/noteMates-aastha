<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_auth.php");

$subjectId = isset($_GET['subject_id']) ? intval($_GET['subject_id']) : 0;

if ($subjectId > 0) {
    $stmt = $pdo->prepare("SELECT id, subject_id, name, sort_order, created_at FROM sections WHERE subject_id = ? ORDER BY sort_order ASC, name ASC");
    $stmt->execute([$subjectId]);
    echo json_encode(["success" => true, "sections" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
    exit;
}

$stmt = $pdo->query("SELECT s.id, s.subject_id, s.name, s.sort_order, s.created_at,
    sub.name AS subject_name, sub.semester_number
    FROM sections s
    JOIN subjects sub ON sub.id = s.subject_id
    ORDER BY sub.semester_number, sub.name, s.sort_order, s.name");
echo json_encode(["success" => true, "sections" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
