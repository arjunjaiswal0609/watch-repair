<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'technician') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$jobId = $_POST['job_id'] ?? '';
$status = $_POST['status'] ?? '';
$finalCost = $_POST['final_cost'] ?? null;
$userId = $_SESSION['user_id'];

if (empty($jobId) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Job ID and status are required.']);
    exit();
}

// First, get the technician_id for the current user
$sql_tech_id = "SELECT technician_id FROM Technicians WHERE user_id = ?";
$params_tech_id = [$userId];
$stmt_tech_id = sqlsrv_query($conn, $sql_tech_id, $params_tech_id);

if ($stmt_tech_id === false) {
    echo json_encode(['success' => false, 'message' => 'Error retrieving technician ID.']);
    exit();
}

$technician = sqlsrv_fetch_array($stmt_tech_id, SQLSRV_FETCH_ASSOC);
if (!$technician) {
    echo json_encode(['success' => false, 'message' => 'Technician not found.']);
    exit();
}
$technicianId = $technician['technician_id'];

// Now, update the job, but only if it's assigned to the current technician
$sql = "UPDATE Repair_Jobs SET status = ?, final_cost = ? WHERE job_id = ? AND technician_id = ?";
$params = [$status, $finalCost, $jobId, $technicianId];
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Error updating job: ' . print_r(sqlsrv_errors(), true)]);
} else {
    echo json_encode(['success' => true, 'message' => 'Job updated successfully!']);
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);
?>