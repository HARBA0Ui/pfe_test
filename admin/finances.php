<?php
/**
 * Gestion Financière, Recettes & Facturation (Admin)
 */
$pageTitle = "Finances & Recettes";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireAdmin('../connexion.php');

$currentUser = getCurrentUser();
$db = getDB();

// Totaux financiers
$totalRevenue = (float)$db->query("SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE statut = 'succes'")->fetchColumn();
$todayRevenue = (float)$db->query("SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE statut = 'succes' AND DATE(date_paiement) = CURDATE()")->fetchColumn();
$cardRevenue = (float)$db->query("SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE statut = 'succes' AND mode_paiement = 'carte'")->fetchColumn();
$walletRevenue = (float)$db->query("SELECT COALESCE(SUM(montant), 0) FROM paiement WHERE statut = 'succes' AND mode_paiement = 'wallet'")->fetchColumn();

// Liste des paiements
$stmt = $db->query("
    SELECT p.*, r.reference, u.nom, u.prenom, pl.nom_parking, pl.numero_place
    FROM paiement p
    JOIN reservation r ON p.id_reservation = r.id_reservation
    JOIN utilisateur u ON r.id_client = u.id_user
    JOIN place_parking pl ON p.id_parking = pl.id_parking
    ORDER BY p.id_paiement DESC
");
$payments = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikPark Admin - Finances & Recettes</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-header">
            <h2 style="font-size: 1.3rem; font-weight: 800;">GESTION FINANCIÈRE & FACTURATION</h2>
            <div class="admin-user-profile">
                <a href="profil_admin.php" class="admin-info-box" style="text-decoration: none;">
                    <div class="admin-avatar">AD</div>
                    <div>
                        <span class="name"><?= htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']) ?></span>
                        <span class="role">Admin Superviseur</span>
                    </div>
                </a>
            </div>
        </header>

        <main class="admin-body-content">
            
            <div class="page-title-row">
                <div>
                    <h2>Paiements & Encaissements</h2>
                    <p>Suivi comptable des transactions et ventilation des modes de paiement</p>
                </div>
            </div>

            <!-- KPI FINANCES -->
            <div class="stats-cards-grid">
                <div class="stat-box">
                    <div class="info">
                        <h3>Recettes Totales</h3>
                        <p style="color: var(--status-success);"><?= formatDT($totalRevenue) ?></p>
                    </div>
                    <div class="stat-icon green"><i class="fa-solid fa-vault"></i></div>
                </div>

                <div class="stat-box">
                    <div class="info">
                        <h3>Recettes du Jour</h3>
                        <p style="color: var(--qp-orange);"><?= formatDT($todayRevenue) ?></p>
                    </div>
                    <div class="stat-icon orange"><i class="fa-solid fa-calendar-day"></i></div>
                </div>

                <div class="stat-box">
                    <div class="info">
                        <h3>Carte Bancaire</h3>
                        <p><?= formatDT($cardRevenue) ?></p>
                    </div>
                    <div class="stat-icon blue"><i class="fa-regular fa-credit-card"></i></div>
                </div>

                <div class="stat-box">
                    <div class="info">
                        <h3>Portefeuille Wallet</h3>
                        <p><?= formatDT($walletRevenue) ?></p>
                    </div>
                    <div class="stat-icon orange"><i class="fa-solid fa-wallet"></i></div>
                </div>
            </div>

            <!-- TABLEAU DES PAIEMENTS -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3><i class="fa-solid fa-receipt" style="color: var(--qp-orange);"></i> Journal des Transactions</h3>
                </div>

                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>N° Paiement</th>
                            <th>Référence Réservation</th>
                            <th>Client</th>
                            <th>Place</th>
                            <th>Mode</th>
                            <th>Date & Heure</th>
                            <th>Montant</th>
                            <th>Statut</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($payments)): ?>
                            <tr><td colspan="8" style="text-align: center; color: var(--qp-text-muted); padding: 30px;">Aucun paiement enregistré.</td></tr>
                        <?php else: ?>
                            <?php foreach ($payments as $p): ?>
                                <tr>
                                    <td>#PAY-<?= str_pad($p['id_paiement'], 5, '0', STR_PAD_LEFT) ?></td>
                                    <td style="font-family: monospace; font-weight: 700; color: var(--qp-orange);">
                                        <?= htmlspecialchars($p['reference']) ?>
                                    </td>
                                    <td><strong><?= htmlspecialchars($p['prenom'] . ' ' . $p['nom']) ?></strong></td>
                                    <td><?= htmlspecialchars($p['nom_parking']) ?> (<?= htmlspecialchars($p['numero_place']) ?>)</td>
                                    <td>
                                        <?php if ($p['mode_paiement'] === 'carte'): ?>
                                            <span class="badge badge-info"><i class="fa-regular fa-credit-card"></i> Carte</span>
                                        <?php else: ?>
                                            <span class="badge badge-warning"><i class="fa-solid fa-wallet"></i> Wallet</span>
                                        <?php endif; ?>
                                    </td>
                                    <td><?= htmlspecialchars($p['date_paiement']) ?></td>
                                    <td><strong style="color: #ffffff; font-size: 1.05rem;"><?= formatDT($p['montant']) ?></strong></td>
                                    <td><span class="badge badge-success">Succès</span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </main>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
