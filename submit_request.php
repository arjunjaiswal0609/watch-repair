<?php
// Start a session to access the user's ID
session_start();
include 'db_connect.php';

// Set the response header to JSON
header('Content-Type: application/json');

// Check if the user is a customer and is logged in
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'customer') {
    echo json_encode(['success' => false, 'message' => 'You must be logged in as a customer to submit a request.']);
    exit();
}

// Get the user's ID from the secure session
$userId = $_SESSION['user_id'];

// Get data from the POST request
$brand = $_POST['brand'] ?? '';
$model = $_POST['model'] ?? '';
$issue = $_POST['issue'] ?? '';
$phone = $_POST['phone'] ?? '';

// Check if all required fields are present
if (empty($brand) || empty($model) || empty($issue) || empty($phone)) {
    echo json_encode(['success' => false, 'message' => 'Please fill out all required fields.']);
    exit();
}

// Prepare the SQL statement to get the CustomerID
$sql_customer = "SELECT customer_id FROM Customers WHERE user_id = ?";
$params_customer = [$userId];
$stmt_customer = sqlsrv_query($conn, $sql_customer, $params_customer);

if ($stmt_customer === false) {
    echo json_encode(['success' => false, 'message' => 'Error retrieving customer info: ' . print_r(sqlsrv_errors(), true)]);
    exit();
}

$customer = sqlsrv_fetch_array($stmt_customer, SQLSRV_FETCH_ASSOC);
if (!$customer) {
    echo json_encode(['success' => false, 'message' => 'Customer not found.']);
    exit();
}
$customerId = $customer['customer_id'];
sqlsrv_free_stmt($stmt_customer);

// Prepare the SQL INSERT statement to add the new repair job
$sql_insert = "INSERT INTO Repair_Jobs (customer_id, watch_brand, watch_model, issue_description, status) VALUES (?, ?, ?, ?, 'Received')";
$params_insert = [$customerId, $brand, $model, $issue];
$stmt_insert = sqlsrv_query($conn, $sql_insert, $params_insert);

// Check for success or failure
if ($stmt_insert) {
    echo json_encode(['success' => true, 'message' => 'Repair request submitted successfully!']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error submitting request: ' . print_r(sqlsrv_errors(), true)]);
}

sqlsrv_free_stmt($stmt_insert);
sqlsrv_close($conn);
?>
