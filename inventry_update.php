<?php
session_start();
include 'db_connect.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id']) || $_SESSION['user_role'] !== 'admin') {
    echo json_encode(['success' => false, 'message' => 'Unauthorized access.']);
    exit();
}

$part_id = $_POST['part_id'] ?? null;
$part_name = $_POST['part_name'] ?? null;
$stock_quantity = $_POST['stock_quantity'] ?? null;
$unit_cost = $_POST['unit_cost'] ?? null;

if (empty($part_id) || empty($part_name) || empty($stock_quantity) || empty($unit_cost)) {
    echo json_encode(['success' => false, 'message' => 'All fields are required.']);
    exit();
}

$sql = "UPDATE Inventory SET part_name = ?, stock_quantity = ?, unit_cost = ? WHERE part_id = ?";
$params = [$part_name, $stock_quantity, $unit_cost, $part_id];
$stmt = sqlsrv_query($conn, $sql, $params);

if ($stmt === false) {
    echo json_encode(['success' => false, 'message' => 'Update failed: ' . print_r(sqlsrv_errors(), true)]);
} else {
    echo json_encode(['success' => true, 'message' => 'Inventory updated successfully.']);
}

sqlsrv_close($conn);
?>
