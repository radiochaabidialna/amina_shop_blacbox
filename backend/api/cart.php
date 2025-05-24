<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

$servername = "localhost";
$username = "root";
$password = ""; // Set your MySQL password
$dbname = "aminashopdz";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode(["error" => "Connection failed: " . $conn->connect_error]);
    exit();
}

$method = $_SERVER['REQUEST_METHOD'];

if ($method === 'GET') {
    // Get cart items from session or database (for simplicity, using session here)
    session_start();
    $cart = $_SESSION['cart'] ?? [];
    echo json_encode($cart);
} elseif ($method === 'POST') {
    // Add or update cart item
    $data = json_decode(file_get_contents('php://input'), true);
    if (!isset($data['id']) || !isset($data['quantity'])) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid input"]);
        exit();
    }
    session_start();
    $cart = $_SESSION['cart'] ?? [];
    $found = false;
    foreach ($cart as &$item) {
        if ($item['id'] == $data['id']) {
            $item['quantity'] = $data['quantity'];
            $found = true;
            break;
        }
    }
    if (!$found) {
        $cart[] = ['id' => $data['id'], 'quantity' => $data['quantity']];
    }
    $_SESSION['cart'] = $cart;
    echo json_encode(["success" => true, "cart" => $cart]);
} elseif ($method === 'DELETE') {
    // Remove item from cart
    parse_str(file_get_contents("php://input"), $data);
    if (!isset($data['id'])) {
        http_response_code(400);
        echo json_encode(["error" => "Invalid input"]);
        exit();
    }
    session_start();
    $cart = $_SESSION['cart'] ?? [];
    $cart = array_filter($cart, function($item) use ($data) {
        return $item['id'] != $data['id'];
    });
    $_SESSION['cart'] = array_values($cart);
    echo json_encode(["success" => true, "cart" => $cart]);
} else {
    http_response_code(405);
    echo json_encode(["error" => "Method not allowed"]);
}

$conn->close();