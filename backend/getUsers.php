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
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once "db.php";
require_once "auth.php";

$admin = requireAuth($pdo, ["admin"]);

try {
    $stmt = $pdo->query("
        SELECT user_id, full_name, email, role,
               email_verified, account_status, created_at
        FROM users
        ORDER BY created_at DESC
    ");

    echo json_encode([
        "success" => true,
        "users" => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not retrieve users"]);
}
