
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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "POST method required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data["email"] ?? "");
$code = trim($data["code"] ?? "");

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $code === "") {
    http_response_code(400);
    echo json_encode(["error" => "Email and code are required"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT user_id, email_verified, verification_code_hash,
               verification_expires_at, verification_attempts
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

    if ((int)$user["verification_attempts"] >= 5) {
        http_response_code(429);
        echo json_encode([
            "error" => "Too many attempts. Request a new code."
        ]);
        exit;
    }

    if (
        !$user["verification_expires_at"] ||
        strtotime($user["verification_expires_at"]) <= time()
    ) {
        http_response_code(400);
        echo json_encode(["error" => "Code expired. Request a new one."]);
        exit;
    }

    if (
        !hash_equals(
            $user["verification_code_hash"],
            hash("sha256", $code)
        )
    ) {
        $pdo->prepare("
            UPDATE users
            SET verification_attempts = verification_attempts + 1
            WHERE user_id = ?
        ")->execute([$user["user_id"]]);

        http_response_code(400);
        echo json_encode(["error" => "Incorrect code"]);
        exit;
    }

    $pdo->prepare("
        UPDATE users
        SET email_verified = 1,
            verification_code_hash = NULL,
            verification_expires_at = NULL,
            verification_attempts = 0
        WHERE user_id = ?
    ")->execute([$user["user_id"]]);

    echo json_encode([
        "success" => true,
        "message" => "Email verified. You can log in now."
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Verification failed"]);
}
