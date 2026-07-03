<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_admin.php");

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) { $data = $_POST; }

$action = $data['action'] ?? '';

if ($action === 'create') {
    $subjectId = intval($data['subject_id'] ?? 0);
    $name = trim($data['name'] ?? '');
    $sortOrder = intval($data['sort_order'] ?? 0);
    if ($subjectId <= 0 || $name === '') {
        http_response_code(400);
        echo json_encode(["success" => false, "error" => "subject_id and name required"]);
        exit;
    }
    try {
        $stmt = $pdo->prepare("INSERT INTO sections (subject_id, name, sort_order) VALUES (?, ?, ?)");
        $stmt->execute([$subjectId, $name, $sortOrder]);
        echo json_encode(["success" => true, "id" => $pdo->lastInsertId()]);
    } catch (PDOException $e) {
        echo json_encode(["success" => false, "error" => "Section already exists or could not be created"]);
    }
    exit;
}

if ($action === 'delete') {
    $id = intval($data['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "error" => "Invalid section id"]);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM sections WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(["success" => true]);
    exit;
}

http_response_code(400);
echo json_encode(["success" => false, "error" => "Unknown action"]);
