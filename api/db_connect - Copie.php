<?php
$host = "localhost";
$user = "root";
$pass = "root"; // Set your MySQL password
$dbname = "aminashopdz";

$conn = new mysqli($host, $user, $pass, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}