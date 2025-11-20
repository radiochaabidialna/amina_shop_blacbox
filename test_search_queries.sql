-- Script de test pour la recherche d'émissions
-- Ce fichier contient des exemples de requêtes SQL pour tester la fonctionnalité de recherche

-- ============================================
-- 1. TEST : Recherche par titre d'émission
-- ============================================
SELECT DISTINCT e.id, e.titre, e.numero_emission, e.description
FROM emissions e
LEFT JOIN users u ON e.animateur_id = u.id
LEFT JOIN emission_invites ei_search ON e.id = ei_search.emission_id
LEFT JOIN artistes a_search ON ei_search.artiste_id = a_search.id
WHERE (e.titre LIKE '%chaabi%' 
   OR e.description LIKE '%chaabi%' 
   OR u.nom LIKE '%chaabi%' 
   OR e.numero_emission LIKE '%chaabi%'
   OR a_search.nom LIKE '%chaabi%'
   OR ei_search.invite_externe_nom LIKE '%chaabi%')
ORDER BY e.date_emission DESC
LIMIT 10;

-- ============================================
-- 2. TEST : Recherche par numéro d'émission
-- ============================================
SELECT DISTINCT e.id, e.titre, e.numero_emission, e.description
FROM emissions e
LEFT JOIN users u ON e.animateur_id = u.id
LEFT JOIN emission_invites ei_search ON e.id = ei_search.emission_id
LEFT JOIN artistes a_search ON ei_search.artiste_id = a_search.id
WHERE (e.titre LIKE '%1%' 
   OR e.description LIKE '%1%' 
   OR u.nom LIKE '%1%' 
   OR e.numero_emission LIKE '%1%'
   OR a_search.nom LIKE '%1%'
   OR ei_search.invite_externe_nom LIKE '%1%')
ORDER BY e.date_emission DESC
LIMIT 10;

-- ============================================
-- 3. TEST : Recherche par nom d'artiste invité
-- ============================================
SELECT DISTINCT e.id, e.titre, e.numero_emission, a_search.nom as artiste_nom
FROM emissions e
LEFT JOIN users u ON e.animateur_id = u.id
LEFT JOIN emission_invites ei_search ON e.id = ei_search.emission_id
LEFT JOIN artistes a_search ON ei_search.artiste_id = a_search.id
WHERE (e.titre LIKE '%Mohamed%' 
   OR e.description LIKE '%Mohamed%' 
   OR u.nom LIKE '%Mohamed%' 
   OR e.numero_emission LIKE '%Mohamed%'
   OR a_search.nom LIKE '%Mohamed%'
   OR ei_search.invite_externe_nom LIKE '%Mohamed%')
ORDER BY e.date_emission DESC
LIMIT 10;

-- ============================================
-- 4. TEST : Recherche par nom d'invité externe
-- ============================================
SELECT DISTINCT e.id, e.titre, e.numero_emission, ei_search.invite_externe_nom
FROM emissions e
LEFT JOIN users u ON e.animateur_id = u.id
LEFT JOIN emission_invites ei_search ON e.id = ei_search.emission_id
LEFT JOIN artistes a_search ON ei_search.artiste_id = a_search.id
WHERE (e.titre LIKE '%Jean%' 
   OR e.description LIKE '%Jean%' 
   OR u.nom LIKE '%Jean%' 
   OR e.numero_emission LIKE '%Jean%'
   OR a_search.nom LIKE '%Jean%'
   OR ei_search.invite_externe_nom LIKE '%Jean%')
ORDER BY e.date_emission DESC
LIMIT 10;

-- ============================================
-- 5. TEST : Recherche par nom d'animateur
-- ============================================
SELECT DISTINCT e.id, e.titre, e.numero_emission, u.nom as animateur_nom
FROM emissions e
LEFT JOIN users u ON e.animateur_id = u.id
LEFT JOIN emission_invites ei_search ON e.id = ei_search.emission_id
LEFT JOIN artistes a_search ON ei_search.artiste_id = a_search.id
WHERE (e.titre LIKE '%Ahmed%' 
   OR e.description LIKE '%Ahmed%' 
   OR u.nom LIKE '%Ahmed%' 
   OR e.numero_emission LIKE '%Ahmed%'
   OR a_search.nom LIKE '%Ahmed%'
   OR ei_search.invite_externe_nom LIKE '%Ahmed%')
ORDER BY e.date_emission DESC
LIMIT 10;

-- ============================================
-- 6. TEST : Comptage avec recherche
-- ============================================
SELECT COUNT(DISTINCT e.id) AS total_count
FROM emissions e
LEFT JOIN users u ON e.animateur_id = u.id
LEFT JOIN emission_invites ei_search ON e.id = ei_search.emission_id
LEFT JOIN artistes a_search ON ei_search.artiste_id = a_search.id
WHERE (e.titre LIKE '%test%' 
   OR e.description LIKE '%test%' 
   OR u.nom LIKE '%test%' 
   OR e.numero_emission LIKE '%test%'
   OR a_search.nom LIKE '%test%'
   OR ei_search.invite_externe_nom LIKE '%test%');

-- ============================================
-- 7. TEST : Vérifier les doublons (sans DISTINCT)
-- ============================================
-- Cette requête devrait montrer des doublons si une émission a plusieurs invités
SELECT e.id, e.titre, e.numero_emission, 
       a_search.nom as artiste_nom,
       ei_search.invite_externe_nom
FROM emissions e
LEFT JOIN users u ON e.animateur_id = u.id
LEFT JOIN emission_invites ei_search ON e.id = ei_search.emission_id
LEFT JOIN artistes a_search ON ei_search.artiste_id = a_search.id
WHERE (e.titre LIKE '%test%' 
   OR e.description LIKE '%test%' 
   OR u.nom LIKE '%test%' 
   OR e.numero_emission LIKE '%test%'
   OR a_search.nom LIKE '%test%'
   OR ei_search.invite_externe_nom LIKE '%test%')
ORDER BY e.id, e.date_emission DESC;

-- ============================================
-- 8. TEST : Requête complète avec tous les champs
-- ============================================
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
WHERE (e.titre LIKE '%test%' 
   OR e.description LIKE '%test%' 
   OR u.nom LIKE '%test%' 
   OR e.numero_emission LIKE '%test%'
   OR a_search.nom LIKE '%test%'
   OR ei_search.invite_externe_nom LIKE '%test%')
ORDER BY e.date_emission DESC
LIMIT 10 OFFSET 0;

-- ============================================
-- 9. TEST : Vérifier la structure des tables
-- ============================================
-- Vérifier que les tables existent et ont les bonnes colonnes
DESCRIBE emissions;
DESCRIBE emission_invites;
DESCRIBE artistes;
DESCRIBE users;
DESCRIBE categories;

-- ============================================
-- 10. TEST : Statistiques sur les invités
-- ============================================
-- Compter combien d'émissions ont des invités artistes vs externes
SELECT 
    COUNT(DISTINCT CASE WHEN ei.artiste_id IS NOT NULL THEN e.id END) as emissions_avec_artistes,
    COUNT(DISTINCT CASE WHEN ei.invite_externe_nom IS NOT NULL THEN e.id END) as emissions_avec_externes,
    COUNT(DISTINCT e.id) as total_emissions
FROM emissions e
LEFT JOIN emission_invites ei ON e.id = ei.emission_id;
