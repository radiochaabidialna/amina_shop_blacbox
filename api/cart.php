<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

$method = $_SERVER['REQUEST_METHOD'];

switch ($method) {
    case 'GET':
        // Fetch cart items with product details
        $stmt = $pdo->query("
            SELECT c.product_id, c.quantity, c.size, c.color, 
                   p.name, p.price, p.images
            FROM cart c
            JOIN products p ON c.product_id = p.id
        ");
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Process images and add color_code
        foreach ($items as &$item) {
            $item['product_id'] = (int)$item['product_id'];
            $item['quantity'] = (int)$item['quantity'];
            $item['price'] = (float)$item['price'];
            $item['image'] = !empty($item['images']) ? json_decode($item['images'])[0] : null;
            $item['color_code'] = getColorCode($item['color']);
            unset($item['images']);
        }
        echo json_encode($items);
        break;

    case 'POST':
        // Add item to cart
        $data = json_decode(file_get_contents('php://input'), true);
        error_log('POST data: ' . print_r($data, true)); // Debug log
        $product_id = $data['product_id'] ?? $data['id'] ?? null;
        if (!isset($product_id, $data['quantity']) || $data['quantity'] < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
            exit;
        }
        $size = $data['size'] ?? '';
        $color = $data['color'] ?? '';
        $stmt = $pdo->prepare("
            INSERT INTO cart (product_id, quantity, size, color) 
            VALUES (?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
                quantity = quantity + ?, 
                size = ?, 
                color = ?
        ");
        $stmt->execute([
            $product_id, 
            $data['quantity'], 
            $size, 
            $color,
            $data['quantity'], 
            $size, 
            $color
        ]);
        echo json_encode(['success' => true]);
        break;

    case 'PUT':
        // Update item quantity
        $data = json_decode(file_get_contents('php://input'), true);
        $product_id = $data['product_id'] ?? $data['id'] ?? null;
        if (!isset($product_id, $data['quantity']) || $data['quantity'] < 1) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Invalid input']);
            exit;
        }
        $size = $data['size'] ?? '';
        $color = $data['color'] ?? '';
        $stmt = $pdo->prepare("
            UPDATE cart 
            SET quantity = ?, size = ?, color = ? 
            WHERE product_id = ? AND size = ? AND color = ?
        ");
        $stmt->execute([
            $data['quantity'], 
            $size, 
            $color, 
            $product_id, 
            $size, 
            $color
        ]);
        echo json_encode(['success' => true]);
        break;

    case 'DELETE':
        // Remove item or clear cart
        $data = json_decode(file_get_contents('php://input'), true);
        $product_id = $data['product_id'] ?? $data['id'] ?? null;
        if (isset($product_id)) {
            $size = $data['size'] ?? '';
            $color = $data['color'] ?? '';
            $stmt = $pdo->prepare("
                DELETE FROM cart 
                WHERE product_id = ? AND size = ? AND color = ?
            ");
            $stmt->execute([$product_id, $size, $color]);
        } else {
            $pdo->query("TRUNCATE TABLE cart");
        }
        echo json_encode(['success' => true]);
        break;

    default:
        http_response_code(405);
        echo json_encode(['success' => false, 'error' => 'Method not allowed']);
}

function getColorCode($color) {
    $colorMap = [
        'Noir' => '#000000',
        'Blanc' => '#FFFFFF',
        'Rouge' => '#FF0000',
        'Bleu' => '#0000FF',
        'Vert' => '#008000',
        'Jaune' => '#FFFF00',
        'Rose' => '#FFC0CB',
        'Gris' => '#808080',
        'Marron' => '#8B4513',
        'Violet' => '#800080',
        '' => '#000000'
    ];
    return $colorMap[$color] ?? '#000000';
}
?>