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

$attendant = requireAuth($pdo, ["attendant"]);

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    echo json_encode(["error" => "POST method required"]);
    exit;
}

$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid JSON"]);
    exit;
}

$name = trim($data["equipment_name"] ?? "");
$description = trim($data["description"] ?? "");
$category_id = filter_var($data["category_id"] ?? null, FILTER_VALIDATE_INT);
$lab_id = filter_var($data["lab_id"] ?? null, FILTER_VALIDATE_INT);
$bay_id = filter_var($data["bay_id"] ?? null, FILTER_VALIDATE_INT);
$quantity = filter_var($data["total_quantity"] ?? null, FILTER_VALIDATE_INT);

if (
    $name === "" ||
    !$category_id || !$lab_id || !$bay_id ||
    !$quantity || $quantity < 1
) {
    http_response_code(400);
    echo json_encode(["error" => "Please provide valid equipment information"]);
    exit;
}

try {
    $check = $pdo->prepare("
        SELECT bay_id
        FROM lab_bays
        WHERE bay_id = ?
          AND lab_id = ?
    ");

    $check->execute([$bay_id, $lab_id]);

    if (!$check->fetch()) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid bay for the selected lab"]);
        exit;
    }

    $stmt = $pdo->prepare("
        INSERT INTO equipment
        (equipment_name, description, category_id, lab_id, bay_id, total_quantity)
        VALUES (?, ?, ?, ?, ?, ?)
    ");

    $stmt->execute([
        $name,
        $description,
        $category_id,
        $lab_id,
        $bay_id,
        $quantity
    ]);

    echo json_encode([
        "success" => true,
        "message" => "Equipment added successfully",
        "equipment_id" => $pdo->lastInsertId()
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not add equipment"]);
}
