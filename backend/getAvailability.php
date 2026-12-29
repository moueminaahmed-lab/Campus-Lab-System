
<?php

require_once "cors.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once "db.php";
require_once "auth.php";

$user = requireAuth($pdo, ["borrower", "attendant", "admin"]);

$equipment_id = filter_input(INPUT_GET, "equipment_id", FILTER_VALIDATE_INT);

if (!$equipment_id) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "error" => "Valid equipment_id is required"
    ]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT window_id, equipment_id, start_time, end_time
        FROM availability_windows
        WHERE equipment_id = ?
          AND is_active = 1
          AND end_time > NOW()
        ORDER BY start_time ASC
    ");

    $stmt->execute([$equipment_id]);
    $windows = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "availability" => $windows
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "success" => false,
        "error" => "Could not retrieve availability"
    ]);
}
