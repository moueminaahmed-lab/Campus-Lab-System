<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once "db.php";
require_once "captcha.php";
require_once "mailer.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "POST method required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid JSON"]);
    exit;
}

$full_name = trim($data["full_name"] ?? "");
$email = trim($data["email"] ?? "");
$password = $data["password"] ?? "";
$role = $data["role"] ?? "";

if ($full_name === "" || !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($password) < 8) {
    http_response_code(400);
    echo json_encode(["error" => "Please enter valid information. Password must be at least 8 characters."]);
    exit;
}

if ($role !== "borrower") {
    http_response_code(400);
    echo json_encode(["error" => "Only borrowers can register"]);
    exit;
}

if (!verifyCaptcha(trim($data["captcha_token"] ?? ""))) {
    http_response_code(400);
    echo json_encode(["error" => "Captcha check failed"]);
    exit;
}

try {
    $check = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
    $check->execute([$email]);

    if ($check->fetch()) {
        http_response_code(409);
        echo json_encode(["error" => "Email already registered"]);
        exit;
    }

    
$hashedPassword = password_hash($password, PASSWORD_DEFAULT);

$code = str_pad(
    (string)random_int(0, 999999),
    6,
    "0",
    STR_PAD_LEFT
);

$stmt = $pdo->prepare("
    INSERT INTO users
    (full_name, email, password, role, email_verified,
     verification_code_hash, verification_expires_at, verification_attempts)
    VALUES (?, ?, ?, ?, 0, ?, ?, 0)
");

$stmt->execute([
    $full_name,
    $email,
    $hashedPassword,
    $role,
    hash("sha256", $code),
    date("Y-m-d H:i:s", time() + 900)
]);

sendVerificationEmail($email, $full_name, $code);

$response = [
    "success" => true,
    "message" => "Account created. Enter the verification code.",
    "user_id" => $pdo->lastInsertId()
];

if ((getenv('MAIL_DRIVER') ?: 'dev') === 'dev') {
    $response["dev_code"] = $code;
}

echo json_encode($response);


} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Registration failed"]);
}