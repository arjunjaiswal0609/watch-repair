<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

// Check if the user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$jobId = $_POST['job_id'] ?? '';
$status = $_POST['status'] ?? '';
$technicianId = $_POST['technician_id'] ?? null;
$finalCost = $_POST['final_cost'] ?? null;

// Validate that required fields are present
if (empty($jobId) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Job ID and status are required.']);
    exit();
}

// Convert 'NULL' string from form to actual PHP null
if ($technicianId === 'NULL') {
    $technicianId = null;
}

// Prepare SQL statement to update the job
$sql = "UPDATE Repair_Jobs SET status = ?, technician_id = ?, final_cost = ? WHERE job_id = ?";
$params = [$status, $technicianId, $finalCost, $jobId];
$stmt = sqlsrv_query($conn, $sql, $params);

// Check for errors and send JSON response
if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Error updating job: ' . print_r(sqlsrv_errors(), true)]);
} else {
    echo json_encode(['success' => true, 'message' => 'Job updated successfully!']);
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);
?>
