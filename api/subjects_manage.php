<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_admin.php");

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) { $data = $_POST; }

$action = $data['action'] ?? '';

if ($action === 'create') {
    $semester = intval($data['semester_number'] ?? 0);
    $name = trim($data['name'] ?? '');
    if ($semester < 1 || $semester > 8 || $name === '') {
        http_response_code(400);
        echo json_encode(["success" => false, "error" => "Valid semester (1-8) and name required"]);
        exit;
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO subjects (semester_number, name) VALUES (?, ?)");
        $stmt->execute([$semester, $name]);
        echo json_encode(["success" => true, "id" => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        echo json_encode(["success" => false, "error" => "Subject already exists or could not be created"]);
    }
    exit;
}

if ($action === 'delete') {
    $id = intval($data['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "error" => "Invalid subject id"]);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM subjects WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(["success" => true]);
    exit;
}

http_response_code(400);
echo json_encode(["success" => false, "error" => "Unknown action"]);
