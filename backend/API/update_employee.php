<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: PUT, POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../config/Database.php';
require_once __DIR__ . '/../models/Employee.php';

$database = new \Database();
$db =$database->connect();
$employee = new \Employee($db);

$data = json_decode(file_get_contents("php://input"));

if (!empty($data->id) && !empty($data->name) && !empty($data->position) && !empty($data->department)) {
    $updated =$employee->update(
        $data->id,$data->name,
        $data->position,$data->department,
        (float)($data->basic_salary ?? 0),
        (float)($data->allowances ?? 0)
    );

    if ($updated) {
        http_response_code(200);
        echo json_encode(["status" => "success", "message" => "Employee updated successfully."]);
    } else {
        http_response_code(500);
        echo json_encode(["status" => "error", "message" => "Failed to update employee."]);
    }
} else {
    http_response_code(400);
    echo json_encode(["status" => "error", "message" => "Incomplete data."]);
}
?>