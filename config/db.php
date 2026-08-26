<?php
/**
 * Configuration & Connexion Base de Données PDO
 * Quick-Park - Solution de Supervision et Réservation de Parking
 * Supporte nativement MySQL et SQLite en mode autonome
 */

// Configuration des accès MySQL
define('DB_HOST', '127.0.0.1');
define('DB_PORT', '3306');
define('DB_NAME', 'parking');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Initialisation de la session utilisateur
 */
function initSession(): void {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

/**
 * Initialisation du schéma et des données pour SQLite
 */
function initSqliteDatabase(PDO $pdo): void {
    $schema = "
    CREATE TABLE IF NOT EXISTS utilisateur (
      id_user INTEGER PRIMARY KEY AUTOINCREMENT,
      nom VARCHAR(50) NOT NULL,
      prenom VARCHAR(50) NOT NULL,
      email VARCHAR(100) NOT NULL UNIQUE,
      mot_de_passe VARCHAR(255) NOT NULL,
      tel VARCHAR(20) DEFAULT NULL,
      adress VARCHAR(255) DEFAULT NULL,
      role TEXT NOT NULL DEFAULT 'client',
      date_creation DATETIME DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS administrateur (
      id_admin INTEGER PRIMARY KEY,
      matricule_admin VARCHAR(50) DEFAULT 'QP-ADMIN-01',
      FOREIGN KEY (id_admin) REFERENCES utilisateur (id_user) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS client (
      id_client INTEGER PRIMARY KEY,
      Points_fidelite INTEGER DEFAULT 0,
      solde_wallet DECIMAL(10,3) DEFAULT 0.000,
      FOREIGN KEY (id_client) REFERENCES utilisateur (id_user) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS vehicule (
      id_vehicule INTEGER PRIMARY KEY AUTOINCREMENT,
      id_client INTEGER NOT NULL,
      referance VARCHAR(50) NOT NULL,
      marque VARCHAR(50) DEFAULT 'Véhicule',
      modele VARCHAR(50) DEFAULT 'Standard',
      FOREIGN KEY (id_client) REFERENCES client (id_client) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS place_parking (
      id_parking INTEGER PRIMARY KEY AUTOINCREMENT,
      nom_parking VARCHAR(100) NOT NULL,
      adresse VARCHAR(255) DEFAULT NULL,
      zone VARCHAR(20) NOT NULL DEFAULT 'Zone A',
      numero_place VARCHAR(20) NOT NULL,
      type_place TEXT NOT NULL DEFAULT 'standard',
      prix_heure DECIMAL(10,3) NOT NULL DEFAULT 1.200,
      nombre_places_total INTEGER NOT NULL DEFAULT 1,
      places_disponibles INTEGER NOT NULL DEFAULT 1,
      statut TEXT NOT NULL DEFAULT 'disponible',
      note_maintenance TEXT DEFAULT NULL,
      UNIQUE (nom_parking, numero_place)
    );

    CREATE TABLE IF NOT EXISTS reservation (
      id_reservation INTEGER PRIMARY KEY AUTOINCREMENT,
      reference VARCHAR(50) NOT NULL UNIQUE,
      id_client INTEGER NOT NULL,
      id_parking INTEGER NOT NULL,
      date_reservation DATE NOT NULL,
      heure_debut TIME NOT NULL,
      heure_fin TIME NOT NULL,
      duree_heures DECIMAL(4,2) NOT NULL DEFAULT 1.00,
      statut_reservation TEXT NOT NULL DEFAULT 'en_attente',
      montant_total DECIMAL(10,3) NOT NULL,
      date_creation DATETIME DEFAULT CURRENT_TIMESTAMP,
      FOREIGN KEY (id_client) REFERENCES client (id_client) ON DELETE CASCADE,
      FOREIGN KEY (id_parking) REFERENCES place_parking (id_parking) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS paiement (
      id_paiement INTEGER PRIMARY KEY AUTOINCREMENT,
      id_reservation INTEGER NOT NULL,
      id_parking INTEGER NOT NULL,
      prix_heurs DECIMAL(10,3) NOT NULL,
      montant DECIMAL(10,3) NOT NULL,
      mode_paiement TEXT NOT NULL DEFAULT 'carte',
      date_paiement DATETIME DEFAULT CURRENT_TIMESTAMP,
      statut TEXT NOT NULL DEFAULT 'succes',
      FOREIGN KEY (id_reservation) REFERENCES reservation (id_reservation) ON DELETE CASCADE,
      FOREIGN KEY (id_parking) REFERENCES place_parking (id_parking) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS point_fidelite (
      id_fidel INTEGER PRIMARY KEY AUTOINCREMENT,
      id_client INTEGER NOT NULL,
      code_promo VARCHAR(50) DEFAULT NULL,
      points_requis INTEGER DEFAULT 10,
      pourcentage_reduction INTEGER DEFAULT 20,
      date_expiration DATE DEFAULT NULL,
      statut TEXT DEFAULT 'actif',
      FOREIGN KEY (id_client) REFERENCES client (id_client) ON DELETE CASCADE
    );

    CREATE TABLE IF NOT EXISTS message (
      id_message INTEGER PRIMARY KEY AUTOINCREMENT,
      id_admin INTEGER DEFAULT NULL,
      id_client INTEGER DEFAULT NULL,
      nom_complet VARCHAR(100) DEFAULT NULL,
      email VARCHAR(100) NOT NULL,
      telephone VARCHAR(20) DEFAULT NULL,
      sujet VARCHAR(150) DEFAULT 'Demande de renseignement / Réclamation',
      contenu TEXT NOT NULL,
      reponse TEXT DEFAULT NULL,
      date_envoi DATETIME DEFAULT CURRENT_TIMESTAMP,
      statut_lecture INTEGER DEFAULT 0,
      FOREIGN KEY (id_admin) REFERENCES administrateur (id_admin) ON DELETE SET NULL,
      FOREIGN KEY (id_client) REFERENCES client (id_client) ON DELETE SET NULL
    );
    ";
    $pdo->exec($schema);

    // Vérifier si des utilisateurs existent
    $userCount = (int)$pdo->query("SELECT COUNT(*) FROM utilisateur")->fetchColumn();
    if ($userCount === 0) {
        $now = date('Y-m-d H:i:s');
        $today = date('Y-m-d');
        $yesterday = date('Y-m-d', strtotime('-1 day'));
        $pwdHash = '$2y$10$eA3Uj5yKkZ88IqZc5aFvNu9qGZtH2uI8Z/PqE9xRzC1N7j2y7T0mC'; // 'admin123' / 'client123'

        // 1. Utilisateurs
        $pdo->exec("
            INSERT INTO utilisateur (id_user, nom, prenom, email, mot_de_passe, tel, adress, role, date_creation) VALUES
            (1, 'Admin', 'QuikPark', 'admin@quickpark.tn', '{$pwdHash}', '+216 71 000 000', 'Avenue Habib Bourguiba, Tunis', 'admin', '{$now}'),
            (2, 'Jlassi', 'Achwek', 'achwek.jlassi@gmail.com', '{$pwdHash}', '+216 98 765 432', 'Tunis Lafayette', 'client', '{$now}'),
            (3, 'Kochbati', 'Ghofrane', 'client@quickpark.tn', '{$pwdHash}', '+216 22 111 222', 'Ariana Centre', 'client', '{$now}'),
            (4, 'Ben Ali', 'Ahmed', 'ahmed.benali@gmail.com', '{$pwdHash}', '+216 55 444 333', 'Ennasr, Tunis', 'client', '{$now}');

            INSERT INTO administrateur (id_admin, matricule_admin) VALUES (1, 'QP-ADMIN-01');

            INSERT INTO client (id_client, Points_fidelite, solde_wallet) VALUES
            (2, 7, 24.500),
            (3, 4, 15.000),
            (4, 9, 50.000);

            INSERT INTO vehicule (id_vehicule, id_client, referance, marque, modele) VALUES
            (1, 2, '123 TUN 4567', 'Renault', 'Mégane'),
            (2, 3, '215 TN 9941', 'Volkswagen', 'Golf 8'),
            (3, 4, '198 TN 7712', 'Peugeot', '208');

            INSERT INTO place_parking (id_parking, nom_parking, adresse, zone, numero_place, type_place, prix_heure, nombre_places_total, places_disponibles, statut, note_maintenance) VALUES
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

            INSERT INTO reservation (id_reservation, reference, id_client, id_parking, date_reservation, heure_debut, heure_fin, duree_heures, statut_reservation, montant_total, date_creation) VALUES
            (1, 'RES-20260823120000-QP9941', 2, 5, '{$today}', '14:00:00', '16:00:00', 2.00, 'confirmee', 2.400, '{$now}'),
            (2, 'RES-20260823203623-C46046', 2, 6, '{$today}', '20:00:00', '21:00:00', 1.00, 'en_attente', 1.200, '{$now}'),
            (3, 'RES-20260822100000-QP8812', 4, 11, '{$yesterday}', '09:00:00', '11:30:00', 2.50, 'terminee', 6.250, '{$yesterday} 09:00:00');

            INSERT INTO paiement (id_paiement, id_reservation, id_parking, prix_heurs, montant, mode_paiement, date_paiement, statut) VALUES
            (1, 1, 5, 1.200, 2.400, 'carte', '{$now}', 'succes'),
            (2, 3, 11, 2.500, 6.250, 'wallet', '{$yesterday} 09:00:00', 'succes');

            INSERT INTO point_fidelite (id_fidel, id_client, code_promo, points_requis, pourcentage_reduction, date_expiration, statut) VALUES
            (1, 2, 'FIDEL-QP20', 10, 20, strftime('%Y-%m-%d', 'now', '+30 days'), 'actif'),
            (2, 4, 'FIDEL-QP20', 10, 20, strftime('%Y-%m-%d', 'now', '+15 days'), 'actif');

            INSERT INTO message (id_message, id_admin, id_client, nom_complet, email, telephone, sujet, contenu, reponse, date_envoi, statut_lecture) VALUES
            (1, 1, 2, 'Achwek Jlassi', 'achwek.jlassi@gmail.com', '+216 98 765 432', 'Recharge Borne Électrique', 'Bonjour, est-il possible de réserver la borne électrique E-01 pour demain matin ? Merci.', 'Bonjour Achwek, oui la borne E-01 est disponible à la réservation en ligne.', '{$now}', 1),
            (2, NULL, NULL, 'Mohamed Trabelsi', 'mohamed.trabelsi@gmail.com', '+216 20 123 456', 'Tarifs abonnements', 'Bonjour, proposez-vous des tarifs pour le stationnement mensuel régulier ?', NULL, '{$now}', 0);
        ");
    }
}

/**
 * Singleton de connexion PDO à la base de données
 * Tente d'abord MySQL, puis bascule automatiquement sur SQLite
 */
function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $mysqlDsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME . ";charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        
        try {
            // Tentative de connexion MySQL
            $pdo = new PDO($mysqlDsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            // Tentative de création de la base MySQL si le serveur répond
            try {
                $rootDsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";charset=utf8mb4";
                $tempPdo = new PDO($rootDsn, DB_USER, DB_PASS, $options);
                $tempPdo->exec("CREATE DATABASE IF NOT EXISTS `" . DB_NAME . "` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
                $pdo = new PDO($mysqlDsn, DB_USER, DB_PASS, $options);
                
                $sqlFile = __DIR__ . '/../parking.sql';
                if (file_exists($sqlFile)) {
                    $sqlContent = file_get_contents($sqlFile);
                    $pdo->exec($sqlContent);
                }
            } catch (PDOException $e2) {
                // MySQL non disponible -> Mode SQLite autonome automatique
                $sqlitePath = __DIR__ . '/parking.sqlite';
                $pdo = new PDO("sqlite:" . $sqlitePath, null, null, [
                    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);
                $pdo->exec("PRAGMA foreign_keys = ON;");
                
                // Enregistrement des fonctions MySQL pour compatibilité totale
                $pdo->sqliteCreateFunction('NOW', function() { return date('Y-m-d H:i:s'); });
                $pdo->sqliteCreateFunction('CURDATE', function() { return date('Y-m-d'); });
                $pdo->sqliteCreateFunction('CURTIME', function() { return date('H:i:s'); });
                $pdo->sqliteCreateFunction('DATE', function($dt) { return $dt ? substr($dt, 0, 10) : date('Y-m-d'); });
                
                initSqliteDatabase($pdo);
            }
        }
    }
    return $pdo;
}

/**
 * Nettoyage et sécurisation des entrées
 */
function sanitize(?string $data): string {
    if ($data === null) return '';
    return htmlspecialchars(trim($data), ENT_QUOTES, 'UTF-8');
}

/**
 * Envoi d'une réponse JSON formatée pour les requêtes AJAX
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($data, JSON_UNESCAPED_UNICODE);
    exit;
}

/**
 * Génération d'une référence unique de réservation
 * Format : RES-YYYYMMDDHHMMSS-XXXX (Ex: RES-20260823203623-C46046)
 */
function generateReservationRef(): string {
    $datePart = date('YmdHis');
    $randomPart = strtoupper(substr(bin2hex(random_bytes(3)), 0, 6));
    return "RES-{$datePart}-{$randomPart}";
}

/**
 * Formatage monétaire en Dinar Tunisien (DT)
 */
function formatDT($montant): string {
    return number_format((float)$montant, 3, '.', ' ') . ' DT';
}

/**
 * Helpers d'Authentification
 */
function isLoggedIn(): bool {
    initSession();
    return isset($_SESSION['user_id']) && !empty($_SESSION['user_id']);
}

function isAdmin(): bool {
    initSession();
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function isClient(): bool {
    initSession();
    return isLoggedIn() && isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'client';
}

function getCurrentUser(): ?array {
    if (!isLoggedIn()) return null;
    $db = getDB();
    $stmt = $db->prepare("
        SELECT u.*, 
               c.Points_fidelite, c.solde_wallet,
               a.matricule_admin,
               v.referance AS matricule_vehicule, v.marque AS marque_vehicule, v.modele AS modele_vehicule
        FROM utilisateur u
        LEFT JOIN client c ON u.id_user = c.id_client
        LEFT JOIN administrateur a ON u.id_user = a.id_admin
        LEFT JOIN vehicule v ON c.id_client = v.id_client
        WHERE u.id_user = ?
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    return $stmt->fetch() ?: null;
}

/**
 * Règle automatique : libération des réservations non confirmées expirées (> 2 heures)
 */
function autoCancelExpiredReservations(): void {
    try {
        $db = getDB();
        $twoHoursAgo = date('Y-m-d H:i:s', strtotime('-2 hours'));
        // Récupérer les réservations en attente créées il y a plus de 2 heures
        $stmt = $db->prepare("
            SELECT r.id_reservation, r.id_parking 
            FROM reservation r
            WHERE r.statut_reservation = 'en_attente' 
              AND r.date_creation <= ?
        ");
        $stmt->execute([$twoHoursAgo]);
        $expired = $stmt->fetchAll();

        if (!empty($expired)) {
            $updateRes = $db->prepare("UPDATE reservation SET statut_reservation = 'annulee' WHERE id_reservation = ?");
            $updateSlot = $db->prepare("UPDATE place_parking SET statut = 'disponible', places_disponibles = 1 WHERE id_parking = ?");
            
            foreach ($expired as $item) {
                $updateRes->execute([$item['id_reservation']]);
                $updateSlot->execute([$item['id_parking']]);
            }
        }
    } catch (Exception $e) {
        // Log silencieux pour ne pas bloquer l'affichage
        error_log("Erreur autoCancelExpiredReservations: " . $e->getMessage());
    }
}

// Exécuter la libération automatique à chaque chargement de configuration
autoCancelExpiredReservations();

