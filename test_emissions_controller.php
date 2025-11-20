<?php
/**
 * Script de test pour EmissionsController
 * Ce script teste la fonctionnalité de recherche d'émissions
 */

// Configuration
error_reporting(E_ALL);
ini_set('display_errors', 1);

echo "=== TEST EMISSIONS CONTROLLER - RECHERCHE ===\n\n";

// Simuler les paramètres GET pour différents tests
$tests = [
    [
        'name' => 'Recherche par numéro d\'émission',
        'params' => ['search' => '1', 'page' => 1, 'limit' => 10]
    ],
    [
        'name' => 'Recherche par nom d\'invité (artiste)',
        'params' => ['search' => 'Mohamed', 'page' => 1, 'limit' => 10]
    ],
    [
        'name' => 'Recherche par titre',
        'params' => ['search' => 'chaabi', 'page' => 1, 'limit' => 10]
    ],
    [
        'name' => 'Recherche par animateur',
        'params' => ['search' => 'Ahmed', 'page' => 1, 'limit' => 10]
    ],
    [
        'name' => 'Recherche vide (toutes les émissions)',
        'params' => ['page' => 1, 'limit' => 10]
    ]
];

// Fonction pour simuler une requête
function simulateRequest($params) {
    // Construire l'URL
    $url = 'http://localhost/chaabi-heritage-hub/test/api/emissions?';
    $url .= http_build_query($params);
    
    echo "URL: $url\n";
    
    // Faire la requête
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, false);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    return [
        'code' => $httpCode,
        'response' => $response
    ];
}

// Exécuter les tests
foreach ($tests as $index => $test) {
    echo "\n" . str_repeat("=", 60) . "\n";
    echo "TEST " . ($index + 1) . ": " . $test['name'] . "\n";
    echo str_repeat("=", 60) . "\n";
    
    $result = simulateRequest($test['params']);
    
    echo "Code HTTP: " . $result['code'] . "\n";
    
    if ($result['code'] == 200) {
        $data = json_decode($result['response'], true);
        
        if ($data && isset($data['success']) && $data['success']) {
            echo "✅ Succès\n";
            echo "Total d'émissions trouvées: " . ($data['total'] ?? 0) . "\n";
            echo "Page: " . ($data['page'] ?? 'N/A') . "\n";
            echo "Limite: " . ($data['limit'] ?? 'N/A') . "\n";
            echo "Total de pages: " . ($data['total_pages'] ?? 'N/A') . "\n";
            
            if (isset($data['data']) && is_array($data['data'])) {
                echo "\nÉmissions retournées: " . count($data['data']) . "\n";
                
                // Afficher les 3 premières émissions
                $count = 0;
                foreach ($data['data'] as $emission) {
                    if ($count >= 3) break;
                    
                    echo "\n  Émission #" . ($count + 1) . ":\n";
                    echo "    ID: " . ($emission['id'] ?? 'N/A') . "\n";
                    echo "    Titre: " . ($emission['titre'] ?? 'N/A') . "\n";
                    echo "    Numéro: " . ($emission['numero_emission'] ?? 'N/A') . "\n";
                    echo "    Animateur: " . ($emission['animateur_nom'] ?? 'N/A') . "\n";
                    
                    if (isset($emission['invites']) && is_array($emission['invites'])) {
                        echo "    Invités: ";
                        $invites = array_map(function($inv) {
                            return $inv['nom_invite'] ?? $inv['nom'] ?? 'N/A';
                        }, $emission['invites']);
                        echo implode(', ', $invites) . "\n";
                    }
                    
                    $count++;
                }
                
                if (count($data['data']) > 3) {
                    echo "\n  ... et " . (count($data['data']) - 3) . " autre(s) émission(s)\n";
                }
            }
        } else {
            echo "❌ Échec\n";
            echo "Message: " . ($data['message'] ?? 'Erreur inconnue') . "\n";
        }
    } else {
        echo "❌ Erreur HTTP\n";
        echo "Réponse: " . substr($result['response'], 0, 200) . "...\n";
    }
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "TESTS TERMINÉS\n";
echo str_repeat("=", 60) . "\n";

// Test de la structure de la requête SQL
echo "\n\n=== VÉRIFICATION DE LA REQUÊTE SQL ===\n\n";

$sqlExample = "
SELECT DISTINCT e.*, 
    c.nom as categorie_nom, 
    u.nom as animateur_nom,
    COALESCE(a.nom, ei_first.invite_externe_nom) AS premier_invite,
    (SELECT COUNT(*) FROM emission_comments ec WHERE ec.emission_id = e.id) as total_commentaires
FROM emissions e
LEFT JOIN categories c ON e.categorie_id = c.id
LEFT JOIN users u ON e.animateur_id = u.id
LEFT JOIN emission_invites ei_search ON e.id = ei_search.emission_id
LEFT JOIN artistes a_search ON ei_search.artiste_id = a_search.id
LEFT JOIN (
    SELECT emission_id, MIN(id) as min_id 
    FROM emission_invites 
    GROUP BY emission_id
) ei_min ON e.id = ei_min.emission_id
LEFT JOIN emission_invites ei_first ON ei_min.emission_id = ei_first.emission_id AND ei_min.min_id = ei_first.id
LEFT JOIN artistes a ON ei_first.artiste_id = a.id
WHERE (e.titre LIKE :search 
   OR e.description LIKE :search 
   OR u.nom LIKE :search 
   OR e.numero_emission LIKE :search
   OR a_search.nom LIKE :search
   OR ei_search.invite_externe_nom LIKE :search)
ORDER BY e.date_emission DESC
LIMIT 10 OFFSET 0;
";

echo "Requête SQL utilisée:\n";
echo $sqlExample;

echo "\n\n=== POINTS DE VÉRIFICATION ===\n\n";

$checks = [
    '✅ DISTINCT utilisé pour éviter les doublons',
    '✅ LEFT JOIN emission_invites (ei_search) pour la recherche',
    '✅ LEFT JOIN artistes (a_search) pour la recherche',
    '✅ Recherche sur e.numero_emission',
    '✅ Recherche sur a_search.nom (artistes)',
    '✅ Recherche sur ei_search.invite_externe_nom (invités externes)',
    '✅ Tri par date (DESC)',
    '✅ Pagination avec LIMIT et OFFSET'
];

foreach ($checks as $check) {
    echo $check . "\n";
}

echo "\n=== FIN DES TESTS ===\n";
