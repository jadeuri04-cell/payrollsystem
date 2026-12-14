<?php
error_reporting(0);
ini_set('display_errors', '0');

header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

try {
    require_once __DIR__ . '/../config/Database.php';
    require_once __DIR__ . '/../models/User.php';

    $database = new \Database();
    $db =$database->connect();
    
    if (!$db) {
        echo json_encode(["status" => "error", "message" => "Database connection failed."]);
        exit();
    }

    $user = new \User($db);

    $rawInput = file_get_contents("php://input");
    $data = json_decode($rawInput, true);

    $username =$data['username'] ?? $_POST['username'] ?? '';$password = $data['password'] ?? $_POST['password'] ?? '';

    if (!empty($username) && !empty($password)) {
        $foundUser =$user->login($username,$password);

        if ($foundUser) {
            http_response_code(200);
            echo json_encode([
                "status" => "success",
                "message" => "Login successful.",
                "data" => [
                    "username" => $foundUser['username'],
                    "role" => $foundUser['role'],
                    "displayName" => $foundUser['display_name'] ?? $foundUser['username'],
                    "employeeId" => $foundUser['employee_id'] ?? null
                ]
            ]);
        } else {
            http_response_code(401);
            echo json_encode(["status" => "error", "message" => "Invalid username or password."]);
        }
    } else {
        http_response_code(400);
        echo json_encode(["status" => "error", "message" => "Incomplete login data."]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["status" => "error", "message" => "Server Exception: " . $e->getMessage()]);
}
?>