
<?php

$serverName = "PRADEEP-DESKTOP\\SQLEXPRESS"; 
$connectionOptions = array(
    "Database" => "WatchRepairs",
    "Uid" => "krishna",              //servername
    "PWD" => "Krishna#123",          // password
    "Encrypt" => true,
    "TrustServerCertificate" => true
);

$conn = sqlsrv_connect($serverName, $connectionOptions);

if ($conn === false) {
    die(json_encode(["success" => false, "message" => "Database connection failed", "details" => sqlsrv_errors()]));
}
?>
