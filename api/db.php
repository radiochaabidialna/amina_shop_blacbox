<?php
// api/db.php

// --- Configuration Base de Données ---
// !! IMPORTANT: Remplacez par vos vraies informations !!
// !! Pour la production, utilisez des variables d'environnement ou un fichier config sécurisé !!
$db_host = 'localhost'; // ou 'localhost' 127.0.0.1
$db_port = '3306';     // Port par défaut de MySQL
$db_name = 'aminashopdz_v2'; // Le nom de votre nouvelle base de données
$db_user = 'root';     // Votre nom d'utilisateur DB (root n'est pas recommandé en prod)
$db_pass = 'root';         // Votre mot de passe DB (vide par défaut avec WAMP/XAMPP souvent)
$db_charset = 'utf8mb4';

// --- Options PDO ---
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION, // Lance des exceptions en cas d'erreur SQL
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,     // Récupère les résultats en tableau associatif
    PDO::ATTR_EMULATE_PREPARES   => false,                // Utilise les vraies requêtes préparées
];

// --- Data Source Name (DSN) ---
$dsn = "mysql:host=$db_host;port=$db_port;dbname=$db_name;charset=$db_charset";

// --- Connexion PDO ---
try {
     $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (\PDOException $e) {
     // En production, logguez l'erreur et affichez un message générique
     error_log("Database Connection Error: " . $e->getMessage());
     http_response_code(500); // Internal Server Error
     header('Content-Type: application/json');
     echo json_encode(['success' => false, 'error' => 'Database connection failed.']);
     exit; // Arrête l'exécution du script
}

// La variable $pdo est maintenant disponible pour les scripts qui incluent ce fichier.
?>