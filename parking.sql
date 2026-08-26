-- ========================================================
-- Base de données : `parking`
-- Projet : Quick-Park (Supervision et Réservation de Parking)
-- Année : 2025/2026
-- ========================================================

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

-- Création de la base si elle n'existe pas
CREATE DATABASE IF NOT EXISTS `parking` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `parking`;

-- --------------------------------------------------------
-- Table `utilisateur`
-- --------------------------------------------------------
DROP TABLE IF EXISTS `message`;
DROP TABLE IF EXISTS `paiement`;
DROP TABLE IF EXISTS `point_fidelite`;
DROP TABLE IF EXISTS `vehicule`;
DROP TABLE IF EXISTS `reservation`;
DROP TABLE IF EXISTS `place_parking`;
DROP TABLE IF EXISTS `client`;
DROP TABLE IF EXISTS `administrateur`;
DROP TABLE IF EXISTS `utilisateur`;

CREATE TABLE `utilisateur` (
  `id_user` int(11) NOT NULL AUTO_INCREMENT,
  `nom` varchar(50) NOT NULL,
  `prenom` varchar(50) NOT NULL,
  `email` varchar(100) NOT NULL,
  `mot_de_passe` varchar(255) NOT NULL,
  `tel` varchar(20) DEFAULT NULL,
  `adress` varchar(255) DEFAULT NULL,
  `role` enum('client','admin') NOT NULL DEFAULT 'client',
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_user`),
  UNIQUE KEY `email_unique` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table `administrateur`
-- --------------------------------------------------------
CREATE TABLE `administrateur` (
  `id_admin` int(11) NOT NULL,
  `matricule_admin` varchar(50) DEFAULT 'QP-ADMIN-01',
  PRIMARY KEY (`id_admin`),
  CONSTRAINT `fk_admin_user` FOREIGN KEY (`id_admin`) REFERENCES `utilisateur` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table `client`
-- --------------------------------------------------------
CREATE TABLE `client` (
  `id_client` int(11) NOT NULL,
  `Points_fidelite` int(11) DEFAULT 0,
  `solde_wallet` decimal(10,3) DEFAULT 0.000,
  PRIMARY KEY (`id_client`),
  CONSTRAINT `fk_client_user` FOREIGN KEY (`id_client`) REFERENCES `utilisateur` (`id_user`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table `vehicule`
-- --------------------------------------------------------
CREATE TABLE `vehicule` (
  `id_vehicule` int(11) NOT NULL AUTO_INCREMENT,
  `id_client` int(11) NOT NULL,
  `referance` varchar(50) NOT NULL, -- Numéro d'immatriculation (ex: 123 TUN 4567)
  `marque` varchar(50) DEFAULT 'Véhicule',
  `modele` varchar(50) DEFAULT 'Standard',
  PRIMARY KEY (`id_vehicule`),
  KEY `fk_vehicule_client` (`id_client`),
  CONSTRAINT `fk_vehicule_client` FOREIGN KEY (`id_client`) REFERENCES `client` (`id_client`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table `place_parking`
-- --------------------------------------------------------
CREATE TABLE `place_parking` (
  `id_parking` int(11) NOT NULL AUTO_INCREMENT,
  `nom_parking` varchar(100) NOT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `zone` varchar(20) NOT NULL DEFAULT 'Zone A',
  `numero_place` varchar(20) NOT NULL,
  `type_place` enum('standard','premium','electrique') NOT NULL DEFAULT 'standard',
  `prix_heure` decimal(10,3) NOT NULL DEFAULT 1.200,
  `nombre_places_total` int(11) NOT NULL DEFAULT 1,
  `places_disponibles` int(11) NOT NULL DEFAULT 1,
  `statut` enum('disponible','occupe','reserve','maintenance') NOT NULL DEFAULT 'disponible',
  `note_maintenance` text DEFAULT NULL,
  PRIMARY KEY (`id_parking`),
  UNIQUE KEY `unique_place` (`nom_parking`, `numero_place`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table `reservation`
-- --------------------------------------------------------
CREATE TABLE `reservation` (
  `id_reservation` int(11) NOT NULL AUTO_INCREMENT,
  `reference` varchar(50) NOT NULL,
  `id_client` int(11) NOT NULL,
  `id_parking` int(11) NOT NULL,
  `date_reservation` date NOT NULL,
  `heure_debut` time NOT NULL,
  `heure_fin` time NOT NULL,
  `duree_heures` decimal(4,2) NOT NULL DEFAULT 1.00,
  `statut_reservation` enum('en_attente','confirmee','terminee','annulee') NOT NULL DEFAULT 'en_attente',
  `montant_total` decimal(10,3) NOT NULL,
  `date_creation` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_reservation`),
  UNIQUE KEY `reference_unique` (`reference`),
  KEY `fk_res_client` (`id_client`),
  KEY `fk_res_parking` (`id_parking`),
  CONSTRAINT `fk_res_client` FOREIGN KEY (`id_client`) REFERENCES `client` (`id_client`) ON DELETE CASCADE,
  CONSTRAINT `fk_res_parking` FOREIGN KEY (`id_parking`) REFERENCES `place_parking` (`id_parking`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table `paiement`
-- --------------------------------------------------------
CREATE TABLE `paiement` (
  `id_paiement` int(11) NOT NULL AUTO_INCREMENT,
  `id_reservation` int(11) NOT NULL,
  `id_parking` int(11) NOT NULL,
  `prix_heurs` decimal(10,3) NOT NULL,
  `montant` decimal(10,3) NOT NULL,
  `mode_paiement` enum('carte','wallet') NOT NULL DEFAULT 'carte',
  `date_paiement` datetime DEFAULT CURRENT_TIMESTAMP,
  `statut` enum('succes','echec','en_attente') NOT NULL DEFAULT 'succes',
  PRIMARY KEY (`id_paiement`),
  KEY `fk_paiement_res` (`id_reservation`),
  KEY `fk_paiement_parking` (`id_parking`),
  CONSTRAINT `fk_paiement_res` FOREIGN KEY (`id_reservation`) REFERENCES `reservation` (`id_reservation`) ON DELETE CASCADE,
  CONSTRAINT `fk_paiement_parking` FOREIGN KEY (`id_parking`) REFERENCES `place_parking` (`id_parking`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table `point_fidelite`
-- --------------------------------------------------------
CREATE TABLE `point_fidelite` (
  `id_fidel` int(11) NOT NULL AUTO_INCREMENT,
  `id_client` int(11) NOT NULL,
  `code_promo` varchar(50) DEFAULT NULL,
  `points_requis` int(11) DEFAULT 10,
  `pourcentage_reduction` int(11) DEFAULT 20,
  `date_expiration` date DEFAULT NULL,
  `statut` enum('actif','utilise','expire') DEFAULT 'actif',
  PRIMARY KEY (`id_fidel`),
  KEY `fk_fidel_client` (`id_client`),
  CONSTRAINT `fk_fidel_client` FOREIGN KEY (`id_client`) REFERENCES `client` (`id_client`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table `message`
-- --------------------------------------------------------
CREATE TABLE `message` (
  `id_message` int(11) NOT NULL AUTO_INCREMENT,
  `id_admin` int(11) DEFAULT NULL,
  `id_client` int(11) DEFAULT NULL,
  `nom_complet` varchar(100) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `sujet` varchar(150) DEFAULT 'Demande de renseignement / Réclamation',
  `contenu` text NOT NULL,
  `reponse` text DEFAULT NULL,
  `date_envoi` datetime DEFAULT CURRENT_TIMESTAMP,
  `statut_lecture` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id_message`),
  KEY `fk_msg_admin` (`id_admin`),
  KEY `fk_msg_client` (`id_client`),
  CONSTRAINT `fk_msg_admin` FOREIGN KEY (`id_admin`) REFERENCES `administrateur` (`id_admin`) ON DELETE SET NULL,
  CONSTRAINT `fk_msg_client` FOREIGN KEY (`id_client`) REFERENCES `client` (`id_client`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


-- ========================================================
-- DONNÉES INITIALES DE DÉMONSTRATION (SEED DATA)
-- ========================================================

-- Mot de passe haché pour 'admin123', 'client123', '123456'
-- Ex: password_hash('admin123', PASSWORD_BCRYPT) -> $2y$10$tM2H.vV.dG4rTjI5B0Y8A.V9E9dF9V9.V9e9
INSERT INTO `utilisateur` (`id_user`, `nom`, `prenom`, `email`, `mot_de_passe`, `tel`, `adress`, `role`, `date_creation`) VALUES
(1, 'Admin', 'QuikPark', 'admin@quickpark.tn', '$2y$10$eA3Uj5yKkZ88IqZc5aFvNu9qGZtH2uI8Z/PqE9xRzC1N7j2y7T0mC', '+216 71 000 000', 'Avenue Habib Bourguiba, Tunis', 'admin', NOW()),
(2, 'Jlassi', 'Achwek', 'achwek.jlassi@gmail.com', '$2y$10$eA3Uj5yKkZ88IqZc5aFvNu9qGZtH2uI8Z/PqE9xRzC1N7j2y7T0mC', '+216 98 765 432', 'Tunis Lafayette', 'client', NOW()),
(3, 'Kochbati', 'Ghofrane', 'client@quickpark.tn', '$2y$10$eA3Uj5yKkZ88IqZc5aFvNu9qGZtH2uI8Z/PqE9xRzC1N7j2y7T0mC', '+216 22 111 222', 'Ariana Centre', 'client', NOW()),
(4, 'Ben Ali', 'Ahmed', 'ahmed.benali@gmail.com', '$2y$10$eA3Uj5yKkZ88IqZc5aFvNu9qGZtH2uI8Z/PqE9xRzC1N7j2y7T0mC', '+216 55 444 333', 'Ennasr, Tunis', 'client', NOW());

-- 2. Administrateur
INSERT INTO `administrateur` (`id_admin`, `matricule_admin`) VALUES
(1, 'QP-ADMIN-01');

-- 3. Clients
INSERT INTO `client` (`id_client`, `Points_fidelite`, `solde_wallet`) VALUES
(2, 7, 24.500),
(3, 4, 15.000),
(4, 9, 50.000);

-- 4. Véhicules
INSERT INTO `vehicule` (`id_vehicule`, `id_client`, `referance`, `marque`, `modele`) VALUES
(1, 2, '123 TUN 4567', 'Renault', 'Mégane'),
(2, 3, '215 TN 9941', 'Volkswagen', 'Golf 8'),
(3, 4, '198 TN 7712', 'Peugeot', '208');

-- 5. Places de Parking (Terminal Central - Tunis Lafayette)
INSERT INTO `place_parking` (`id_parking`, `nom_parking`, `adresse`, `zone`, `numero_place`, `type_place`, `prix_heure`, `nombre_places_total`, `places_disponibles`, `statut`, `note_maintenance`) VALUES
(1, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone A', 'A-01', 'standard', 1.200, 1, 1, 'disponible', NULL),
(2, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone A', 'A-02', 'standard', 1.200, 1, 0, 'occupe', NULL),
(3, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone A', 'A-03', 'standard', 1.200, 1, 1, 'disponible', NULL),
(4, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone A', 'A-04', 'standard', 1.200, 1, 0, 'maintenance', 'Capteur défectueux, vérification'),
(5, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone A', 'A-11', 'standard', 1.200, 1, 1, 'disponible', NULL),
(6, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone A', 'A-12', 'standard', 1.200, 1, 1, 'disponible', NULL),
(7, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone A', 'A-13', 'standard', 1.200, 1, 1, 'disponible', NULL),
(8, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone A', 'A-14', 'standard', 1.200, 1, 1, 'disponible', NULL),
(9, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone A', 'A-15', 'standard', 1.200, 1, 1, 'disponible', NULL),
(10, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone A', 'A-16', 'standard', 1.200, 1, 1, 'disponible', NULL),
(11, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone B', 'B-01', 'premium', 2.500, 1, 0, 'occupe', NULL),
(12, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone B', 'B-02', 'premium', 2.500, 1, 1, 'disponible', NULL),
(13, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone B', 'B-03', 'premium', 2.500, 1, 1, 'disponible', NULL),
(14, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone B', 'B-04', 'premium', 2.500, 1, 0, 'maintenance', 'Nettoyage en cours'),
(15, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone Électrique', 'E-01', 'electrique', 3.000, 1, 1, 'disponible', NULL),
(16, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone Électrique', 'E-02', 'electrique', 3.000, 1, 1, 'disponible', NULL),
(17, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone Électrique', 'E-03', 'electrique', 3.000, 1, 0, 'occupe', NULL),
(18, 'Terminal Central - Tunis', 'Tunis Lafayette', 'Zone Électrique', 'E-04', 'electrique', 3.000, 1, 1, 'disponible', NULL);

-- 6. Réservations d'exemple
INSERT INTO `reservation` (`id_reservation`, `reference`, `id_client`, `id_parking`, `date_reservation`, `heure_debut`, `heure_fin`, `duree_heures`, `statut_reservation`, `montant_total`, `date_creation`) VALUES
(1, 'RES-20260823120000-QP9941', 2, 5, CURDATE(), '14:00:00', '16:00:00', 2.00, 'confirmee', 2.400, NOW()),
(2, 'RES-20260823203623-C46046', 2, 6, CURDATE(), '20:00:00', '21:00:00', 1.00, 'en_attente', 1.200, NOW()),
(3, 'RES-20260822100000-QP8812', 4, 11, DATE_SUB(CURDATE(), INTERVAL 1 DAY), '09:00:00', '11:30:00', 2.50, 'terminee', 6.250, DATE_SUB(NOW(), INTERVAL 1 DAY));

-- 7. Paiements d'exemple
INSERT INTO `paiement` (`id_paiement`, `id_reservation`, `id_parking`, `prix_heurs`, `montant`, `mode_paiement`, `date_paiement`, `statut`) VALUES
(1, 1, 5, 1.200, 2.400, 'carte', NOW(), 'succes'),
(2, 3, 11, 2.500, 6.250, 'wallet', DATE_SUB(NOW(), INTERVAL 1 DAY), 'succes');

-- 8. Points Fidélité / Promotions
INSERT INTO `point_fidelite` (`id_fidel`, `id_client`, `code_promo`, `points_requis`, `pourcentage_reduction`, `date_expiration`, `statut`) VALUES
(1, 2, 'FIDEL-QP20', 10, 20, DATE_ADD(CURDATE(), INTERVAL 30 DAY), 'actif'),
(2, 4, 'FIDEL-QP20', 10, 20, DATE_ADD(CURDATE(), INTERVAL 15 DAY), 'actif');

-- 9. Messages de Contact
INSERT INTO `message` (`id_message`, `id_admin`, `id_client`, `nom_complet`, `email`, `telephone`, `sujet`, `contenu`, `reponse`, `date_envoi`, `statut_lecture`) VALUES
(1, 1, 2, 'Achwek Jlassi', 'achwek.jlassi@gmail.com', '+216 98 765 432', 'Recharge Borne Électrique', 'Bonjour, est-il possible de réserver la borne électrique E-01 pour demain matin ? Merci.', 'Bonjour Achwek, oui la borne E-01 est disponible à la réservation en ligne.', NOW(), 1),
(2, NULL, NULL, 'Mohamed Trabelsi', 'mohamed.trabelsi@gmail.com', '+216 20 123 456', 'Tarifs abonnements', 'Bonjour, proposez-vous des tarifs pour le stationnement mensuel régulier ?', NULL, NOW(), 0);

COMMIT;
