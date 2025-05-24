<?php
header("Content-Type: application/json; charset=UTF-8");
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Configuration de la base de données
$servername = "localhost";
$username = "root";
$password = "root";
$dbname = "aminashopdz";

// Connexion MySQL avec gestion d'erreur
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    http_response_code(500);
    echo json_encode([
        "status" => "error",
        "message" => "Échec de connexion à la base de données",
        "details" => $conn->connect_error
    ]);
    exit();
}

// Fonction helper pour les réponses JSON
function sendResponse($status, $data = null, $message = "") {
    http_response_code($status === "success" ? 200 : 400);
    echo json_encode([
        "status" => $status,
        "data" => $data,
        "message" => $message
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

// Traitement des requêtes
try {
    switch ($_SERVER['REQUEST_METHOD']) {
        case 'GET':
            if (isset($_GET['id'])) {
                // Récupérer un produit spécifique
                $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, [
                    'options' => ['min_range' => 1]
                ]);
                
                if (!$id) {
                    sendResponse("error", null, "ID de produit invalide");
                }

                $stmt = $conn->prepare("
                    SELECT p.*, c.name as category_name 
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id 
                    WHERE p.id = ?
                ");
                $stmt->bind_param("i", $id);
                $stmt->execute();
                $result = $stmt->get_result();

                if ($result->num_rows === 0) {
                    sendResponse("error", null, "Produit non trouvé");
                }

                $product = $result->fetch_assoc();
                $product['images'] = json_decode($product['images'], true);
                $product['sizes'] = json_decode($product['sizes'], true);
                $product['colors'] = json_decode($product['colors'], true);

                sendResponse("success", $product);
            } else {
                // Récupérer tous les produits
                $result = $conn->query("
                    SELECT p.*, c.name as category_name 
                    FROM products p 
                    LEFT JOIN categories c ON p.category_id = c.id
                ");

                $products = [];
                while ($row = $result->fetch_assoc()) {
                    $row['images'] = json_decode($row['images'], true);
                    $row['sizes'] = json_decode($row['sizes'], true);
                    $row['colors'] = json_decode($row['colors'], true);
                    $products[] = $row;
                }

                sendResponse("success", $products);
            }
            break;

        case 'POST':
            // Créer un nouveau produit
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (json_last_error() !== JSON_ERROR_NONE) {
                sendResponse("error", null, "Données JSON invalides");
            }

            // Validation des données
            $requiredFields = ['name', 'price', 'category_id', 'stock'];
            foreach ($requiredFields as $field) {
                if (!isset($data[$field])) {
                    sendResponse("error", null, "Champ manquant: $field");
                }
            }

            $conn->begin_transaction();

            try {
                $stmt = $conn->prepare("
                    INSERT INTO products (
                        name, description, price, category_id, 
                        stock, promotion, new, images, sizes, colors
                    ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
                ");

                $stmt->bind_param(
                    "ssdiiiisss",
                    $data['name'],
                    $data['description'] ?? '',
                    $data['price'],
                    $data['category_id'],
                    $data['stock'],
                    $data['promotion'] ?? 0,
                    $data['new'] ?? 0,
                    json_encode($data['images'] ?? []),
                    json_encode($data['sizes'] ?? []),
                    json_encode($data['colors'] ?? [])
                );

                if (!$stmt->execute()) {
                    throw new Exception("Erreur d'exécution SQL");
                }

                $conn->commit();
                sendResponse("success", ["id" => $stmt->insert_id], "Produit créé");

            } catch (Exception $e) {
                $conn->rollback();
                sendResponse("error", null, "Échec de la création du produit");
            }
            break;

        case 'PUT':
            // Mettre à jour un produit
            $data = json_decode(file_get_contents('php://input'), true);
            
            if (!isset($data['id'])) {
                sendResponse("error", null, "ID de produit manquant");
            }

            $id = filter_var($data['id'], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1]
            ]);

            if (!$id) {
                sendResponse("error", null, "ID de produit invalide");
            }

            $conn->begin_transaction();

            try {
                $stmt = $conn->prepare("
                    UPDATE products SET 
                        name = ?, 
                        description = ?, 
                        price = ?, 
                        category_id = ?, 
                        stock = ?, 
                        promotion = ?, 
                        new = ?, 
                        images = ?, 
                        sizes = ?, 
                        colors = ? 
                    WHERE id = ?
                ");

                $stmt->bind_param(
                    "ssdiiiisssi",
                    $data['name'],
                    $data['description'] ?? '',
                    $data['price'],
                    $data['category_id'],
                    $data['stock'],
                    $data['promotion'] ?? 0,
                    $data['new'] ?? 0,
                    json_encode($data['images'] ?? []),
                    json_encode($data['sizes'] ?? []),
                    json_encode($data['colors'] ?? []),
                    $id
                );

                if (!$stmt->execute()) {
                    throw new Exception("Erreur d'exécution SQL");
                }

                $conn->commit();
                sendResponse("success", null, "Produit mis à jour");

            } catch (Exception $e) {
                $conn->rollback();
                sendResponse("error", null, "Échec de la mise à jour");
            }
            break;

        case 'DELETE':
            // Supprimer un produit
            if (!isset($_GET['id'])) {
                sendResponse("error", null, "ID de produit manquant");
            }

            $id = filter_var($_GET['id'], FILTER_VALIDATE_INT, [
                'options' => ['min_range' => 1]
            ]);

            if (!$id) {
                sendResponse("error", null, "ID de produit invalide");
            }

            $stmt = $conn->prepare("DELETE FROM products WHERE id = ?");
            $stmt->bind_param("i", $id);

            if ($stmt->execute()) {
                sendResponse("success", null, "Produit supprimé");
            } else {
                sendResponse("error", null, "Échec de la suppression");
            }
            break;

        default:
            http_response_code(405);
            sendResponse("error", null, "Méthode non autorisée");
            break;
    }

} catch (Exception $e) {
    error_log("API Error: " . $e->getMessage());
    sendResponse("error", null, "Erreur interne du serveur");
} finally {
    $conn->close();
}