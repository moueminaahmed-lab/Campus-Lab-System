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

$secret = getenv('REMINDER_SECRET');

if (!$secret || ($_GET['key'] ?? '') !== $secret) {
    http_response_code(403);
    echo json_encode(["error" => "Forbidden"]);
    exit;
}

try {
    $pdo->beginTransaction();

    $due = $pdo->query("
        SELECT n.notification_id, n.user_id, n.loan_id, n.notification_type,
               u.email, u.full_name, e.equipment_name, l.pickup_time, l.return_time
        FROM notifications n
        INNER JOIN users u ON u.user_id = n.user_id
        LEFT JOIN loans l ON l.loan_id = n.loan_id
        LEFT JOIN equipment e ON e.equipment_id = l.equipment_id
        WHERE n.sent_at IS NULL
          AND n.scheduled_at <= NOW()
        FOR UPDATE
    ")->fetchAll(PDO::FETCH_ASSOC);

    $mark = $pdo->prepare("
        UPDATE notifications
        SET sent_at = NOW()
        WHERE notification_id = ?
    ");

    foreach ($due as $row) {
        // The app can read the due notification.
        $mark->execute([$row["notification_id"]]);
    }

    $pdo->commit();

    echo json_encode([
        "success" => true,
        "sent" => count($due),
        "notifications" => $due,
    ]);

} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    http_response_code(500);
    echo json_encode(["error" => "Reminder run failed"]);
}
