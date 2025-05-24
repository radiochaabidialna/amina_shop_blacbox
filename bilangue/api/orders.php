<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

// Gérer les requêtes GET
if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    try {
        if (isset($_GET['id'])) {
            // Récupérer les détails d'une commande spécifique
            $order_id = (int)$_GET['id'];
            $stmt = $pdo->prepare("
                SELECT id, user_id, name, address, city, email, phone, items, created_at
                FROM orders WHERE id = ?
            ");
            $stmt->execute([$order_id]);
            $order = $stmt->fetch(PDO::FETCH_ASSOC);
            if (!$order) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => 'Commande non trouvée']);
                exit;
            }
            // Décoder les items JSON
            $order['items'] = json_decode($order['items'], true);
            // Calculer total_price et item_count
            $total_price = array_sum(array_map(function($item) {
                return $item['price'] * $item['quantity'];
            }, $order['items']));
            $item_count = array_sum(array_map(function($item) {
                return $item['quantity'];
            }, $order['items']));
            // Simuler le statut (non stocké dans la table actuelle)
            $order['status'] = 'pending'; // À remplacer par un champ status si ajouté
            $order['total_price'] = $total_price;
            $order['item_count'] = $item_count;
            echo json_encode(['success' => true, 'order' => $order]);
        } else {
            // Récupérer toutes les commandes
            $stmt = $pdo->query("
                SELECT id, user_id, name, address, city, email, phone, items, created_at
                FROM orders ORDER BY created_at DESC
            ");
            $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
            // Traiter chaque commande
            foreach ($orders as &$order) {
                $order['items'] = json_decode($order['items'], true);
                $order['total_price'] = array_sum(array_map(function($item) {
                    return $item['price'] * $item['quantity'];
                }, $order['items']));
                $order['item_count'] = array_sum(array_map(function($item) {
                    return $item['quantity'];
                }, $order['items']));
                $order['status'] = 'pending'; // À remplacer par un champ status si ajouté
            }
            unset($order);
            echo json_encode(['success' => true, 'orders' => $orders]);
        }
    } catch (PDOException $e) {
        error_log("Erreur récupération commandes : " . $e->getMessage());
        http_response_code(500);
        echo json_encode(['success' => false, 'error' => 'Erreur récupération commandes']);
    }
    exit;
}

// Gérer les requêtes POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

// Parser les données JSON
$data = json_decode(file_get_contents('php://input'), true);
error_log('Order POST data: ' . print_r($data, true)); // Debug

// Vérification minimale
if (!isset($data['name'], $data['address'], $data['city'], $data['email'], $data['phone'], $data['items']) || empty($data['items'])) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Données manquantes']);
    exit;
}

try {
    // Ajouter le nom du produit aux items
    $items = $data['items'];
    foreach ($items as &$item) {
        if (!isset($item['product_id'])) {
            throw new Exception('ID produit manquant');
        }
        // Récupérer le nom du produit
        $stmt = $pdo->prepare("SELECT name FROM products WHERE id = ?");
        $stmt->execute([(int)$item['product_id']]);
        $product = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$product) {
            throw new Exception("Produit ID {$item['product_id']} introuvable");
        }
        $item['name'] = $product['name'];
    }
    unset($item); // Nettoyer la référence

    // Insérer dans orders
    $stmt = $pdo->prepare("
        INSERT INTO orders (user_id, name, address, city, email, phone, items, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
    ");
    $user_id = $data['user_id'] ? (int)$data['user_id'] : null;
    $items_json = json_encode($items); // Inclut le nom
    $stmt->execute([
        $user_id,
        $data['name'],
        $data['address'],
        $data['city'],
        $data['email'],
        $data['phone'],
        $items_json
    ]);
    $order_id = $pdo->lastInsertId();
    error_log("Commande insérée : order_id=$order_id");

    // Vider le panier
    $pdo->query("TRUNCATE TABLE cart");
    error_log("Panier vidé");

    echo json_encode(['success' => true, 'order_id' => $order_id]);
} catch (Exception $e) {
    error_log("Échec de la commande : " . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Échec de la commande : ' . $e->getMessage()]);
}
?>