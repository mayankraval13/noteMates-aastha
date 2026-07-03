<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_admin.php");

if (!isset($_POST['section_id']) || !isset($_FILES['pdf'])) {
    echo json_encode(["error" => "Missing section_id or file"]);
    exit;
}

$sectionId = intval($_POST['section_id']);
if ($sectionId <= 0) {
    echo json_encode(["error" => "Invalid section_id"]);
    exit;
}

$stmt = $pdo->prepare("SELECT id FROM sections WHERE id = ?");
$stmt->execute([$sectionId]);
if (!$stmt->fetch()) {
    echo json_encode(["error" => "Section not found"]);
    exit;
}

$file = $_FILES['pdf'];
if ($file['type'] !== "application/pdf") {
    echo json_encode(["error" => "Only PDF files allowed"]);
    exit;
}

$targetDir = "../uploads/";
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}
$newName = time() . "_" . basename($file["name"]);
$targetPath = $targetDir . $newName;

if (!move_uploaded_file($file["tmp_name"], $targetPath)) {
    echo json_encode(["error" => "File upload failed"]);
    exit;
}

$uploader = $_SESSION['user_name'] ?? 'Admin';
$stmt = $pdo->prepare("INSERT INTO notes (filename, uploader, user_id, section_id) VALUES (?, ?, ?, ?)");
$stmt->execute([$newName, $uploader, $_SESSION['user_id'], $sectionId]);

echo json_encode(["success" => true, "id" => $pdo->lastInsertId(), "filename" => $newName]);
