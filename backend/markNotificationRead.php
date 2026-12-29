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

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "POST method required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$notification_id = filter_var(
    $data["notification_id"] ?? null,
    FILTER_VALIDATE_INT
);

if (!$notification_id) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid notification ID"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE notifications
        SET is_read = 1
        WHERE notification_id = ?
          AND user_id = ?
    ");

    $stmt->execute([
        $notification_id,
        $user["user_id"]
    ]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(["error" => "Notification not found"]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "message" => "Notification marked as read"
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not update notification"]);
}
