<?php
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$host = 'localhost'; 
$db   = 'payroll_db';
$user = 'root'; 
$pass = '';

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    echo json_encode(['status' => 'error', 'message' => 'Database connection failed.']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['employee_id']) && isset($_FILES['profile_pic'])) {
    $employeeId = $_POST['employee_id'];
    $file = $_FILES['profile_pic'];

    $target_dir = "../Resources/Images/";
    if (!file_exists($target_dir)) {
        mkdir($target_dir, 0777, true);
    }

    $name = date("YmdHis");
    $filetype = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $target_file = $target_dir . $name . "." . $filetype;
    $db_path = "Resources/Images/" . $name . "." . $filetype;

    if (move_uploaded_file($file['tmp_name'], $target_file)) {
        $stmt = $conn->prepare("UPDATE employees SET profile_pic = ? WHERE id = ?");
        $stmt->bind_param("ss", $db_path, $employeeId);

        if ($stmt->execute()) {
            echo json_encode([
                'status' => 'success',
                'message' => 'Profile picture updated successfully!',
                'profile_pic' => $db_path
            ]);
        } else {
            echo json_encode(['status' => 'error', 'message' => 'Failed to update database record.']);
        }
        $stmt->close();
    } else {
        echo json_encode(['status' => 'error', 'message' => 'Image not uploaded.']);
    }
} else {
    echo json_encode(['status' => 'error', 'message' => 'Invalid parameters provided.']);
}

$conn->close();
?>