<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

session_start();
include 'db_connect.php';
header('Content-Type: application/json');

$data = json_decode(file_get_contents("php://input"), true);

if (!$data) {
    echo json_encode(["success" => false, "message" => "Invalid JSON input."]);
    exit;
}

$firstName = $data['firstName'] ?? '';
$lastName  = $data['lastName'] ?? '';
$email     = $data['email'] ?? '';
$password  = $data['password'] ?? '';
$phone     = $data['phoneNumber'] ?? '';
$role      = $data['role'] ?? 'customer';

if (empty($email) || empty($password) || empty($role)) {
    echo json_encode(["success" => false, "message" => "Missing required fields."]);
    exit;
}

$passwordHash = password_hash($password, PASSWORD_BCRYPT);

// ✅ Insert into Users and return new user_id in one step
$sql1 = "INSERT INTO Users (email, password_hash, role) 
         OUTPUT INSERTED.user_id
         VALUES (?, ?, ?)";
$params1 = [$email, $passwordHash, $role];
$stmt1 = sqlsrv_query($conn, $sql1, $params1);

if ($stmt1 === false) {
    $errors = sqlsrv_errors();
    $message = "Error registering user.";

    if ($errors) {
        foreach ($errors as $error) {
            if ($error['code'] == 2627) { // duplicate email
                $message = "This email is already registered. Please use another email.";
                break;
            }
        }
    }
    echo json_encode(["success" => false, "message" => $message]);
    exit;
}

$row = sqlsrv_fetch_array($stmt1, SQLSRV_FETCH_ASSOC);
$userId = $row['user_id'] ?? null;
sqlsrv_free_stmt($stmt1);

if (!$userId) {
    echo json_encode(["success" => false, "message" => "Failed to retrieve new user ID."]);
    exit;
}

// ✅ Insert into role-specific table
if ($role === "customer") {
    $sql2 = "INSERT INTO Customers (user_id, first_name, last_name, phone_number) VALUES (?, ?, ?, ?)";
    $params2 = [$userId, $firstName, $lastName, $phone];
} elseif ($role === "technician") {
    $sql2 = "INSERT INTO Technicians (user_id, first_name, last_name) VALUES (?, ?, ?)";
    $params2 = [$userId, $firstName, $lastName];
} else {
    $sql2 = "";
}

if (!empty($sql2)) {
    $stmt2 = sqlsrv_query($conn, $sql2, $params2);

    if ($stmt2 === false) {
        $errors = sqlsrv_errors();
        $message = "Error creating " . ucfirst($role) . " record.";

        if ($errors) {
            foreach ($errors as $error) {
                if ($error['code'] == 2627) {
                    $message = "A " . $role . " record with these details already exists.";
                    break;
                } elseif ($error['code'] == 547) {
                    $message = "Invalid reference: user does not exist in Users table.";
                    break;
                }
            }
        }
        echo json_encode(["success" => false, "message" => $message]);
        exit;
    }
    sqlsrv_free_stmt($stmt2);
}

sqlsrv_close($conn);

echo json_encode(["success" => true, "message" => ucfirst($role) . " registered successfully!"]);
