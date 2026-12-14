<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../Config/Database.php';

$database = new \Database();
$db = $database->connect();

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    $employeeId = $_GET['employee_id'] ?? '';
    $query = "SELECT * FROM weekly_attendance";
    $params = [];
    if (!empty($employeeId)) {
        $query .= " WHERE employee_id = :employee_id";
        $params[':employee_id'] = $employeeId;
    }
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "data" => $records]);
} 
elseif ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $employeeId = $data['employee_id'] ?? '';
    $day = $data['date_or_day'] ?? '';
    $status = $data['status'] ?? '-';

    if (empty($employeeId) || empty($day)) {
        echo json_encode(["status" => "error", "message" => "Incomplete parameters."]);
        exit();
    }

    $query = "INSERT INTO weekly_attendance (employee_id, date_or_day, status) 
              VALUES (:employee_id, :date_or_day, :status) 
              ON DUPLICATE KEY UPDATE status = :status_update";
              
    $stmt = $db->prepare($query);
    $success = $stmt->execute([
        ':employee_id' => $employeeId,
        ':date_or_day' => $day,
        ':status' => $status,
        ':status_update' => $status
    ]);

    echo json_encode([
        "status" => $success ? "success" : "error",
        "message" => $success ? "Weekly attendance updated." : "Failed to update."
    ]);
}
?>