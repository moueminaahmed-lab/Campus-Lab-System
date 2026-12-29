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

$loan_id = filter_var($data["loan_id"] ?? null, FILTER_VALIDATE_INT);
$new_status = $data["status"] ?? "";

$allowed = [
    "approved",
    "rejected",
    "checked_out",
    "returned"
];

if (!$loan_id || !in_array($new_status, $allowed, true)) {
    http_response_code(400);
    echo json_encode(["error" => "Invalid loan ID or status"]);
    exit;
}

try {
    $stmt = $pdo->prepare("
        SELECT status
        FROM loans
        WHERE loan_id = ?
    ");
    $stmt->execute([$loan_id]);
    $loan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$loan) {
        http_response_code(404);
        echo json_encode(["error" => "Loan not found"]);
        exit;
    }

    $validTransitions = [
        "pending" => ["approved", "rejected"],
        "approved" => ["checked_out"],
        "checked_out" => ["returned"]
    ];

    if (!in_array(
        $new_status,
        $validTransitions[$loan["status"]] ?? [],
        true
    )) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid status transition"]);
        exit;
    }

    $update = $pdo->prepare("
        UPDATE loans
        SET status = ?
        WHERE loan_id = ?
    ");

    $update->execute([$new_status, $loan_id]);

    if ($new_status === "approved") {

    $info = $pdo->prepare("
        SELECT borrower_id, pickup_time, return_time
        FROM loans
        WHERE loan_id = ?
    ");

    $info->execute([$loan_id]);
    $row = $info->fetch(PDO::FETCH_ASSOC);

    if ($row) {
        $ins = $pdo->prepare("
            INSERT INTO notifications
            (user_id, loan_id, notification_type, scheduled_at)
            VALUES (?, ?, ?, ?)
        ");

        // Reminder 1 hour before pickup
        $ins->execute([
            $row["borrower_id"],
            $loan_id,
            "pickup_reminder",
            date("Y-m-d H:i:s", strtotime($row["pickup_time"]) - 3600)
        ]);

        // Reminder 1 hour before return
        $ins->execute([
            $row["borrower_id"],
            $loan_id,
            "return_reminder",
            date("Y-m-d H:i:s", strtotime($row["return_time"]) - 3600)
        ]);
    }
}

    echo json_encode([
        "success" => true,
        "message" => "Loan status updated",
        "loan_id" => $loan_id,
        "status" => $new_status
    ]);

} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not update loan status"]);
}
