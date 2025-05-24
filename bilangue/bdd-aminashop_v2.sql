-- phpMyAdmin SQL Dump
-- Version based on your previous one
-- Hôte : 127.0.0.1:3306
-- Généré le : Sam. 03 Mai 2025 (heure indicative)
-- Version du serveur : 8.0.31 (ou supérieur recommandé pour JSON)
-- Version de PHP : 8.2.0

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00"; -- Ou configurez votre fuseau horaire ex: '+01:00'

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de données : `aminashopdz_v2` (Nouveau nom suggéré pour éviter conflits)
--
DROP DATABASE IF EXISTS `aminashopdz_v2`;
CREATE DATABASE IF NOT EXISTS `aminashopdz_v2` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `aminashopdz_v2`;

-- --------------------------------------------------------

--
-- Structure de la table `categories`
-- Engine: InnoDB, Traductions, Timestamps
--
DROP TABLE IF EXISTS `categories`;
CREATE TABLE IF NOT EXISTS `categories` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT 'Nom catégorie (Français par défaut)',
  `name_ar` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nom catégorie (Arabe)',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_category_name` (`name`),
  KEY `idx_category_name_ar` (`name_ar`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `products`
-- Engine: InnoDB, Traductions, JSON pour listes, Timestamps, Clé étrangère
--
DROP TABLE IF EXISTS `products`;
CREATE TABLE IF NOT EXISTS `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL COMMENT 'Nom produit (Français par défaut)',
  `name_ar` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci DEFAULT NULL COMMENT 'Nom produit (Arabe)',
  `description` text COMMENT 'Description (Français par défaut)',
  `description_ar` text CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci COMMENT 'Description (Arabe)',
  `price` decimal(10,2) NOT NULL,
  `stock` int NOT NULL DEFAULT '0',
  `category_id` int DEFAULT NULL,
  `images` json DEFAULT NULL COMMENT 'Liste des URLs des images',
  `sizes` json DEFAULT NULL COMMENT 'Liste des tailles disponibles',
  `colors` json DEFAULT NULL COMMENT 'Liste des couleurs disponibles (noms ou codes)',
  `promotion` tinyint(1) NOT NULL DEFAULT '0',
  `new` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'Marqueur "Nouveau produit"',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_product_category_id` (`category_id`),
  KEY `idx_product_name_ar` (`name_ar`),
  CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `orders`
-- Engine: InnoDB, Statut ENUM, Champs infos client étendus, Total, Timestamps
--
DROP TABLE IF EXISTS `orders`;
CREATE TABLE IF NOT EXISTS `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL COMMENT 'Optionnel: ID utilisateur si connecté',
  `name` varchar(255) NOT NULL COMMENT 'Nom complet du client',
  `address` varchar(255) NOT NULL COMMENT 'Adresse de livraison',
  `wilaya` varchar(100) NOT NULL COMMENT 'Wilaya de livraison',
  `email_or_whatsapp` varchar(100) NOT NULL COMMENT 'Contact principal (Email ou WhatsApp)',
  `phone` varchar(30) NOT NULL COMMENT 'Numéro de téléphone',
  `total_price` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT 'Prix total de la commande',
  `status` enum('pending','paid','shipped','cancelled') NOT NULL DEFAULT 'pending' COMMENT 'Statut de la commande',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_order_user_id` (`user_id`),
  KEY `idx_order_status` (`status`),
  KEY `idx_order_created_at` (`created_at`)
  -- Note: user_id n'a pas de clé étrangère vers `users` car `users` est en MyISAM et les clients peuvent être invités.
  -- Si `users` passe en InnoDB et que vous gérez les comptes clients, ajoutez une clé étrangère ici.
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `order_items`
-- Engine: InnoDB, Clés étrangères fortes
--
DROP TABLE IF EXISTS `order_items`;
CREATE TABLE IF NOT EXISTS `order_items` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` int NOT NULL,
  `product_id` int NOT NULL,
  `quantity` int NOT NULL,
  `price` decimal(10,2) NOT NULL COMMENT 'Prix unitaire au moment de la commande',
  `size` varchar(50) DEFAULT NULL,
  `color` varchar(50) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_orderitem_order_id` (`order_id`),
  KEY `idx_orderitem_product_id` (`product_id`),
  CONSTRAINT `fk_orderitem_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_orderitem_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE -- Empêche suppression produit si dans une commande
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Structure de la table `users`
-- Engine: InnoDB (Recommandé), Rôle Admin/Customer
--
DROP TABLE IF EXISTS `users`;
CREATE TABLE IF NOT EXISTS `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `username` varchar(100) NOT NULL COMMENT 'Nom utilisateur (unique)',
  `password_hash` varchar(255) NOT NULL COMMENT 'Mot de passe hashé (bcrypt recommandé)',
  `role` enum('admin','customer') NOT NULL DEFAULT 'customer',
  `email` varchar(100) DEFAULT NULL COMMENT 'Optionnel: Email utilisateur',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_username` (`username`),
  UNIQUE KEY `uq_user_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Example Admin User (change password!)
-- Assurez-vous d'utiliser un hash bcrypt généré par PHP (password_hash())
-- Cet exemple de hash est juste un placeholder invalide
-- INSERT INTO `users` (`username`, `password_hash`, `role`, `email`) VALUES ('admin', '$2y$10$...', 'admin', 'admin@aminashop.dz');

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;