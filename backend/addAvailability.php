
<?php

require_once "cors.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once "db.php";
require_once "auth.php";

$staff = requireAuth($pdo, ["attendant", "admin"]);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "POST method required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid request data"]);
    exit;
}

$equipment_id = filter_var(
    $data["equipment_id"] ?? null,
    FILTER_VALIDATE_INT
);

$start_time = $data["start_time"] ?? "";
$end_time = $data["end_time"] ?? "";

if (!$equipment_id || !$start_time || !$end_time) {
    http_response_code(400);
    echo json_encode(["error" => "Missing required information"]);
    exit;
}

$start = strtotime($start_time);
$end = strtotime($end_time);

if ($start === false || $end === false || $end <= $start) {
    http_response_code(400);
    echo json_encode(["error" => "End time must be after start time"]);
    exit;
}

try {
    $pdo->beginTransaction();

    $check = $pdo->prepare("
        SELECT equipment_id
        FROM equipment
        WHERE equipment_id = ?
        FOR UPDATE
    ");

    $check->execute([$equipment_id]);

    if (!$check->fetch()) {
        throw new Exception("Equipment not found");
    }

    $overlap = $pdo->prepare("
        SELECT window_id
        FROM availability_windows
        WHERE equipment_id = ?
          AND is_active = 1
          AND start_time < ?
          AND end_time > ?
        LIMIT 1
    ");

    $overlap->execute([
        $equipment_id,
        $end_time,
        $start_time
    ]);

    if ($overlap->fetch()) {
        throw new Exception(
            "Availability window overlaps an existing window"
        );
    }

    $insert = $pdo->prepare("
        INSERT INTO availability_windows
        (equipment_id, start_time, end_time, is_active)
        VALUES (?, ?, ?, 1)
    ");

    $insert->execute([
        $equipment_id,
        $start_time,
        $end_time
    ]);

    $window_id = $pdo->lastInsertId();

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Availability added successfully",
        "window_id" => $window_id
    ]);

} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);

    echo json_encode([
        "success" => false,
        "error" => $e->getMessage()
    ]);
}
