<?php
// Database configuration
$host = 'localhost';
$dbname = 'aminashopdz'; // Replace with your actual database name
$username = 'root'; // Replace with your MySQL username (default is 'root' for WAMP)
$password = 'root'; // Replace with your MySQL password (default is empty for WAMP)

// Enable error reporting for debugging
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

try {
    // Create PDO instance
    $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";
    $pdo = new PDO($dsn, $username, $password);
    // Set PDO attributes
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    error_log("Database connection successful: $dbname");
} catch (PDOException $e) {
    // Log detailed error
    $error_message = "Database connection failed: " . $e->getMessage() . " (DSN: $dsn, Username: $username)";
    error_log($error_message);
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}
?>