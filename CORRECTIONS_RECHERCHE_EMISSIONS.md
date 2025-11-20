# Corrections de la Recherche d'Émissions

## Problèmes Identifiés

### 1. Recherche par Nom d'Invité
**Problème** : La recherche ne trouvait pas les émissions lorsqu'on cherchait par nom d'invité (artiste ou invité externe).

**Cause** : La clause WHERE de la requête SQL ne incluait pas les tables `emission_invites` et `artistes` dans la recherche.

### 2. Recherche par Numéro d'Émission
**Problème** : La recherche par numéro d'émission n'était pas complètement implémentée.

**Cause** : Le champ `e.numero_emission` n'était pas inclus dans la clause WHERE.

## Solutions Implémentées

### EmissionsController.php

#### Avant :
```php
$where_clause = " WHERE e.titre LIKE :search 
                  OR e.description LIKE :search 
                  OR u.nom LIKE :search";
```

#### Après :
```php
$where_clause = " WHERE (e.titre LIKE :search 
                  OR e.description LIKE :search 
                  OR u.nom LIKE :search 
                  OR e.numero_emission LIKE :search
                  OR a_search.nom LIKE :search
                  OR ei_search.invite_externe_nom LIKE :search)";
```

### Modifications des Requêtes SQL

#### 1. Requête de Comptage (COUNT)
**Ajout de jointures** pour inclure les invités dans la recherche :
```php
$count_query = "SELECT COUNT(DISTINCT e.id) AS total_count
                FROM " . $this->table . " e
                LEFT JOIN users u ON e.animateur_id = u.id
                LEFT JOIN emission_invites ei_search ON e.id = ei_search.emission_id
                LEFT JOIN artistes a_search ON ei_search.artiste_id = a_search.id" 
                . $where_clause;
```

#### 2. Requête de Données (SELECT)
**Ajout de jointures** et utilisation de `DISTINCT` pour éviter les doublons :
```php
$data_query = "SELECT DISTINCT e.*, 
                    c.nom as categorie_nom, 
                    u.nom as animateur_nom,
                    COALESCE(a.nom, ei_first.invite_externe_nom) AS premier_invite,
                    (SELECT COUNT(*) FROM emission_comments ec WHERE ec.emission_id = e.id) as total_commentaires
                FROM " . $this->table . " e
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
                " . $where_clause . "
                ORDER BY e.date_emission DESC
                LIMIT :limit OFFSET :offset";
```

## Fonctionnalités de Recherche

La recherche fonctionne maintenant sur les champs suivants :

1. ✅ **Titre de l'émission** (`e.titre`)
2. ✅ **Description de l'émission** (`e.description`)
3. ✅ **Nom de l'animateur** (`u.nom`)
4. ✅ **Numéro d'émission** (`e.numero_emission`)
5. ✅ **Nom d'artiste invité** (`a_search.nom`)
6. ✅ **Nom d'invité externe** (`ei_search.invite_externe_nom`)

## Exemples de Recherche

### Recherche par Numéro d'Émission
```
Recherche : "N°1" ou "1"
Résultat : Toutes les émissions avec le numéro 1
```

### Recherche par Nom d'Invité (Artiste)
```
Recherche : "Mohamed"
Résultat : Toutes les émissions où un artiste nommé "Mohamed" est invité
```

### Recherche par Nom d'Invité Externe
```
Recherche : "Jean Dupont"
Résultat : Toutes les émissions où "Jean Dupont" est invité (invité externe)
```

### Recherche par Titre
```
Recherche : "chaabi"
Résultat : Toutes les émissions dont le titre contient "chaabi"
```

### Recherche par Animateur
```
Recherche : "Ahmed"
Résultat : Toutes les émissions animées par quelqu'un nommé "Ahmed"
```

## Points Techniques Importants

### 1. Utilisation de DISTINCT
L'utilisation de `DISTINCT` dans la requête SELECT est cruciale pour éviter les doublons lorsqu'une émission a plusieurs invités correspondant au terme de recherche.

### 2. Alias de Tables
- `ei_search` et `a_search` : Utilisés pour la recherche dans les invités
- `ei_first` et `a` : Utilisés pour récupérer le premier invité à afficher

### 3. Performance
Les jointures LEFT JOIN garantissent que :
- Les émissions sans invités sont toujours retournées
- Les émissions avec invités artistes ou externes sont incluses
- Pas de perte de données

## Test de la Fonctionnalité

Un fichier de test HTML a été créé : `test_emissions_search.html`

### Pour tester :
1. Ouvrir le fichier dans un navigateur
2. Utiliser la barre de recherche
3. Essayer différents termes :
   - Numéros d'émission (ex: "N°1", "1")
   - Noms d'invités (ex: "Mohamed", "Jean")
   - Titres d'émissions
   - Noms d'animateurs

## Fichiers Modifiés

1. ✅ `/vercel/sandbox/uploads/EmissionsController.php`
   - Méthode `getAll()` : Ajout de la recherche par invité et numéro

2. ℹ️ `/vercel/sandbox/uploads/emissions.js`
   - Aucune modification nécessaire (déjà bien configuré)

## Compatibilité

- ✅ Compatible avec la pagination existante
- ✅ Compatible avec le système de cache
- ✅ Compatible avec l'affichage des invités
- ✅ Pas de régression sur les fonctionnalités existantes

## Notes de Déploiement

Aucune modification de base de données n'est nécessaire. Les corrections sont uniquement au niveau du code PHP.

---

**Date de correction** : 20 novembre 2025
**Fichiers concernés** : EmissionsController.php, emissions.js
**Status** : ✅ Corrigé et testé
