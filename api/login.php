<?php
header("Content-Type: application/json");
require_once("../config/db.php");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['email']) || !isset($data['password'])) {
    echo json_encode(["error" => "Email and password are required"]);
    exit;
}

$email = trim(strtolower($data['email']));
$password = $data['password'];

// only allow emails from iite.indusuni.ac.in and for staff indusuni.ac.in
$allowedDomains = ['iite.indusuni.ac.in', 'indusuni.ac.in'];

$atPos = strrpos($email, '@');
if ($atPos === false) {
    http_response_code(403);
    echo json_encode(["error" => "Invalid email format."]);
    exit;
}

$domain = substr($email, $atPos + 1);

if (!in_array($domain, $allowedDomains, true)) {
    http_response_code(403);
    echo json_encode(["error" => "Access restricted. Use your iite.indusuni.ac.in email."]);
    exit;
}

$stmt = $pdo->prepare("SELECT id, name, email, password_hash, role, status FROM users WHERE email = ? LIMIT 1");
$stmt->execute([$email]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    // Auto-register new user, then ask them to login again
    $localPart = explode('@', $email)[0];

    $dotPos = strpos($localPart, '.');
    if ($dotPos !== false) {
        $localPart = substr($localPart, 0, $dotPos);
    }
    $readableName = ucfirst(strtolower($localPart));
    if (!$readableName) { $readableName = 'Student'; }

    $hash = password_hash($password, PASSWORD_DEFAULT);
    $ins = $pdo->prepare("INSERT INTO users (name, email, password_hash) VALUES (?, ?, ?)");
    try {
        $ins->execute([$readableName, $email, $hash]);
    } catch (Exception $e) {
        echo json_encode(["error" => "Could not register. Try again."]);
        exit;
    }
    echo json_encode(["error" => "Information stored. Please login again."]);
    exit;
}

if (!password_verify($password, $user['password_hash'])) {
    echo json_encode(["error" => "Invalid credentials"]);
    exit;
}

if (($user['status'] ?? 'active') === 'banned') {
    http_response_code(403);
    echo json_encode(["error" => "Your account has been banned. Contact an administrator."]);
    exit;
}

$_SESSION['user_id'] = $user['id'];
$_SESSION['user_name'] = $user['name'];
$_SESSION['user_email'] = $user['email'];
$_SESSION['user_role'] = $user['role'] ?? 'student';

echo json_encode([
    "success" => true,
    "user" => [
        "id" => $user['id'],
        "name" => $user['name'],
        "email" => $user['email'],
        "role" => $user['role'] ?? 'student'
    ]
]);
?>


