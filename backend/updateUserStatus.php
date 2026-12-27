
<?php
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once "db.php";
require_once "auth.php";

$admin = requireAuth($pdo, ["admin"]);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "POST method required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$user_id = filter_var($data["user_id"] ?? null, FILTER_VALIDATE_INT);
$status = $data["account_status"] ?? "";

if (!$user_id || !in_array($status, ["active", "inactive"], true)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid user ID or status"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        UPDATE users
        SET account_status = ?
        WHERE user_id = ?
          AND role != 'admin'
    ");

    $stmt->execute([$status, $user_id]);

    if ($stmt->rowCount() === 0) {
        http_response_code(404);
        echo json_encode(["error" => "User not found or no change made"]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "message" => "User status updated",
        "user_id" => $user_id,
        "account_status" => $status
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not update user status"]);
}
