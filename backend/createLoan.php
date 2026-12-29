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

$borrower = requireAuth($pdo, ["borrower"]);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "POST method required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

$borrower_id = (int)$borrower["user_id"];
$equipment_id = filter_var($data["equipment_id"] ?? null, FILTER_VALIDATE_INT);
$quantity = filter_var($data["quantity"] ?? 1, FILTER_VALIDATE_INT);
$pickup_time = $data["pickup_time"] ?? "";
$return_time = $data["return_time"] ?? "";

if (
    !$equipment_id || !$quantity || $quantity < 1 ||
    !$pickup_time || !$return_time
) {
    http_response_code(400);
    echo json_encode(["error" => "Missing or invalid information"]);
    exit;
}

$pickup = strtotime($pickup_time);
$return = strtotime($return_time);

if (!$pickup || !$return || $return <= $pickup || $pickup <= time()) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid pickup or return time"]);
    exit;
}

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        SELECT total_quantity, lab_id, bay_id
        FROM equipment
        WHERE equipment_id = ?
        FOR UPDATE
    ");
    $stmt->execute([$equipment_id]);
    $equipment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$equipment) {
    throw new Exception("Equipment not found");
}

    $stmt = $pdo->prepare("
    SELECT capacity
    FROM labs
    WHERE lab_id = ?
    FOR UPDATE
");
$stmt->execute([$equipment["lab_id"]]);
$lab = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$lab) {
    throw new Exception("Lab not found");
}

$bay = null;

if (!empty($equipment["bay_id"])) {
    $stmt = $pdo->prepare("
        SELECT capacity
        FROM lab_bays
        WHERE bay_id = ? AND lab_id = ?
        FOR UPDATE
    ");

    $stmt->execute([
        $equipment["bay_id"],
        $equipment["lab_id"]
    ]);

    $bay = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$bay) {
        throw new Exception("Bay not found in this lab");
    }
}

    $stmt = $pdo->prepare("
        SELECT window_id
        FROM availability_windows
        WHERE equipment_id = ?
          AND is_active = 1
          AND start_time <= ?
          AND end_time >= ?
        LIMIT 1
    ");
    $stmt->execute([$equipment_id, $pickup_time, $return_time]);

    if (!$stmt->fetch()) {
        throw new Exception("Equipment is not available during this period");
    }

    $stmt = $pdo->prepare("
        SELECT loan_id
        FROM loans
        WHERE borrower_id = ?
          AND status IN ('pending', 'approved', 'checked_out')
          AND pickup_time < ?
          AND return_time > ?
        LIMIT 1
    ");
    $stmt->execute([$borrower_id, $return_time, $pickup_time]);

    if ($stmt->fetch()) {
        throw new Exception("You already have an overlapping loan");
    }

    $stmt = $pdo->prepare("
        SELECT COALESCE(SUM(quantity), 0)
        FROM loans
        WHERE equipment_id = ?
          AND status IN ('pending', 'approved', 'checked_out')
          AND pickup_time < ?
          AND return_time > ?
    ");
    $stmt->execute([$equipment_id, $return_time, $pickup_time]);
    $reserved = (int)$stmt->fetchColumn();

    if ($reserved + $quantity > (int)$equipment["total_quantity"]) {
        throw new Exception("Not enough equipment available");
    }

    // Check bay capacity
    if ($bay) {
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(l.quantity), 0)
    FROM loans l
    INNER JOIN equipment e ON e.equipment_id = l.equipment_id
    WHERE e.bay_id = ?
      AND l.status IN ('pending', 'approved', 'checked_out')
      AND l.pickup_time < ?
      AND l.return_time > ?
");
$stmt->execute([
    $equipment["bay_id"],
    $return_time,
    $pickup_time
]);

$bayReserved = (int)$stmt->fetchColumn();

if ($bayReserved + $quantity > (int)$bay["capacity"]) {
    throw new Exception("Bay capacity exceeded");
}
}

// Check lab capacity
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(l.quantity), 0)
    FROM loans l
    INNER JOIN equipment e ON e.equipment_id = l.equipment_id
    WHERE e.lab_id = ?
      AND l.status IN ('pending', 'approved', 'checked_out')
      AND l.pickup_time < ?
      AND l.return_time > ?
");
$stmt->execute([
    $equipment["lab_id"],
    $return_time,
    $pickup_time
]);

$labReserved = (int)$stmt->fetchColumn();

if ($labReserved + $quantity > (int)$lab["capacity"]) {
    throw new Exception("Lab capacity exceeded");
}

    $stmt = $pdo->prepare("
        INSERT INTO loans
        (borrower_id, equipment_id, quantity, pickup_time, return_time, status)
        VALUES (?, ?, ?, ?, ?, 'pending')
    ");

    $stmt->execute([
        $borrower_id,
        $equipment_id,
        $quantity,
        $pickup_time,
        $return_time
    ]);

    $loan_id = $pdo->lastInsertId();

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "message" => "Loan request created successfully",
        "loan_id" => $loan_id,
        "status" => "pending"
    ]);
} catch (Exception $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(400);
    echo json_encode(["error" => $e->getMessage()]);
}
