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

$admin = requireAuth($pdo, ["admin"]);

try {
    $users = $pdo->query("
        SELECT COUNT(*) FROM users
    ")->fetchColumn();

    $equipment = $pdo->query("
        SELECT COUNT(*) FROM equipment
    ")->fetchColumn();

    $loans = $pdo->query("
        SELECT COUNT(*) FROM loans
    ")->fetchColumn();

    $topBorrowers = $pdo->query("
        SELECT u.user_id, u.full_name,
               COUNT(l.loan_id) AS total_loans
        FROM users u
        INNER JOIN loans l ON u.user_id = l.borrower_id
        WHERE u.role = 'borrower'
        GROUP BY u.user_id, u.full_name
        ORDER BY total_loans DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    $topEquipment = $pdo->query("
        SELECT e.equipment_id, e.equipment_name,
               COUNT(l.loan_id) AS total_loans
        FROM equipment e
        INNER JOIN loans l ON e.equipment_id = l.equipment_id
        GROUP BY e.equipment_id, e.equipment_name
        ORDER BY total_loans DESC
        LIMIT 5
    ")->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode([
        "success" => true,
        "total_users" => (int)$users,
        "total_equipment" => (int)$equipment,
        "total_loans" => (int)$loans,
        "top_borrowers" => $topBorrowers,
        "top_equipment" => $topEquipment
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not load dashboard statistics"]);
}
