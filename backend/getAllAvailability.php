<?php
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
if ($_SERVER["REQUEST_METHOD"] === "OPTIONS") { http_response_code(204); exit; }
header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store");
require_once "db.php";
require_once "auth.php";
requireAuth($pdo, ["attendant", "admin"]);
try {
    $stmt = $pdo->query("SELECT w.window_id, w.equipment_id, e.equipment_name,
        w.start_time, w.end_time, w.is_active
        FROM availability_windows w
        INNER JOIN equipment e ON e.equipment_id = w.equipment_id
        ORDER BY w.start_time DESC");
    echo json_encode(["success" => true, "availability" => $stmt->fetchAll(PDO::FETCH_ASSOC)]);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["error" => "Could not retrieve availability windows"]);
}
