<?php
/**
 * Gestion Centralisée des Réservations (Espace Admin)
 */
$pageTitle = "Gestion des Réservations";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireAdmin('../connexion.php');

$currentUser = getCurrentUser();
$db = getDB();

// Traitement des actions directes (Validation manuelle, annulation)
if (isset($_GET['action']) && isset($_GET['id'])) {
    $action = sanitize($_GET['action']);
    $idRes = (int)$_GET['id'];

    if ($action === 'confirm') {
        $stmt = $db->prepare("UPDATE reservation SET statut_reservation = 'confirmee' WHERE id_reservation = ?");
        $stmt->execute([$idRes]);
        setFlash('success', "Réservation #{$idRes} confirmée avec succès.");
    } elseif ($action === 'cancel') {
        $stmtGet = $db->prepare("SELECT id_parking FROM reservation WHERE id_reservation = ?");
        $stmtGet->execute([$idRes]);
        $idParking = $stmtGet->fetchColumn();

        $stmt = $db->prepare("UPDATE reservation SET statut_reservation = 'annulee' WHERE id_reservation = ?");
        $stmt->execute([$idRes]);
        
        if ($idParking) {
            $stmtSlot = $db->prepare("UPDATE place_parking SET statut = 'disponible', places_disponibles = 1 WHERE id_parking = ?");
            $stmtSlot->execute([$idParking]);
        }
        setFlash('warning', "Réservation #{$idRes} annulée et place libérée.");
    }
    header('Location: reservations.php');
    exit;
}

// Filtres
$filterStatus = isset($_GET['statut']) ? sanitize($_GET['statut']) : 'all';
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';

$sql = "
    SELECT r.*, u.nom, u.prenom, u.email, u.tel, p.nom_parking, p.numero_place, p.zone, v.referance AS matricule
    FROM reservation r
    JOIN utilisateur u ON r.id_client = u.id_user
    JOIN place_parking p ON r.id_parking = p.id_parking
    LEFT JOIN vehicule v ON u.id_user = v.id_client
    WHERE 1=1
";
$params = [];

if ($filterStatus !== 'all') {
    $sql .= " AND r.statut_reservation = ?";
    $params[] = $filterStatus;
}
if (!empty($search)) {
    $sql .= " AND (r.reference LIKE ? OR u.nom LIKE ? OR u.prenom LIKE ? OR v.referance LIKE ?)";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
    $params[] = "%{$search}%";
}

$sql .= " ORDER BY r.id_reservation DESC";
$stmt = $db->prepare($sql);
$stmt->execute($params);
$reservations = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikPark Admin - Réservations</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-header">
            <h2 style="font-size: 1.3rem; font-weight: 800;">SUPERVISION DES RÉSERVATIONS</h2>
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
                    <h2>Liste des Réservations</h2>
                    <p>Gestion et contrôle de tous les tickets et statuts de stationnement</p>
                </div>
            </div>

            <!-- BARRE DE RECHERCHE ET FILTRES -->
            <div class="admin-card" style="padding: 18px 25px; margin-bottom: 25px;">
                <form action="reservations.php" method="GET" style="display: flex; gap: 15px; flex-wrap: wrap; align-items: center;">
                    <div style="flex: 1; min-width: 250px;">
                        <input type="text" name="search" class="form-control" placeholder="Rechercher par référence, client, matricule..." value="<?= htmlspecialchars($search) ?>">
                    </div>

                    <div>
                        <select name="statut" class="form-control" onchange="this.form.submit()">
                            <option value="all" <?= $filterStatus === 'all' ? 'selected' : '' ?>>Tous les statuts</option>
                            <option value="en_attente" <?= $filterStatus === 'en_attente' ? 'selected' : '' ?>>En attente</option>
                            <option value="confirmee" <?= $filterStatus === 'confirmee' ? 'selected' : '' ?>>Confirmée</option>
                            <option value="terminee" <?= $filterStatus === 'terminee' ? 'selected' : '' ?>>Terminée</option>
                            <option value="annulee" <?= $filterStatus === 'annulee' ? 'selected' : '' ?>>Annulée</option>
                        </select>
                    </div>

                    <button type="submit" class="btn-primary" style="padding: 12px 20px;"><i class="fa-solid fa-filter"></i> Filtrer</button>
                    <?php if ($filterStatus !== 'all' || !empty($search)): ?>
                        <a href="reservations.php" class="btn-primary" style="background: #334155; padding: 12px 16px;">Réinitialiser</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- TABLEAU DES RÉSERVATIONS -->
            <div class="admin-card">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Client</th>
                            <th>Emplacement</th>
                            <th>Date & Horaires</th>
                            <th>Montant</th>
                            <th>Statut</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($reservations)): ?>
                            <tr><td colspan="7" style="text-align: center; color: var(--qp-text-muted); padding: 30px;">Aucune réservation trouvée.</td></tr>
                        <?php else: ?>
                            <?php foreach ($reservations as $r): ?>
                                <tr>
                                    <td style="font-family: monospace; font-weight: 700; color: var(--qp-orange);">
                                        #<?= htmlspecialchars(substr($r['reference'], -7)) ?><br>
                                        <small style="color: var(--qp-text-muted);"><?= htmlspecialchars($r['reference']) ?></small>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($r['prenom'] . ' ' . $r['nom']) ?></strong><br>
                                        <small style="color: var(--qp-text-muted);"><?= htmlspecialchars($r['matricule'] ?? '123 TUN 4567') ?></small>
                                    </td>
                                    <td>
                                        <strong><?= htmlspecialchars($r['zone']) ?> - Place <?= htmlspecialchars($r['numero_place']) ?></strong><br>
                                        <small style="color: var(--qp-text-muted);"><?= htmlspecialchars($r['nom_parking']) ?></small>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($r['date_reservation']) ?><br>
                                        <small><?= substr($r['heure_debut'], 0, 5) ?> → <?= substr($r['heure_fin'], 0, 5) ?> (<?= (float)$r['duree_heures'] ?>h)</small>
                                    </td>
                                    <td><strong style="color: var(--qp-orange); font-size: 1.05rem;"><?= formatDT($r['montant_total']) ?></strong></td>
                                    <td>
                                        <?php if ($r['statut_reservation'] === 'confirmee'): ?>
                                            <span class="badge badge-success">Confirmée</span>
                                        <?php elseif ($r['statut_reservation'] === 'en_attente'): ?>
                                            <span class="badge badge-warning">En attente</span>
                                        <?php elseif ($r['statut_reservation'] === 'terminee'): ?>
                                            <span class="badge badge-info">Terminée</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Annulée</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px;">
                                            <?php if ($r['statut_reservation'] === 'en_attente'): ?>
                                                <a href="reservations.php?action=confirm&id=<?= $r['id_reservation'] ?>" class="btn-primary" style="padding: 6px 10px; font-size: 0.75rem; background: var(--status-success);" title="Valider Manuellement">
                                                    <i class="fa-solid fa-check"></i>
                                                </a>
                                            <?php endif; ?>
                                            <?php if ($r['statut_reservation'] !== 'annulee' && $r['statut_reservation'] !== 'terminee'): ?>
                                                <a href="reservations.php?action=cancel&id=<?= $r['id_reservation'] ?>" class="btn-primary" style="padding: 6px 10px; font-size: 0.75rem; background: var(--status-danger);" onclick="return confirm('Annuler cette réservation ?');" title="Annuler">
                                                    <i class="fa-solid fa-ban"></i>
                                                </a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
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
