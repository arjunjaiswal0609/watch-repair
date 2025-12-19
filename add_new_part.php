<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

// Check if the user is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

// Get and validate form data
$partName = $_POST['part_name'] ?? '';
$stockQuantity = $_POST['stock_quantity'] ?? '';
$unitCost = $_POST['unit_cost'] ?? '';

if (empty($partName) || !is_numeric($stockQuantity) || !is_numeric($unitCost)) {
    echo json_encode(['success' => false, 'message' => 'Invalid or missing data.']);
    exit();
}

// Prepare and execute the SQL query to insert a new part
$sql = "INSERT INTO Inventory (part_name, stock_quantity, unit_cost) VALUES (?, ?, ?)";
$params = [$partName, $stockQuantity, $unitCost];
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Error adding part: ' . print_r(sqlsrv_errors(), true)]);
} else {
    echo json_encode(['success' => true, 'message' => 'New part added successfully!']);
}

sqlsrv_free_stmt($stmt);
sqlsrv_close($conn);
?>
