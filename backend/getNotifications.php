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

$user = requireAuth($pdo, ["borrower", "attendant", "admin"]);

try {
    $stmt = $pdo->prepare("
        SELECT
            notification_id,
            loan_id,
            notification_type,
            scheduled_at,
            sent_at,
            is_read
        FROM notifications
        WHERE user_id = ?
        ORDER BY scheduled_at DESC
    ");

    $stmt->execute([$user["user_id"]]);

    echo json_encode([
        "success" => true,
        "notifications" => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not retrieve notifications"]);
}
