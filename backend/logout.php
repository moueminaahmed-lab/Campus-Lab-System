
<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once "db.php";
require_once "auth.php";

$user = requireAuth($pdo);

$stmt = $pdo->prepare("
    UPDATE users
    SET session_token_hash = NULL,
        session_expires_at = NULL
    WHERE user_id = ?
");

$stmt->execute([$user["user_id"]]);

echo json_encode([
    "success" => true,
    "message" => "Logged out successfully"
]);
