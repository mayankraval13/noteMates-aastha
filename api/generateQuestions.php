<?php
header('Content-Type: application/json');
require_once("../config/db.php");
require_once("_auth.php");

// Attempt to load Composer autoloader for PDF parser
$vendorAutoload = __DIR__ . '/../vendor/autoload.php';
if (file_exists($vendorAutoload)) {
    require_once $vendorAutoload;
}

require_once("../config/aiHelper.php");

function pdfToTextFallback($filePath) {
    // Try Poppler's pdftotext if available
    $commands = [
        'pdftotext',
        // Common Chocolatey locations
        '"C:\\ProgramData\\chocolatey\\lib\\poppler\\tools\\pdftotext.exe"',
        '"C:\\ProgramData\\chocolatey\\lib\\poppler\\tools\\bin\\pdftotext.exe"',
        '"C:\\ProgramData\\chocolatey\\bin\\pdftotext.exe"',
        '"C:\\Program Files\\poppler-24.08.0\\Library\\bin\\pdftotext.exe"',
        '"C:\\Program Files\\poppler-24.02.0\\Library\\bin\\pdftotext.exe"',
        '"C:\\Program Files\\poppler\\bin\\pdftotext.exe"',
        // Git for Windows mingw64
        '"C:\\Program Files\\Git\\mingw64\\bin\\pdftotext.exe"'
    ];
    foreach ($commands as $cmd) {
        $fullCmd = $cmd . ' -enc UTF-8 -layout -nopgbrk ' . escapeshellarg($filePath) . ' -';
        $out = @shell_exec($fullCmd . ' 2> NUL');
        if (!empty($out)) {
            return $out;
        }
    }
    return null;
}

// Read JSON body
$raw = file_get_contents('php://input');
$payload = json_decode($raw, true);
if (!$payload) {
    $payload = $_POST; // fallback to form data
}

$noteId = isset($payload['note_id']) ? intval($payload['note_id']) : 0;
if ($noteId <= 0) {
    http_response_code(400);
    echo json_encode(["success" => false, "error" => "Missing or invalid note_id"]);
    exit;
}

// Fetch note filename
$stmt = $pdo->prepare("SELECT id, filename FROM notes WHERE id = ?");
$stmt->execute([$noteId]);
$note = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$note) {
    http_response_code(404);
    echo json_encode(["success" => false, "error" => "Note not found"]);
    exit;
}

$filePath = realpath(__DIR__ . '/../uploads/' . $note['filename']);
if (!$filePath || !file_exists($filePath)) {
    http_response_code(404);
    echo json_encode(["success" => false, "error" => "File not found on server"]);
    exit;
}

// Extract text from PDF using Smalot\PdfParser
$extractedText = '';
try {
    if (class_exists('Smalot\\PdfParser\\Parser')) {
        $parser = new Smalot\PdfParser\Parser();
        $pdf = $parser->parseFile($filePath);
        $extractedText = $pdf->getText();
    } else {
        echo json_encode(["success" => false, "error" => "PDF parser not installed. Please install smalot/pdfparser via Composer."]);
        exit;
    }
} catch (Exception $e) {
    // Fallback to pdftotext (Poppler)
    $fallback = pdfToTextFallback($filePath);
    if (!empty($fallback)) {
        $extractedText = $fallback;
    } else {
        echo json_encode(["success" => false, "error" => "Error parsing PDF: " . $e->getMessage() . ". Install Poppler (pdftotext) and add it to PATH, then try again."]);
        exit;
    }
}

// Generate questions via AI helper
$questions = generateQuestionsFromText($extractedText);
if (isset($questions['error'])) {
    echo json_encode(["success" => false, "error" => $questions['error']]);
    exit;
}

if (!is_array($questions) || count($questions) === 0) {
    echo json_encode(["success" => false, "error" => "No questions generated."]);
    exit;
}

// Store questions in DB
$insert = $pdo->prepare("INSERT INTO questions (note_id, question_text, correct_answer, source_context) VALUES (?, ?, ?, ?)");
$saved = [];
foreach ($questions as $qa) {
    $q = trim($qa['question'] ?? '');
    $a = trim($qa['answer'] ?? '');
    $ctx = $qa['source_context'] ?? substr($extractedText, 0, 14000);
    if ($q !== '' && $a !== '') {
        $insert->execute([$noteId, $q, $a, $ctx]);
        $saved[] = [
            'id' => $pdo->lastInsertId(),
            'note_id' => $noteId,
            'question_text' => $q,
        ];
    }
}

echo json_encode(["success" => true, "questions" => $saved]);
?>




