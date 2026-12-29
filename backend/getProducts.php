
<?php

require_once "cors.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once "db.php";
require_once "auth.php";

$user = requireAuth($pdo, ["borrower", "attendant", "admin"]);

try {
    $stmt = $pdo->query("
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
        ORDER BY e.equipment_name
    ");

    echo json_encode([
        "success" => true,
        "equipment" => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "error" => "Could not retrieve equipment"
    ]);
}
