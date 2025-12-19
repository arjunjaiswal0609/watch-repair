<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'You must be logged in as a customer to submit a request.']);
    exit();
}

$userId = $_SESSION['user_id'];

$brand = $_POST['brand'] ?? '';
$model = $_POST['model'] ?? '';
$issue = $_POST['issue'] ?? '';
$phone = $_POST['phone'] ?? '';
$contactMethod = $_POST['contactMethod'] ?? "Email";

if (empty($brand) || empty($model) || empty($issue) || empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Please fill out all required fields.']);
    exit();
}

$sql1 = "SELECT customer_id FROM Customers WHERE user_id = ?";
$params1 = [$userId];
$stmt1 = sqlsrv_query($conn, $sql1, $params1);
if ($stmt1 === false) {
    echo json_encode(['success' => false, 'message' => 'Error retrieving customer info: ' . print_r(sqlsrv_errors(), true)]);
    exit();
}
$customer = sqlsrv_fetch_array($stmt1, SQLSRV_FETCH_ASSOC);
if (!$customer) {
    echo json_encode(['success' => false, 'message' => 'Customer not found.']);
    exit();
}
$customerId = $customer['customer_id'];
sqlsrv_free_stmt($stmt1);

$sql2 = "INSERT INTO Repair_Jobs (customer_id, watch_brand, watch_model, issue_description, status, created_at, updated_at) VALUES (?, ?, ?, ?, 'Received', GETDATE(), GETDATE())";
$params2 = [$customerId, $brand, $model, $issue];
$stmt2 = sqlsrv_query($conn, $sql2, $params2);

if ($stmt2 === false) {
    echo json_encode(['success' => false, 'message' => 'Error submitting request: ' . print_r(sqlsrv_errors(), true)]);
} else {
    echo json_encode(['success' => true, 'message' => 'Repair request submitted successfully!']);
}

sqlsrv_free_stmt($stmt2);
sqlsrv_close($conn);
?>