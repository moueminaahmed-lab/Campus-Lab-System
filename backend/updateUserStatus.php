
<?php
require_once "cors.php";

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
$status = $data["account_status"] ?? null;
$role = $data["role"] ?? null;

if (!$user_id) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid user ID"]);
    exit;
}

// Prevent the admin from modifying their own account.
if ((int)$admin["user_id"] === (int)$user_id) {
    http_response_code(403);
    echo json_encode(["error" => "You cannot modify your own account"]);
    exit;
}

if ($status !== null && !in_array($status, ["active", "inactive"], true)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid account status"]);
    exit;
}

if ($role !== null && !in_array($role, ["borrower", "attendant"], true)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid role"]);
    exit;
}

if ($status === null && $role === null) {
    http_response_code(400);
    echo json_encode(["error" => "No update provided"]);
    exit;
}

try {
    $check = $pdo->prepare("
        SELECT user_id
        FROM users
        WHERE user_id = ? AND role != 'admin'
    ");
    $check->execute([$user_id]);

    if (!$check->fetch()) {
        http_response_code(404);
        echo json_encode(["error" => "User not found"]);
        exit;
    }

    $stmt = $pdo->prepare("
        UPDATE users
        SET account_status = COALESCE(?, account_status),
            role = COALESCE(?, role)
        WHERE user_id = ? AND role != 'admin'
    ");

    $stmt->execute([$status, $role, $user_id]);

    echo json_encode([
        "success" => true,
        "message" => "User updated successfully",
        "user_id" => $user_id
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not update user"]);
}
