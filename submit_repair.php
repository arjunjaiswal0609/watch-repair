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

if (empty($brand) || empty($model) || empty($issue) || empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Please fill out all required fields.']);
    exit();
}

// Get the CustomerID from the UsersID
$sql_customer = "SELECT customer_id FROM Customers WHERE user_id = ?";
$params_customer = array($userId);
$stmt_customer = sqlsrv_query($conn, $sql_customer, $params_customer);
$customer = sqlsrv_fetch_array($stmt_customer, SQLSRV_FETCH_ASSOC);
$customerId = $customer['customer_id'];

// Insert the new repair job
$status = 'Received';
$sql_insert = "INSERT INTO Repair_Jobs (customer_id, watch_brand, watch_model, issue_description, status) VALUES (?, ?, ?, ?, ?)";
$params_insert = array($customerId, $brand, $model, $issue, $status);
$stmt_insert = sqlsrv_query($conn, $sql_insert, $params_insert);

if ($stmt_insert) {
    echo json_encode(['success' => true, 'message' => 'Repair request submitted successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error: ' . print_r(sqlsrv_errors(), true)]);
}

sqlsrv_close($conn);
?>

