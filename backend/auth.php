<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") {
    http_response_code(204);
    exit;
}
?>

<?php

function requireAuth(PDO $pdo, array $allowedRoles = []): array
{
    $authorization = $_SERVER['HTTP_AUTHORIZATION']
    ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
    ?? '';

if ($authorization === '' && function_exists('getallheaders')) {
    foreach (getallheaders() as $name => $value) {
        if (strtolower($name) === 'authorization') {
            $authorization = $value;
            break;
        }
    }
}

    if (!preg_match('/Bearer\s+(.+)/i', $authorization, $matches)) {
        http_response_code(401);
        echo json_encode(["error" => "Authentication required"]);
        exit;
    }

    $token = trim($matches[1]);
    $tokenHash = hash('sha256', $token);

    $stmt = $pdo->prepare("
        SELECT user_id, full_name, email, role,
               email_verified, account_status, session_expires_at
        FROM users
        WHERE session_token_hash = ?
        LIMIT 1
    ");

    $stmt->execute([$tokenHash]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if (
        !$user ||
        $user["account_status"] !== "active" ||
        (int)$user["email_verified"] !== 1 ||
        empty($user["session_expires_at"]) ||
        strtotime($user["session_expires_at"]) <= time()
    ) {
        http_response_code(401);
        echo json_encode(["error" => "Invalid or expired session"]);
        exit;
    }

    if (
        !empty($allowedRoles) &&
        !in_array($user["role"], $allowedRoles, true)
    ) {
        http_response_code(403);
        echo json_encode(["error" => "Access denied"]);
        exit;
    }

    return $user;
}
