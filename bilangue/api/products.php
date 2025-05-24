<?php
header("Content-Type: application/json");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE");
header("Access-Control-Allow-Headers: Content-Type");

require 'db_connect.php';



$method = $_SERVER['REQUEST_METHOD'];
$input = json_decode(file_get_contents('php://input'), true) ?? [];

switch ($method) {
    case 'GET':
        handleGet($pdo);
        break;
    case 'POST':
    case 'PUT':
        handleWrite($pdo, $method, $input);
        break;
    case 'DELETE':
        handleDelete($pdo);
        break;
    default:
        http_response_code(405);
        echo json_encode(["error" => "Méthode non autorisée"]);
}

function handleGet($pdo) {
    $stmt = $pdo->prepare("
        SELECT p.*, c.name AS category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
        " . (isset($_GET['id']) ? "WHERE p.id = ?" : "")
    );

    if (isset($_GET['id'])) {
        $stmt->execute([$_GET['id']]);
        $result = $stmt->fetch();
        if ($result) {
            $result['sizes'] = json_decode($result['sizes'], true) ?? [];
            $result['colors'] = json_decode($result['colors'], true) ?? [];
            $result['images'] = json_decode($result['images'], true) ?? [];
            $result['promotion'] = (int)$result['promotion'];
            $result['new'] = (int)$result['new'];
        }
    } else {
        $stmt->execute();
        $result = $stmt->fetchAll();
        $result = array_map(function($product) {
            $product['sizes'] = json_decode($product['sizes'], true) ?? [];
            $product['colors'] = json_decode($product['colors'], true) ?? [];
            $product['images'] = json_decode($product['images'], true) ?? [];
            $product['promotion'] = (int)$product['promotion'];
            $product['new'] = (int)$product['new'];
            return $product;
        }, $result);
    }

    echo json_encode($result, JSON_NUMERIC_CHECK);
}

function handleWrite($pdo, $method, $data) {
    $required = ['name', 'price', 'category_id', 'stock'];
    foreach ($required as $field) {
        if (empty($data[$field])) {
            http_response_code(400);
            die(json_encode(["error" => "Champ '$field' requis"]));
        }
    }

    $record = [
        'name' => $data['name'],
        'description' => $data['description'] ?? null,
        'price' => (float)$data['price'],
        'category_id' => (int)$data['category_id'],
        'stock' => (int)$data['stock'],
        'promotion' => isset($data['promotion']) ? (int)$data['promotion'] : 0,
        'new' => isset($data['new']) ? (int)$data['new'] : 0,
        'images' => json_encode($data['images'] ?? []),
        'sizes' => json_encode($data['sizes'] ?? []),
        'colors' => json_encode($data['colors'] ?? [])
    ];

    if ($method === 'POST') {
        $record['date_added'] = date('Y-m-d');
    } elseif ($method === 'PUT') {
        $record['id'] = (int)$data['id'];
    }

    error_log("Writing product: " . json_encode($record)); // Debug: Log record

    try {
        if ($method === 'POST') {
            $sql = "INSERT INTO products (name, description, price, category_id, stock, promotion, new, images, sizes, colors, date_added) 
                    VALUES (:name, :description, :price, :category_id, :stock, :promotion, :new, :images, :sizes, :colors, :date_added)";
        } else {
            $sql = "UPDATE products SET 
                    name = :name, description = :description, price = :price, category_id = :category_id, 
                    stock = :stock, promotion = :promotion, new = :new, images = :images, sizes = :sizes, colors = :colors 
                    WHERE id = :id";
        }

        $stmt = $pdo->prepare($sql);
        $stmt->execute($record);

        echo json_encode([
            'success' => true,
            'id' => $method === 'POST' ? $pdo->lastInsertId() : $record['id']
        ]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Erreur DB: " . $e->getMessage()]);
    }
}

function handleDelete($pdo) {
    if (!isset($_GET['id'])) {
        http_response_code(400);
        die(json_encode(["error" => "ID manquant"]));
    }

    try {
        $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
        $stmt->execute([(int)$_GET['id']]);
        echo json_encode(["success" => $stmt->rowCount() > 0]);
    } catch (PDOException $e) {
        http_response_code(500);
        echo json_encode(["error" => "Suppression impossible: " . $e->getMessage()]);
    }
}