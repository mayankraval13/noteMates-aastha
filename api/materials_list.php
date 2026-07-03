<?php
header("Content-Type: application/json");
require_once("../config/db.php");
require_once("_auth.php");

$sectionId = isset($_GET['section_id']) ? intval($_GET['section_id']) : 0;
if ($sectionId <= 0) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "section_id required"]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, filename, uploader, votes, downloads, section_id, created_at FROM notes WHERE section_id = ? ORDER BY created_at DESC");
$stmt->execute([$sectionId]);
$notes = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($notes as &$n) {
    $n['filepath'] = "../uploads/" . $n['filename'];
}
unset($n);

echo json_encode(["success" => true, "materials" => $notes]);
