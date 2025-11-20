# 🧪 Guide de Test - Recherche d'Émissions

Ce guide explique comment tester les corrections apportées à la fonctionnalité de recherche d'émissions.

---

## 📋 Table des Matières

1. [Tests Disponibles](#tests-disponibles)
2. [Test via Interface Web](#test-via-interface-web)
3. [Test via Script PHP](#test-via-script-php)
4. [Test via Requêtes SQL](#test-via-requêtes-sql)
5. [Test via API REST](#test-via-api-rest)
6. [Résultats Attendus](#résultats-attendus)
7. [Dépannage](#dépannage)

---

## 🎯 Tests Disponibles

### 1. Interface Web Interactive
**Fichier** : `test_emissions_search.html`
- ✅ Interface utilisateur complète
- ✅ Recherche en temps réel
- ✅ Affichage des résultats
- ✅ Pagination

### 2. Script PHP de Test
**Fichier** : `test_emissions_controller.php`
- ✅ Tests automatisés
- ✅ Vérification des réponses API
- ✅ Affichage des résultats détaillés

### 3. Requêtes SQL
**Fichier** : `test_search_queries.sql`
- ✅ Tests directs en base de données
- ✅ Vérification de la logique SQL
- ✅ Tests de performance

---

## 🌐 Test via Interface Web

### Étape 1 : Ouvrir la Page de Test

```bash
# Ouvrir dans un navigateur
http://localhost/vercel/sandbox/test_emissions_search.html
```

### Étape 2 : Tester Différentes Recherches

#### Test 1 : Recherche par Numéro
1. Cliquer sur le bouton "N°1"
2. Vérifier que les émissions numéro 1 s'affichent
3. ✅ **Résultat attendu** : Émissions avec `numero_emission = 1`

#### Test 2 : Recherche par Nom d'Invité
1. Cliquer sur le bouton "Mohamed"
2. Vérifier que les émissions avec Mohamed comme invité s'affichent
3. ✅ **Résultat attendu** : Émissions où Mohamed est invité (artiste ou externe)

#### Test 3 : Recherche par Titre
1. Cliquer sur le bouton "chaabi"
2. Vérifier que les émissions avec "chaabi" dans le titre s'affichent
3. ✅ **Résultat attendu** : Émissions contenant "chaabi" dans le titre ou la description

#### Test 4 : Recherche Personnalisée
1. Taper un terme dans la barre de recherche
2. Attendre 300ms (debounce)
3. Vérifier les résultats

### Étape 3 : Vérifier la Pagination

1. Faire une recherche qui retourne plus de 10 résultats
2. Vérifier que la pagination s'affiche
3. Cliquer sur "Suivant" ou un numéro de page
4. ✅ **Résultat attendu** : Les résultats changent sans recharger la page

---

## 🐘 Test via Script PHP

### Étape 1 : Exécuter le Script

```bash
# En ligne de commande
php test_emissions_controller.php

# Ou via navigateur
http://localhost/vercel/sandbox/test_emissions_controller.php
```

### Étape 2 : Analyser les Résultats

Le script exécute 5 tests automatiques :

```
TEST 1: Recherche par numéro d'émission
TEST 2: Recherche par nom d'invité (artiste)
TEST 3: Recherche par titre
TEST 4: Recherche par animateur
TEST 5: Recherche vide (toutes les émissions)
```

### Étape 3 : Vérifier les Codes de Réponse

- ✅ **200** : Succès
- ❌ **400** : Erreur de requête
- ❌ **500** : Erreur serveur

### Exemple de Sortie Attendue

```
=== TEST EMISSIONS CONTROLLER - RECHERCHE ===

============================================================
TEST 1: Recherche par numéro d'émission
============================================================
URL: http://localhost/chaabi-heritage-hub/test/api/emissions?search=1&page=1&limit=10
Code HTTP: 200
✅ Succès
Total d'émissions trouvées: 5
Page: 1
Limite: 10
Total de pages: 1

Émissions retournées: 5

  Émission #1:
    ID: 1
    Titre: Émission Chaabi N°1
    Numéro: 1
    Animateur: Ahmed
    Invités: Mohamed, Fatima
```

---

## 🗄️ Test via Requêtes SQL

### Étape 1 : Ouvrir le Fichier SQL

```bash
# Ouvrir avec un éditeur SQL ou phpMyAdmin
test_search_queries.sql
```

### Étape 2 : Exécuter les Requêtes

#### Test 1 : Recherche par Titre
```sql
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
```

#### Test 2 : Recherche par Numéro
```sql
-- Remplacer '%chaabi%' par '%1%' dans la requête ci-dessus
```

#### Test 3 : Recherche par Invité
```sql
-- Remplacer '%chaabi%' par '%Mohamed%' dans la requête ci-dessus
```

### Étape 3 : Vérifier les Résultats

- ✅ Pas de doublons (grâce à DISTINCT)
- ✅ Résultats pertinents
- ✅ Tri par date (plus récents en premier)

---

## 🔌 Test via API REST

### Avec cURL

#### Test 1 : Recherche par Numéro
```bash
curl -X GET "http://localhost/chaabi-heritage-hub/test/api/emissions?search=1&page=1&limit=10"
```

#### Test 2 : Recherche par Invité
```bash
curl -X GET "http://localhost/chaabi-heritage-hub/test/api/emissions?search=Mohamed&page=1&limit=10"
```

#### Test 3 : Recherche par Titre
```bash
curl -X GET "http://localhost/chaabi-heritage-hub/test/api/emissions?search=chaabi&page=1&limit=10"
```

### Avec Postman

1. **Créer une nouvelle requête GET**
2. **URL** : `http://localhost/chaabi-heritage-hub/test/api/emissions`
3. **Paramètres** :
   - `search` : terme de recherche
   - `page` : numéro de page (défaut: 1)
   - `limit` : nombre de résultats (défaut: 10)

### Avec JavaScript (Fetch)

```javascript
// Test de recherche
async function testSearch(term) {
    const response = await fetch(
        `http://localhost/chaabi-heritage-hub/test/api/emissions?search=${encodeURIComponent(term)}&page=1&limit=10`
    );
    const data = await response.json();
    console.log('Résultats:', data);
}

// Exemples
testSearch('1');        // Recherche par numéro
testSearch('Mohamed');  // Recherche par invité
testSearch('chaabi');   // Recherche par titre
```

---

## ✅ Résultats Attendus

### Structure de la Réponse JSON

```json
{
    "success": true,
    "total": 25,
    "page": 1,
    "limit": 10,
    "total_pages": 3,
    "data": [
        {
            "id": 1,
            "numero_emission": "1",
            "titre": "Émission Chaabi N°1",
            "description": "Description de l'émission",
            "image": "emission1.jpg",
            "audio": "emission1.mp3",
            "categorie_id": 1,
            "categorie_nom": "Chaabi",
            "animateur_id": 1,
            "animateur_nom": "Ahmed",
            "date_emission": "2025-01-15",
            "views": 150,
            "likes": 25,
            "total_commentaires": 5,
            "premier_invite": "Mohamed",
            "invites": [
                {
                    "id": 1,
                    "emission_id": 1,
                    "artiste_id": 1,
                    "nom_invite": "Mohamed",
                    "image_invite": "mohamed.jpg",
                    "bio_invite": "Artiste chaabi",
                    "ordre": 1
                }
            ]
        }
    ]
}
```

### Cas de Test et Résultats

| Test | Terme | Résultat Attendu |
|------|-------|------------------|
| Numéro | "1" | Émissions avec `numero_emission` contenant "1" |
| Numéro | "N°1" | Émissions avec `numero_emission` contenant "1" |
| Invité | "Mohamed" | Émissions où Mohamed est invité |
| Titre | "chaabi" | Émissions avec "chaabi" dans le titre |
| Animateur | "Ahmed" | Émissions animées par Ahmed |
| Vide | "" | Toutes les émissions (page 1) |

---

## 🔧 Dépannage

### Problème 1 : Aucun Résultat

**Symptôme** : La recherche retourne 0 résultat

**Solutions** :
1. Vérifier que les données existent en base
   ```sql
   SELECT COUNT(*) FROM emissions;
   SELECT COUNT(*) FROM emission_invites;
   SELECT COUNT(*) FROM artistes;
   ```

2. Vérifier les jointures
   ```sql
   -- Tester la requête SQL directement
   -- Voir test_search_queries.sql
   ```

3. Vérifier les logs PHP
   ```bash
   tail -f /var/log/apache2/error.log
   # ou
   tail -f /var/log/php/error.log
   ```

### Problème 2 : Doublons dans les Résultats

**Symptôme** : La même émission apparaît plusieurs fois

**Solution** : Vérifier que `DISTINCT` est bien présent dans la requête SQL

```php
// Dans EmissionsController.php
$data_query = "SELECT DISTINCT e.*, ...
```

### Problème 3 : Erreur 500

**Symptôme** : Erreur serveur 500

**Solutions** :
1. Vérifier la syntaxe SQL
2. Vérifier les logs d'erreur
3. Tester la requête SQL directement en base

```bash
# Activer les erreurs PHP
error_reporting(E_ALL);
ini_set('display_errors', 1);
```

### Problème 4 : Recherche Lente

**Symptôme** : La recherche prend plus de 2 secondes

**Solutions** :
1. Ajouter des index sur les colonnes de recherche
   ```sql
   CREATE INDEX idx_emissions_titre ON emissions(titre);
   CREATE INDEX idx_emissions_numero ON emissions(numero_emission);
   CREATE INDEX idx_artistes_nom ON artistes(nom);
   CREATE INDEX idx_emission_invites_externe_nom ON emission_invites(invite_externe_nom);
   ```

2. Vérifier le nombre de résultats
   ```sql
   -- Compter les résultats
   SELECT COUNT(DISTINCT e.id) FROM emissions e ...
   ```

3. Optimiser la requête avec EXPLAIN
   ```sql
   EXPLAIN SELECT DISTINCT e.* FROM emissions e ...
   ```

### Problème 5 : Pagination Incorrecte

**Symptôme** : Les pages ne s'affichent pas correctement

**Solutions** :
1. Vérifier le calcul du total de pages
   ```php
   'total_pages' => ceil($total_count / $limit)
   ```

2. Vérifier l'offset
   ```php
   $offset = ($page - 1) * $limit;
   ```

3. Vérifier les paramètres GET
   ```javascript
   console.log('Page:', page, 'Limit:', limit);
   ```

---

## 📊 Checklist de Test

Avant de considérer les tests comme réussis, vérifier :

- [ ] ✅ Recherche par numéro d'émission fonctionne
- [ ] ✅ Recherche par nom d'invité (artiste) fonctionne
- [ ] ✅ Recherche par nom d'invité externe fonctionne
- [ ] ✅ Recherche par titre fonctionne
- [ ] ✅ Recherche par animateur fonctionne
- [ ] ✅ Recherche par description fonctionne
- [ ] ✅ Pas de doublons dans les résultats
- [ ] ✅ Pagination fonctionne correctement
- [ ] ✅ Comptage total correct
- [ ] ✅ Tri par date fonctionne
- [ ] ✅ Performance acceptable (< 2s)
- [ ] ✅ Pas d'erreur dans les logs
- [ ] ✅ Interface utilisateur réactive
- [ ] ✅ Recherche vide retourne toutes les émissions

---

## 📞 Support

En cas de problème persistant :

1. Consulter `CORRECTIONS_RECHERCHE_EMISSIONS.md`
2. Consulter `RESUME_CORRECTIONS.md`
3. Vérifier les logs d'erreur
4. Tester les requêtes SQL directement
5. Contacter le support technique

---

**Dernière mise à jour** : 20 novembre 2025  
**Version** : 1.0
