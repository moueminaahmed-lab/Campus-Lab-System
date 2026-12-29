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

$equipment_id = filter_input(INPUT_GET, "equipment_id", FILTER_VALIDATE_INT);

if (!$equipment_id) {
    http_response_code(400);
    echo json_encode(["error" => "Valid equipment_id is required"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT
            e.equipment_id,
            e.equipment_name,
            e.description,
            e.total_quantity,
            c.category_name,
            l.lab_name,
            b.bay_name
        FROM equipment e
        INNER JOIN equipment_categories c
            ON e.category_id = c.category_id
        INNER JOIN labs l
            ON e.lab_id = l.lab_id
        LEFT JOIN lab_bays b
            ON e.bay_id = b.bay_id
        WHERE e.equipment_id = ?
        LIMIT 1
    ");

    $stmt->execute([$equipment_id]);
    $equipment = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$equipment) {
        http_response_code(404);
        echo json_encode(["error" => "Equipment not found"]);
        exit;
    }

    echo json_encode([
        "success" => true,
        "equipment" => $equipment
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not search equipment"]);
}
