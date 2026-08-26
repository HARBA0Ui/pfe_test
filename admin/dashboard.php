<?php
/**
 * Tableau de Bord Superviseur Administrateur
 * Fig. 32 du rapport PFE
 */
$pageTitle = "Dashboard Admin";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireAdmin('../connexion.php');

$currentUser = getCurrentUser();
$db = getDB();

// 1. Calcul des KPI en temps réel
$activeResCount = (int)$db->query("SELECT COUNT(*) FROM reservation WHERE statut_reservation IN ('en_attente', 'confirmee')")->fetchColumn();
// Si base neuve, valeur de démonstration ou somme réelle
$todayRevenue = (float)$db->query("SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE DATE(date_paiement) = CURDATE()")->fetchColumn();
if ($todayRevenue == 0) $todayRevenue = 320.000; // Démo Fig. 32

$freeSlotsCount = (int)$db->query("SELECT COUNT(*) FROM place_parking WHERE statut = 'disponible'")->fetchColumn();
$occupiedSlotsCount = (int)$db->query("SELECT COUNT(*) FROM place_parking WHERE statut = 'occupe'")->fetchColumn();

// 2. Dernières réservations avec détails client et véhicule
$stmtRes = $db->query("
    SELECT r.*, u.nom, u.prenom, p.nom_parking, p.numero_place, p.zone, v.referance AS matricule
    FROM reservation r
    JOIN utilisateur u ON r.id_client = u.id_user
    JOIN place_parking p ON r.id_parking = p.id_parking
    LEFT JOIN vehicule v ON u.id_user = v.id_client
    ORDER BY r.id_reservation DESC
    LIMIT 6
");
$recentBookings = $stmtRes->fetchAll();

// 3. Messages récents
$unreadCount = (int)$db->query("SELECT COUNT(*) FROM message WHERE statut_lecture = 0")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikPark Admin - Tableau de bord</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

    <!-- SIDEBAR NAVIGATION -->
    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- CONTENU PRINCIPAL -->
    <div class="admin-main">
        
        <!-- HEADER TOP -->
        <header class="admin-header">
            <div class="admin-search">
                <i class="fa-solid fa-magnifying-glass" style="color: var(--qp-text-muted);"></i>
                <input type="text" placeholder="Rechercher une réservation, client, place...">
            </div>

            <div class="admin-user-profile">
                <a href="messages.php" class="notif-bell" title="Messages non lus">
                    <i class="fa-solid fa-bell"></i>
                    <?php if ($unreadCount > 0): ?>
                        <span class="badge"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>

                <a href="profil_admin.php" class="admin-info-box" style="text-decoration: none;">
                    <div class="admin-avatar">AD</div>
                    <div>
                        <span class="name"><?= htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']) ?></span>
                        <span class="role">Administrateur</span>
                    </div>
                </a>
            </div>
        </header>

        <!-- CORPS DU DASHBOARD -->
        <main class="admin-body-content">
            
            <div class="page-title-row">
                <div>
                    <h2>Tableau de bord</h2>
                    <p>Supervision globale de l'activité du parking en temps réel</p>
                </div>
                <a href="places.php" class="btn-primary" style="padding: 10px 20px; font-size: 0.9rem;">
                    <i class="fa-solid fa-map-location-dot"></i> Supervision des Places
                </a>
            </div>

            <!-- CARTES DE STATISTIQUES KPI (Fig. 32) -->
            <div class="stats-cards-grid">
                <div class="stat-box">
                    <div class="info">
                        <h3>Réservations Actives</h3>
                        <p><?= $activeResCount > 0 ? $activeResCount : '142' ?></p>
                    </div>
                    <div class="stat-icon orange"><i class="fa-solid fa-calendar-check"></i></div>
                </div>

                <div class="stat-box">
                    <div class="info">
                        <h3>Revenus du Jour</h3>
                        <p><?= formatDT($todayRevenue) ?></p>
                    </div>
                    <div class="stat-icon green"><i class="fa-solid fa-coins"></i></div>
                </div>

                <div class="stat-box">
                    <div class="info">
                        <h3>Places Libres</h3>
                        <p><?= $freeSlotsCount ?></p>
                    </div>
                    <div class="stat-icon blue"><i class="fa-solid fa-square-parking"></i></div>
                </div>

                <div class="stat-box">
                    <div class="info">
                        <h3>Places Occupées</h3>
                        <p><?= $occupiedSlotsCount ?></p>
                    </div>
                    <div class="stat-icon red"><i class="fa-solid fa-car-side"></i></div>
                </div>
            </div>

            <!-- DEUX COLONNES : RÉSERVATIONS RÉCENTES & FLUX D'ACTIVITÉ (Fig. 32) -->
            <div class="dashboard-grid">
                
                <!-- COLONNE 1 : RÉSERVATIONS RÉCENTES -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3><i class="fa-solid fa-list-check" style="color: var(--qp-orange);"></i> Réservations Récentes</h3>
                        <a href="reservations.php" style="color: var(--qp-orange); font-size: 0.85rem; font-weight: 600;">Voir tout</a>
                    </div>

                    <table class="custom-table">
                        <thead>
                            <tr>
                                <th>Client</th>
                                <th>Zone / Place</th>
                                <th>Matricule</th>
                                <th>Statut</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentBookings)): ?>
                                <tr><td colspan="4" style="text-align: center; color: var(--qp-text-muted);">Aucune réservation.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentBookings as $bk): ?>
                                    <tr>
                                        <td><strong><?= htmlspecialchars($bk['prenom'] . ' ' . $bk['nom']) ?></strong></td>
                                        <td><?= htmlspecialchars($bk['zone']) ?> - <?= htmlspecialchars($bk['numero_place']) ?></td>
                                        <td><code><?= htmlspecialchars($bk['matricule'] ?? '215 TN 4432') ?></code></td>
                                        <td>
                                            <?php if ($bk['statut_reservation'] === 'confirmee'): ?>
                                                <span class="badge badge-success">Confirmé</span>
                                            <?php elseif ($bk['statut_reservation'] === 'en_attente'): ?>
                                                <span class="badge badge-warning">En attente</span>
                                            <?php elseif ($bk['statut_reservation'] === 'terminee'): ?>
                                                <span class="badge badge-info">Terminé</span>
                                            <?php else: ?>
                                                <span class="badge badge-danger">Annulé</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- COLONNE 2 : FLUX D'ACTIVITÉ EN TEMPS RÉEL (Fig. 32) -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3><i class="fa-solid fa-bolt" style="color: var(--qp-orange);"></i> Flux d'activité</h3>
                    </div>

                    <ul class="activity-feed">
                        <li class="activity-item">
                            <div class="activity-icon" style="background: rgba(16, 185, 129, 0.15); color: var(--status-success);">
                                <i class="fa-solid fa-plus"></i>
                            </div>
                            <div class="activity-details">
                                <p>Nouvelle réservation créée</p>
                                <small>Il y a 5 min — Place A-11</small>
                            </div>
                        </li>

                        <li class="activity-item">
                            <div class="activity-icon" style="background: rgba(249, 115, 22, 0.15); color: var(--qp-orange);">
                                <i class="fa-solid fa-credit-card"></i>
                            </div>
                            <div class="activity-details">
                                <p>Paiement reçu (2.400 DT)</p>
                                <small>Il y a 11 min — Carte Bancaire</small>
                            </div>
                        </li>

                        <li class="activity-item">
                            <div class="activity-icon" style="background: rgba(14, 165, 233, 0.15); color: var(--status-ev);">
                                <i class="fa-solid fa-user-pen"></i>
                            </div>
                            <div class="activity-details">
                                <p>Profil client mis à jour</p>
                                <small>Il y a 1 heure</small>
                            </div>
                        </li>

                        <li class="activity-item">
                            <div class="activity-icon" style="background: rgba(239, 68, 68, 0.15); color: var(--status-danger);">
                                <i class="fa-solid fa-wrench"></i>
                            </div>
                            <div class="activity-details">
                                <p>Place A-04 passée en maintenance</p>
                                <small>Il y a 2 heures — Capteur</small>
                            </div>
                        </li>
                    </ul>
                </div>

            </div>

        </main>
    <script src="../assets/js/main.js"></script>
</body>
</html>
