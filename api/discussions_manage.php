<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_admin.php");

$data = json_decode(file_get_contents("php://input"), true);
if (!$data) { $data = $_POST; }

$action = $data['action'] ?? '';

if ($action === 'create') {
    $title = trim($data['title'] ?? '');
    $semester = isset($data['semester_number']) && $data['semester_number'] !== ''
        ? intval($data['semester_number']) : null;
    if ($title === '') {
        http_response_code(400);
        echo json_encode(["success" => false, "error" => "Title required"]);
        exit;
    }
    $stmt = $pdo->prepare("INSERT INTO discussions (title, semester_number, created_by) VALUES (?, ?, ?)");
    $stmt->execute([$title, $semester, $_SESSION['user_id']]);
    echo json_encode(["success" => true, "id" => $pdo->lastInsertId()]);
    exit;
}

if ($action === 'delete') {
    $id = intval($data['id'] ?? 0);
    if ($id <= 0) {
        http_response_code(400);
        echo json_encode(["success" => false, "error" => "Invalid id"]);
        exit;
    }
    $stmt = $pdo->prepare("DELETE FROM discussions WHERE id = ?");
    $stmt->execute([$id]);
    echo json_encode(["success" => true]);
    exit;
}

http_response_code(400);
echo json_encode(["success" => false, "error" => "Unknown action"]);
