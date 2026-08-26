<?php
/**
 * Gestion des Clients & Points de Fidélité (Espace Admin)
 */
$pageTitle = "Gestion des Clients";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireAdmin('../connexion.php');

$currentUser = getCurrentUser();
$db = getDB();

$stmt = $db->query("
    SELECT u.id_user, u.nom, u.prenom, u.email, u.tel, u.adress, u.date_creation,
           c.Points_fidelite, c.solde_wallet,
           v.referance AS matricule,
           (SELECT COUNT(*) FROM reservation WHERE id_client = u.id_user) AS nb_reservations
    FROM utilisateur u
    JOIN client c ON u.id_user = c.id_client
    LEFT JOIN vehicule v ON u.id_user = v.id_client
    WHERE u.role = 'client'
    ORDER BY u.id_user DESC
");
$clients = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikPark Admin - Gestion des Clients</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-header">
            <h2 style="font-size: 1.3rem; font-weight: 800;">GESTION DES COMPTES CLIENTS & FIDÉLITÉ</h2>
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
                    <h2>Clients Inscrits</h2>
                    <p>Attribution manuelle des points de fidélité et gestion des profils</p>
                </div>
            </div>

            <div class="admin-card">
                <table class="custom-table">
                    <thead>
                        <tr>
                            <th>Client</th>
                            <th>Contact</th>
                            <th>Matricule</th>
                            <th>Réservations</th>
                            <th>Points Fidélité</th>
                            <th>Solde Wallet</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($clients)): ?>
                            <tr><td colspan="7" style="text-align: center; color: var(--qp-text-muted);">Aucun client enregistré.</td></tr>
                        <?php else: ?>
                            <?php foreach ($clients as $cl): ?>
                                <tr id="client-row-<?= $cl['id_user'] ?>">
                                    <td>
                                        <strong><?= htmlspecialchars($cl['prenom'] . ' ' . $cl['nom']) ?></strong><br>
                                        <small style="color: var(--qp-text-muted);">Inscrit le <?= substr($cl['date_creation'], 0, 10) ?></small>
                                    </td>
                                    <td>
                                        <?= htmlspecialchars($cl['email']) ?><br>
                                        <small><?= htmlspecialchars($cl['tel'] ?? '--') ?></small>
                                    </td>
                                    <td><code><?= htmlspecialchars($cl['matricule'] ?? 'Non renseigné') ?></code></td>
                                    <td><strong><?= (int)$cl['nb_reservations'] ?></strong></td>
                                    <td>
                                        <span class="badge badge-warning" id="pts-<?= $cl['id_user'] ?>" style="font-size: 0.85rem;">
                                            <i class="fa-solid fa-star"></i> <?= (int)$cl['Points_fidelite'] ?> pts
                                        </span>
                                    </td>
                                    <td><strong style="color: var(--status-success);"><?= formatDT($cl['solde_wallet'] ?? 0) ?></strong></td>
                                    <td>
                                        <div style="display: flex; gap: 8px;">
                                            <button type="button" class="btn-primary" style="padding: 6px 10px; font-size: 0.75rem; background: var(--qp-orange);" onclick="addPoints(<?= $cl['id_user'] ?>, 1)" title="+1 Point de fidélité">
                                                <i class="fa-solid fa-plus"></i> Point
                                            </button>
                                            <button type="button" class="btn-primary" style="padding: 6px 10px; font-size: 0.75rem; background: var(--status-danger);" onclick="deleteClient(<?= $cl['id_user'] ?>)" title="Supprimer le compte">
                                                <i class="fa-solid fa-trash"></i>
                                            </button>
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

    <script>
    async function addPoints(id, pts) {
        const fd = new FormData();
        fd.append('id_client', id);
        fd.append('points', pts);
        fd.append('action', 'add_points');

        try {
            const res = await fetch('../api/manage_points.php', { method: 'POST', body: fd });
            const data = await res.json();
            alert(data.message);
            if (data.success) window.location.reload();
        } catch (e) {
            alert('Erreur.');
        }
    }

    async function deleteClient(id) {
        if (!confirm("Êtes-vous certain de vouloir supprimer ce compte client et toutes ses réservations ?")) return;

        const fd = new FormData();
        fd.append('id_client', id);
        fd.append('action', 'delete_user');

        try {
            const res = await fetch('../api/manage_points.php', { method: 'POST', body: fd });
            const data = await res.json();
            alert(data.message);
            if (data.success) document.getElementById('client-row-' + id).remove();
        } catch (e) {
            alert('Erreur.');
        }
    }
    </script>
    <script src="../assets/js/main.js"></script>
</body>
</html>
