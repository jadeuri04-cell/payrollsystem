<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: POST, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Models/Employee.php';

$database = new \Database();
$db = $database->connect();

$data = json_decode(file_get_contents("php://input"), true);
$employeeId = $data['employee_id'] ?? '';
$month = $data['month'] ?? date('m');
$year = $data['year'] ?? date('Y');

if (!empty($employeeId)) {
    $query = "SELECT 
                SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as absent_count,
                SUM(COALESCE(late_minutes, 0)) as total_late_mins
              FROM attendance 
              WHERE employee_id = :employee_id 
              AND MONTH(date) = :month AND YEAR(date) = :year";

    $stmt = $db->prepare($query);
    $stmt->execute([':employee_id' => $employeeId, ':month' => $month, ':year' => $year]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);

    $absentDays = intval($result['absent_count'] ?? 0);
    $lateMinutes = intval($result['total_late_mins'] ?? 0);

    $employeeModel = new \Employee($db);
    $updated = $employeeModel->updateAttendanceDeductions($employeeId, $absentDays, $lateMinutes);

    echo json_encode([
        "status" => $updated ? "success" : "error",
        "message" => $updated ? "Attendance computed and saved." : "Failed to save.",
        "data" => [
            "absent_days" => $absentDays,
            "late_minutes" => $lateMinutes
        ]
    ]);
} else {
    echo json_encode(["status" => "error", "message" => "Employee ID is required."]);
}
?>