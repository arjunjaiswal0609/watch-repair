<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

// Check if the user is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

// Get and validate data
$jobId = $_POST['job_id'] ?? '';
$technicianId = $_POST['technician_id'] ?? null;

if (empty($jobId) || empty($technicianId)) {
    echo json_encode(['success' => false, 'message' => 'Job ID and Technician ID are required.']);
    exit();
}

// Prepare and execute the SQL query to update the job with the assigned technician
$sql = "UPDATE Repair_Jobs SET technician_id = ?, status = 'In Progress' WHERE job_id = ?";
$params = [$technicianId, $jobId];
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Error assigning job: ' . print_r(sqlsrv_errors(), true)]);
} else {
    echo json_encode(['success' => true, 'message' => 'Job assigned successfully!']);
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);
?>
