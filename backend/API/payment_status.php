<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Employee.php';

try {
    $database = new \Database();
    $db =$database->connect();
} catch (\Throwable $exception) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Database connection failed."]);
    exit;
}
$employee = new \Employee($db);

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->id) && isset($data->is_paid)) {
    if ($employee->setPaidStatus($data->id, (bool)$data->is_paid)) {
        http_response_code(200);
        echo json_encode(["status" => "success", "message" => "Payment status updated."]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Failed to update payment status."]);
    }
} else {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Incomplete data."]);
}
?>