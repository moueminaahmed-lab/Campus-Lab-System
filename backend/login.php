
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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "POST method required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$email = trim($data["email"] ?? "");
$password = $data["password"] ?? "";

if (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === "") {
    http_response_code(400);
    echo json_encode(["error" => "Invalid email or password"]);
    exit;
}
if (!verifyCaptcha(trim($data["captcha_token"] ?? ""))) {
    http_response_code(400);
    echo json_encode(["error" => "Captcha check failed"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT user_id, full_name, email, password, role,
               email_verified, account_status
        FROM users
        WHERE email = ?
        LIMIT 1
    ");

    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user["password"])) {
        http_response_code(401);
        echo json_encode(["error" => "Incorrect email or password"]);
        exit;
    }

    if ($user["account_status"] !== "active") {
        http_response_code(403);
        echo json_encode(["error" => "Account is inactive"]);
        exit;
    }

    if ((int)$user["email_verified"] !== 1) {
        http_response_code(403);
        echo json_encode(["error" => "Please verify your email first"]);
        exit;
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash("sha256", $token);
    $expiresAt = date("Y-m-d H:i:s", time() + 86400);

    $update = $pdo->prepare("
        UPDATE users
        SET session_token_hash = ?,
            session_expires_at = ?
        WHERE user_id = ?
    ");

    $update->execute([
        $tokenHash,
        $expiresAt,
        $user["user_id"]
    ]);

    unset($user["password"]);

    echo json_encode([
        "success" => true,
        "message" => "Login successful",
        "token" => $token,
        "user" => $user,
        "session_expires_at" => $expiresAt
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Login failed"]);
}
