<?php
/**
 * Interface Profil Client & Fidélité
 * Fig. 26 du rapport PFE
 */
$pageTitle = "Mon Profil Client";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

requireClient('connexion.php?redirect=profil.php');

$currentUser = getCurrentUser();
$idClient = (int)$currentUser['id_user'];
$db = getDB();

$msgSuccess = null;
$msgError = null;

// Traitement de la mise à jour des informations
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_profile') {
    $nom = sanitize($_POST['nom'] ?? '');
    $prenom = sanitize($_POST['prenom'] ?? '');
    $tel = sanitize($_POST['tel'] ?? '');
    $adresse = sanitize($_POST['adresse'] ?? '');
    $matricule = sanitize($_POST['matricule'] ?? '');
    $newPwd = $_POST['new_password'] ?? '';

    try {
        $db->beginTransaction();

        $stmtUser = $db->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, tel = ?, adress = ? WHERE id_user = ?");
        $stmtUser->execute([$nom, $prenom, $tel, $adresse, $idClient]);

        // Mise à jour du véhicule
        $stmtVeh = $db->prepare("SELECT id_vehicule FROM vehicule WHERE id_client = ? LIMIT 1");
        $stmtVeh->execute([$idClient]);
        if ($stmtVeh->fetch()) {
            $stmtUpdVeh = $db->prepare("UPDATE vehicule SET referance = ? WHERE id_client = ?");
            $stmtUpdVeh->execute([$matricule, $idClient]);
        } else {
            $stmtInsVeh = $db->prepare("INSERT INTO vehicule (id_client, referance) VALUES (?, ?)");
            $stmtInsVeh->execute([$idClient, $matricule]);
        }

        // Changement de mot de passe facultatif
        if (!empty($newPwd)) {
            $hash = password_hash($newPwd, PASSWORD_BCRYPT);
            $stmtPwd = $db->prepare("UPDATE utilisateur SET mot_de_passe = ? WHERE id_user = ?");
            $stmtPwd->execute([$hash, $idClient]);
        }

        $db->commit();
        $msgSuccess = "Vos informations ont été mises à jour avec succès !";
        // Recharger les données à jour
        $currentUser = getCurrentUser();
    } catch (Exception $e) {
        if ($db->inTransaction()) $db->rollBack();
        $msgError = "Erreur lors de la mise à jour : " . $e->getMessage();
    }
}

// Calcul des points de fidélité
$points = (int)($currentUser['Points_fidelite'] ?? 7);
$targetPoints = 10;
$percentage = min(100, ($points / $targetPoints) * 100);
$remaining = max(0, $targetPoints - $points);

// Récupération des réservations récentes
$stmtRes = $db->prepare("
    SELECT r.*, p.nom_parking, p.numero_place, p.zone
    FROM reservation r
    JOIN place_parking p ON r.id_parking = p.id_parking
    WHERE r.id_client = ?
    ORDER BY r.id_reservation DESC
    LIMIT 5
");
$stmtRes->execute([$idClient]);
$recentList = $stmtRes->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div class="profile-layout">
    
    <!-- COLONNE GAUCHE (Avatar, Solde Wallet - Fig. 26) -->
    <div class="profile-card-left">
        <div class="avatar-circle">
            <i class="fa-solid fa-user"></i>
        </div>

        <h2 style="font-size: 1.4rem; font-weight: 800;"><?= htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']) ?></h2>
        <p style="color: var(--qp-text-muted); font-size: 0.85rem; margin-top: 4px;"><?= htmlspecialchars($currentUser['email']) ?></p>

        <!-- CARTE SOLDE WALLET -->
        <div class="wallet-card">
            <span style="font-size: 0.75rem; color: var(--qp-text-muted); text-transform: uppercase; font-weight: 700;">MON SOLDE WALLET</span>
            <div style="font-size: 1.8rem; font-weight: 800; color: #ffffff; margin: 8px 0;" id="profWallet">
                <?= formatDT($currentUser['solde_wallet'] ?? 24.500) ?>
            </div>
            <button type="button" class="btn-primary" onclick="rechargeWallet()" style="width: 100%; padding: 8px; font-size: 0.85rem; background: var(--qp-orange);">
                <i class="fa-solid fa-wallet"></i> + Recharger ma Carte
            </button>
        </div>

        <div style="text-align: left; font-size: 0.85rem; color: var(--qp-text-muted); border-top: 1px solid var(--qp-border); padding-top: 15px;">
            <p><i class="fa-solid fa-car" style="color: var(--qp-orange);"></i> Matricule : <strong><?= htmlspecialchars($currentUser['matricule_vehicule'] ?? '123 TUN 4567') ?></strong></p>
            <p style="margin-top: 8px;"><i class="fa-solid fa-phone" style="color: var(--qp-orange);"></i> Tél : <strong><?= htmlspecialchars($currentUser['tel'] ?? '+216 -- --- ---') ?></strong></p>
        </div>
    </div>

    <!-- COLONNE DROITE (Programme Fidélité & Formulaire - Fig. 26) -->
    <div>
        
        <?php if ($msgSuccess): ?>
            <div class="alert alert-success" style="margin-bottom: 20px;">
                <i class="fa-solid fa-circle-check"></i>
                <span><?= htmlspecialchars($msgSuccess) ?></span>
            </div>
        <?php endif; ?>

        <?php if ($msgError): ?>
            <div class="alert alert-danger" style="margin-bottom: 20px;">
                <i class="fa-solid fa-circle-xmark"></i>
                <span><?= htmlspecialchars($msgError) ?></span>
            </div>
        <?php endif; ?>

        <!-- 1. BLOC PROGRAMME DE FIDÉLITÉ (Fig. 26) -->
        <div class="loyalty-progress-box">
            <div style="display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-size: 1.15rem; font-weight: 700; display: flex; align-items: center; gap: 8px;">
                    <i class="fa-solid fa-gift" style="color: var(--qp-orange);"></i> Programme de Fidélité QuikPark
                </h3>
                <span style="font-weight: 800; color: var(--qp-orange); font-size: 1.1rem;"><?= $points ?> / <?= $targetPoints ?> réservations</span>
            </div>

            <div class="progress-bar-bg">
                <div class="progress-bar-fill" style="width: <?= $percentage ?>%;"></div>
            </div>

            <p style="color: var(--qp-text-muted); font-size: 0.85rem;">
                <?php if ($remaining > 0): ?>
                    Plus que <strong><?= $remaining ?> réservation(s)</strong> avant de débloquer votre réduction automatique de 20% sur votre prochain ticket !
                <?php else: ?>
                    <span style="color: var(--status-free); font-weight: 700;">Félicitations ! Vous avez débloqué 20% de réduction sur votre prochain stationnement (Code: <code>FIDEL-QP20</code>).</span>
                <?php endif; ?>
            </p>
        </div>

        <!-- 2. BLOC MES INFORMATIONS (Fig. 26) -->
        <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); padding: 30px; margin-bottom: 30px;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 20px; border-bottom: 1px solid var(--qp-border); padding-bottom: 10px;">
                <i class="fa-solid fa-id-card" style="color: var(--qp-orange);"></i> Mes Informations Personnelles
            </h3>

            <form action="profil.php" method="POST">
                <input type="hidden" name="action" value="update_profile">

                <div class="form-grid">
                    <div class="form-group">
                        <label>Prénom</label>
                        <input type="text" name="prenom" class="form-control" required value="<?= htmlspecialchars($currentUser['prenom']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Nom</label>
                        <input type="text" name="nom" class="form-control" required value="<?= htmlspecialchars($currentUser['nom']) ?>">
                    </div>
                    <div class="form-group">
                        <label>Numéro de Téléphone</label>
                        <input type="tel" name="tel" class="form-control" value="<?= htmlspecialchars($currentUser['tel'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>Numéro d'immatriculation</label>
                        <input type="text" name="matricule" class="form-control" placeholder="Ex: 123 TUN 4567" value="<?= htmlspecialchars($currentUser['matricule_vehicule'] ?? '123 TUN 4567') ?>">
                    </div>
                    <div class="form-group full">
                        <label>Adresse de résidence</label>
                        <input type="text" name="adresse" class="form-control" value="<?= htmlspecialchars($currentUser['adress'] ?? '') ?>">
                    </div>
                    <div class="form-group full">
                        <label>Nouveau mot de passe (laisser vide pour ne pas modifier)</label>
                        <input type="password" name="new_password" class="form-control" placeholder="••••••••">
                    </div>
                </div>

                <div style="text-align: right;">
                    <button type="submit" class="btn-primary" style="padding: 12px 25px;">
                        <i class="fa-solid fa-floppy-disk"></i> Mettre à jour le profil
                    </button>
                </div>
            </form>
        </div>

        <!-- 3. BLOC RÉSERVATIONS RÉCENTES (Fig. 26) -->
        <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); padding: 30px;">
            <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 15px; border-bottom: 1px solid var(--qp-border); padding-bottom: 10px;">
                <i class="fa-solid fa-list-check" style="color: var(--qp-orange);"></i> Réservations Récentes
            </h3>

            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Date</th>
                        <th>Zone / Place</th>
                        <th>Durée</th>
                        <th>Montant</th>
                        <th>Statut</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentList)): ?>
                        <tr><td colspan="5" style="text-align: center; color: var(--qp-text-muted);">Aucune réservation récente.</td></tr>
                    <?php else: ?>
                        <?php foreach ($recentList as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['date_reservation']) ?></td>
                                <td><strong><?= htmlspecialchars($item['zone']) ?></strong> - Place <?= htmlspecialchars($item['numero_place']) ?></td>
                                <td><?= (float)$item['duree_heures'] ?> heure(s)</td>
                                <td><strong style="color: var(--qp-orange);"><?= formatDT($item['montant_total']) ?></strong></td>
                                <td>
                                    <?php if ($item['statut_reservation'] === 'confirmee'): ?>
                                        <span class="badge badge-success">Confirmée</span>
                                    <?php elseif ($item['statut_reservation'] === 'en_attente'): ?>
                                        <span class="badge badge-warning">En attente</span>
                                    <?php elseif ($item['statut_reservation'] === 'terminee'): ?>
                                        <span class="badge badge-info">Terminée</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Annulée</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</div>

<script>
async function rechargeWallet() {
    const val = prompt("Montant à recharger sur votre portefeuille (DT) :", "20.000");
    if (!val || isNaN(val) || parseFloat(val) <= 0) return;

    const fd = new FormData();
    fd.append('montant', val);

    try {
        const res = await fetch('api/recharge_wallet.php', { method: 'POST', body: fd });
        const data = await res.json();
        alert(data.message);
        if (data.success) {
            document.getElementById('profWallet').innerText = data.nouveau_solde;
        }
    } catch (e) {
        alert('Erreur de communication.');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
