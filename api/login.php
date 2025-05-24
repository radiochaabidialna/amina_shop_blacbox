<?php
// api/login.php
session_start();
require 'db.php'; // Include DB connection ($pdo)

header('Content-Type: application/json');
// Ajouter des en-têtes CORS pour permettre les requêtes avec cookies
header('Access-Control-Allow-Origin: http://localhost'); // Remplacez par votre domaine
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

$method = $_SERVER['REQUEST_METHOD'];

function send_json_response($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}

if ($method !== 'POST') {
    send_json_response(['success' => false, 'error' => 'Method not allowed'], 405);
}

$input = json_decode(file_get_contents('php://input'), true);

$username = $input['username'] ?? null;
$password = $input['password'] ?? null;

// Basic validation
if (empty($username) || empty($password)) {
    send_json_response(['success' => false, 'error' => 'Username and password are required'], 400);
}

try {
    // Find user by username
    $sql = "SELECT id, username, password_hash, role FROM users WHERE username = :username LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->bindParam(':username', $username);
    $stmt->execute();
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verify user existence and password
    if ($user && password_verify($password, $user['password_hash'])) {
        // Password is correct, user exists

        // Regenerate session ID for security
        session_regenerate_id(true);

        // Store user info in session
        $_SESSION['user_id'] = $user['id'];
        $_SESSION['username'] = $user['username'];
        $_SESSION['user_role'] = $user['role'];

        // Login successful
        send_json_response(['success' => true, 'message' => 'Login successful', 'role' => $user['role']]);
    } else {
        // Invalid username or password
        send_json_response(['success' => false, 'error' => 'Invalid username or password'], 401);
    }
} catch (\PDOException $e) {
    error_log("Login DB Error: " . $e->getMessage());
    send_json_response(['success' => false, 'error' => 'Database error during login'], 500);
} catch (\Exception $e) {
    error_log("Login Error: " . $e->getMessage());
    send_json_response(['success' => false, 'error' => 'An unexpected error occurred during login'], 500);
}
?>