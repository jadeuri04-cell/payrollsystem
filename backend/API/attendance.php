<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, POST, OPTIONS");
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
    $query = "SELECT * FROM attendance";
    $params = [];
    
    if (!empty($employeeId)) {
        $query .= " WHERE employee_id = :employee_id";
        $params[':employee_id'] = $employeeId;
    }
    
    $query .= " ORDER BY date DESC, time_in DESC";
    $stmt = $db->prepare($query);
    $stmt->execute($params);
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);

    echo json_encode(["status" => "success", "data" => $records]);
} 
elseif ($method === 'POST') {
    $data = json_decode(file_get_contents("php://input"), true);
    $employeeId = $data['employee_id'] ?? '';
    $action = $data['action'] ?? '';
    $today = date('Y-m-d');
    $currentTime = date('H:i:s');

    if (empty($employeeId)) {
        echo json_encode(["status" => "error", "message" => "Employee ID is required."]);
        exit();
    }

    if ($action === 'check_in') {
        $checkQuery = "SELECT * FROM attendance WHERE employee_id = :employee_id AND date = :date LIMIT 1";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->execute([':employee_id' => $employeeId, ':date' => $today]);
        if ($checkStmt->fetch()) {
            echo json_encode(["status" => "error", "message" => "You have already checked in today."]);
            exit();
        }

        $workStartTime = '08:00:00';
        $lateMinutes = 0;
        $status = 'Present';

        if (strtotime($currentTime) > strtotime($workStartTime)) {
            $diffSeconds = strtotime($currentTime) - strtotime($workStartTime);
            $lateMinutes = round($diffSeconds / 60);
            $status = 'Late';
        }

        $insertQuery = "INSERT INTO attendance (employee_id, date, time_in, late_minutes, status) VALUES (:employee_id, :date, :time_in, :late_minutes, :status)";
        $stmt = $db->prepare($insertQuery);
        $success = $stmt->execute([
            ':employee_id' => $employeeId,
            ':date' => $today,
            ':time_in' => $currentTime,
            ':late_minutes' => $lateMinutes,
            ':status' => $status
        ]);

        echo json_encode(["status" => $success ? "success" : "error", "message" => $success ? "Time In recorded successfully." : "Failed to record."]);
    } 
    elseif ($action === 'check_out') {
        $checkQuery = "SELECT * FROM attendance WHERE employee_id = :employee_id AND date = :date AND time_out IS NULL LIMIT 1";
        $checkStmt = $db->prepare($checkQuery);
        $checkStmt->execute([':employee_id' => $employeeId, ':date' => $today]);
        $existing = $checkStmt->fetch(PDO::FETCH_ASSOC);

        if (!$existing) {
            echo json_encode(["status" => "error", "message" => "No active Time In found for today."]);
            exit();
        }

        $updateQuery = "UPDATE attendance SET time_out = :time_out WHERE id = :id";
        $stmt = $db->prepare($updateQuery);
        $success = $stmt->execute([
            ':time_out' => $currentTime,
            ':id' => $existing['id']
        ]);

        echo json_encode(["status" => $success ? "success" : "error", "message" => $success ? "Time Out recorded successfully." : "Failed to record."]);
    }
}
?>