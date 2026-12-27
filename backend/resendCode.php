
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
require_once "mailer.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "POST method required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);
$email = trim($data["email"] ?? "");

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(["error" => "Valid email required"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT user_id, full_name, email, email_verified
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user) {
        http_response_code(404);
        echo json_encode(["error" => "No account with that email"]);
        exit;
    }

    if ((int)$user["email_verified"] === 1) {
        echo json_encode([
            "success" => true,
            "message" => "Email already verified"
        ]);
        exit;
    }

    $code = str_pad(
        (string)random_int(0, 999999),
        6,
        "0",
        STR_PAD_LEFT
    );

    $pdo->prepare("
        UPDATE users
        SET verification_code_hash = ?,
            verification_expires_at = ?,
            verification_attempts = 0
        WHERE user_id = ?
    ")->execute([
        hash("sha256", $code),
        date("Y-m-d H:i:s", time() + 900),
        $user["user_id"]
    ]);

    sendVerificationEmail(
        $user["email"],
        $user["full_name"],
        $code
    );

    $response = [
        "success" => true,
        "message" => "A new code was sent"
    ];

    if ((getenv('MAIL_DRIVER') ?: 'dev') === 'dev') {
        $response["dev_code"] = $code;
    }

    echo json_encode($response);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not resend the code"]);
}
