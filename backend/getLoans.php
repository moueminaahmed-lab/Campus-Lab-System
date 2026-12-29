
<?php

require_once "cors.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");

require_once "db.php";
require_once "auth.php";

$user = requireAuth($pdo, ["borrower", "attendant", "admin"]);

try {
    if ($user["role"] === "borrower") {
        $stmt = $pdo->prepare("
            SELECT
                l.loan_id,
                l.equipment_id,
                e.equipment_name,
                l.quantity,
                l.pickup_time,
                l.return_time,
                l.status,
                l.created_at
            FROM loans l
            INNER JOIN equipment e
                ON l.equipment_id = e.equipment_id
           WHERE l.borrower_id = ?
AND (
    ? = 'My Loans'
    OR (
        ? = 'Upcoming Loans'
        AND l.pickup_time > NOW()
        AND l.status = 'approved'
    )
)
ORDER BY l.created_at DESC
        ");

        $view = $_GET["view"] ?? "My Loans";

$stmt->execute([
    $user["user_id"],
    $view,
    $view
]);

    } else {
        $stmt = $pdo->query("
            SELECT
                l.loan_id,
                l.borrower_id,
                u.full_name AS borrower_name,
                l.equipment_id,
                e.equipment_name,
                l.quantity,
                l.pickup_time,
                l.return_time,
                l.status,
                l.created_at
            FROM loans l
            INNER JOIN equipment e
                ON l.equipment_id = e.equipment_id
            INNER JOIN users u
                ON l.borrower_id = u.user_id
            ORDER BY l.created_at DESC
        ");
    }

    echo json_encode([
        "success" => true,
        "loans" => $stmt->fetchAll(PDO::FETCH_ASSOC)
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        "error" => "Could not retrieve loans"
    ]);
}
