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

if (empty($jobId) || empty($status)) {
    echo json_encode(['success' => false, 'message' => 'Job ID and status are required.']);
    exit();
}

$sql = "UPDATE Repair_Jobs SET status = ?, final_cost = ? WHERE job_id = ?";
$params = [$status, $finalCost, $jobId];
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Error updating job: ' . print_r(sqlsrv_errors(), true)]);
} else {
    echo json_encode(['success' => true, 'message' => 'Job updated successfully!']);
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);
?>
