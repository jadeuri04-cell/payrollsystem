<?php
header("Access-Control-Allow-Origin: *");
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Methods: GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../Config/Database.php';
require_once __DIR__ . '/../Models/Employee.php';

$database = new \Database();
$db = $database->connect();

$id = $_GET['id'] ?? '';
$month = $_GET['month'] ?? date('m');
$year = $_GET['year'] ?? date('Y');

if (!empty($id)) {
    $query = "SELECT * FROM employees WHERE id = :id LIMIT 1";
    $stmt = $db->prepare($query);
    $stmt->execute([':id' => $id]);
    $emp = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($emp) {
        $attQuery = "SELECT 
                        SUM(CASE WHEN status = 'Absent' THEN 1 ELSE 0 END) as total_absent,
                        SUM(COALESCE(late_minutes, 0)) as total_late_mins
                      FROM attendance 
                      WHERE employee_id = :employee_id 
                      AND MONTH(date) = :month AND YEAR(date) = :year";
                      
        $attStmt = $db->prepare($attQuery);
        $attStmt->execute([':employee_id' => $id, ':month' => $month, ':year' => $year]);
        $attResult = $attStmt->fetch(PDO::FETCH_ASSOC);

        $absentDays = intval($attResult['total_absent'] ?? $emp['absent_days'] ?? 0);
        $lateMinutes = intval($attResult['total_late_mins'] ?? $emp['late_minutes'] ?? 0);

        $basicSalary = floatval($emp['basic_salary']);
        $allowances = floatval($emp['allowances']);

        $dailyRate = $basicSalary / 22;
        $minuteRate = ($dailyRate / 8) / 60;

        $absentDeduction = $absentDays * $dailyRate;
        $lateDeduction = $lateMinutes * $minuteRate;

        $sss = min($basicSalary * 0.045, 1350);
        $philHealth = min($basicSalary * 0.025, 2500);
        $pagIbig = min($basicSalary * 0.02, 200);

        $taxable = $basicSalary + $allowances - $sss - $philHealth - $pagIbig - $absentDeduction - $lateDeduction;
        $tax = ($taxable > 20833) ? ($taxable - 20833) * 0.15 : 0;

        $totalDeductions = $sss + $philHealth + $pagIbig + $tax + $absentDeduction + $lateDeduction;
        $grossPay = $basicSalary + $allowances;
        $netPay = max(0, $grossPay - $totalDeductions);

        echo json_encode([
            "status" => "success",
            "data" => [
                "id" => $emp['id'],
                "name" => $emp['name'],
                "position" => $emp['position'],
                "department" => $emp['department'],
                "basic_salary" => $basicSalary,
                "allowances" => $allowances,
                "gross_pay" => $grossPay,
                "absent_days" => $absentDays,
                "late_minutes" => $lateMinutes,
                "absent_deduction" => round($absentDeduction, 2),
                "late_deduction" => round($lateDeduction, 2),
                "sss" => round($sss, 2),
                "philhealth" => round($philHealth, 2),
                "pagibig" => round($pagIbig, 2),
                "tax" => round($tax, 2),
                "total_deductions" => round($totalDeductions, 2),
                "net_pay" => round($netPay, 2)
            ]
        ]);
    } else {
        echo json_encode(["status" => "error", "message" => "Employee not found."]);
    }
} else {
    echo json_encode(["status" => "error", "message" => "Employee ID is required."]);
}
?>