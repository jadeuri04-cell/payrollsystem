<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Models/Employee.php';

$database = new \Database();
$db =$database->connect();
$employee = new \Employee($db);

$method =$_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        $result =$employee->getAll();
        http_response_code(200);
        echo json_encode(["status" => "success", "data" => $result]);
        break;

    case 'POST':
        $data = json_decode(file_get_contents("php://input"));
        if ($data && is_object($data) && !empty($data->id) && !empty($data->name) && !empty($data->position) && !empty($data->department)) {
            $created =$employee->create(
                $data->id,$data->name,
                $data->position,$data->department,
                (float)($data->basic_salary ?? 0),
                (float)($data->allowances ?? 0)
            );
            if ($created) {
                http_response_code(201);
                echo json_encode(["status" => "success", "message" => "Employee created successfully."]);
            } else {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => "Failed to create employee."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Incomplete or invalid data."]);
        }
        break;

    case 'DELETE':
        $data = json_decode(file_get_contents("php://input"));
        if ($data && is_object($data) && !empty($data->id)) {
            if ($employee->delete($data->id)) {
                http_response_code(200);
                echo json_encode(["status" => "success", "message" => "Employee deleted."]);
            } else {
                http_response_code(500);
                echo json_encode(["status" => "error", "message" => "Failed to delete employee."]);
            }
        } else {
            http_response_code(400);
            echo json_encode(["status" => "error", "message" => "Employee ID required."]);
        }
        break;
        
    default:
        http_response_code(405);
        echo json_encode(["status" => "error", "message" => "Method not allowed."]);
        break;
}
?>