<?php
/**
 * Interface Mes Réservations & Tickets Numériques avec QR Code
 * Fig. 27 du rapport PFE
 */
$pageTitle = "Mon Ticket Numérique";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

requireLogin('connexion.php?redirect=ticket.php');

$currentUser = getCurrentUser();
$idClient = (int)$currentUser['id_user'];
$db = getDB();

$ref = isset($_GET['ref']) ? sanitize($_GET['ref']) : '';

if (!empty($ref)) {
    $stmt = $db->prepare("
        SELECT r.*, p.nom_parking, p.adresse, p.zone, p.numero_place, p.type_place,
               u.nom, u.prenom, u.email,
               v.referance AS matricule, v.marque, v.modele
        FROM reservation r
        JOIN place_parking p ON r.id_parking = p.id_parking
        JOIN utilisateur u ON r.id_client = u.id_user
        LEFT JOIN vehicule v ON u.id_user = v.id_client
        WHERE r.reference = ? AND r.id_client = ?
        LIMIT 1
    ");
    $stmt->execute([$ref, $idClient]);
} else {
    $stmt = $db->prepare("
        SELECT r.*, p.nom_parking, p.adresse, p.zone, p.numero_place, p.type_place,
               u.nom, u.prenom, u.email,
               v.referance AS matricule, v.marque, v.modele
        FROM reservation r
        JOIN place_parking p ON r.id_parking = p.id_parking
        JOIN utilisateur u ON r.id_client = u.id_user
        LEFT JOIN vehicule v ON u.id_user = v.id_client
        WHERE r.id_client = ? AND r.statut_reservation = 'confirmee'
        ORDER BY r.id_reservation DESC
        LIMIT 1
    ");
    $stmt->execute([$idClient]);
}
$ticket = $stmt->fetch();

// Récupération de l'historique complet des tickets
$stmtHistory = $db->prepare("
    SELECT r.*, p.nom_parking, p.numero_place, p.zone
    FROM reservation r
    JOIN place_parking p ON r.id_parking = p.id_parking
    WHERE r.id_client = ?
    ORDER BY r.id_reservation DESC
");
$stmtHistory->execute([$idClient]);
$allReservations = $stmtHistory->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 1000px; margin: 35px auto; padding: 0 24px;">
    
    <div style="margin-bottom: 30px; display: flex; justify-content: space-between; align-items: center;">
        <div>
            <h1 style="font-size: 2rem; font-weight: 800;">Mes Réservations & <span style="color: var(--qp-orange);">Tickets</span></h1>
            <p style="color: var(--qp-text-muted);">Présentez le QR Code à la borne d'entrée du parking pour ouvrir la barrière</p>
        </div>
        <a href="recherche.php" class="btn-primary"><i class="fa-solid fa-plus"></i> Nouvelle Place</a>
    </div>

    <?php if (!$ticket): ?>
        <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); padding: 50px; text-align: center;">
            <i class="fa-solid fa-ticket-simple fa-3x" style="color: var(--qp-text-muted); margin-bottom: 15px;"></i>
            <h3>Aucun ticket actif</h3>
            <p style="color: var(--qp-text-muted); margin: 10px 0 20px;">Vous n'avez pas de ticket confirmé actuellement.</p>
            <a href="recherche.php" class="btn-primary">Réserver un emplacement</a>
        </div>
    <?php else: ?>

        <!-- TICKET NUMÉRIQUE PRINCIPAL (Fig. 27) -->
        <div class="ticket-wrapper" id="printableTicket">
            
            <div class="ticket-header-top">
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span class="p-icon">P</span>
                    <span style="font-weight: 800; font-size: 1.2rem;">Quik<span style="color: var(--qp-orange);">Park</span> Pass</span>
                </div>
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span class="badge badge-success" style="font-size: 0.82rem; padding: 6px 12px;">
                        <i class="fa-solid fa-circle-check"></i> CONFIRMÉ
                    </span>
                    <span style="font-family: monospace; font-weight: 800; color: var(--qp-orange); font-size: 1.1rem;">
                        #<?= htmlspecialchars(substr($ticket['reference'], -7)) ?>
                    </span>
                </div>
            </div>

            <div class="ticket-body">
                <div>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                        <div>
                            <small style="color: var(--qp-text-muted); font-size: 0.75rem; text-transform: uppercase;">Emplacement</small>
                            <div style="font-size: 1.15rem; font-weight: 800; color: #ffffff;">
                                <?= htmlspecialchars($ticket['zone']) ?> / Place <?= htmlspecialchars($ticket['numero_place']) ?>
                            </div>
                        </div>
                        <div>
                            <small style="color: var(--qp-text-muted); font-size: 0.75rem; text-transform: uppercase;">Parking</small>
                            <div style="font-size: 1rem; font-weight: 700; color: #cbd5e1;">
                                <?= htmlspecialchars($ticket['nom_parking']) ?>
                            </div>
                        </div>
                    </div>

                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px; margin-bottom: 20px;">
                        <div>
                            <small style="color: var(--qp-text-muted); font-size: 0.75rem; text-transform: uppercase;">Horaires d'Accès</small>
                            <div style="font-weight: 700; color: #ffffff;">
                                <?= htmlspecialchars(substr($ticket['heure_debut'], 0, 5)) ?> - <?= htmlspecialchars(substr($ticket['heure_fin'], 0, 5)) ?>
                            </div>
                            <small style="color: var(--qp-text-muted);"><?= htmlspecialchars($ticket['date_reservation']) ?></small>
                        </div>
                        <div>
                            <small style="color: var(--qp-text-muted); font-size: 0.75rem; text-transform: uppercase;">Véhicule</small>
                            <div style="font-weight: 700; color: #ffffff;">
                                <?= htmlspecialchars($ticket['matricule'] ?? '123 TUN 4567') ?>
                            </div>
                            <small style="color: var(--qp-text-muted);"><?= htmlspecialchars($ticket['marque'] ?? 'Auto') ?></small>
                        </div>
                    </div>

                    <div>
                        <small style="color: var(--qp-text-muted); font-size: 0.75rem; text-transform: uppercase;">Montant Réglé</small>
                        <div style="font-size: 1.3rem; font-weight: 800; color: var(--qp-orange);">
                            <?= formatDT($ticket['montant_total']) ?>
                        </div>
                    </div>
                </div>

                <!-- CONTENEUR DU QR CODE (Fig. 27) -->
                <div class="qr-container">
                    <div id="qrcodeBox"></div>
                    <small style="color: #0b0f19; font-weight: 700; margin-top: 8px; font-size: 0.7rem;">SCAN ACCÈS BORNE</small>
                </div>
            </div>

            <div class="ticket-actions-bar">
                <button type="button" class="btn-primary" onclick="window.print()" style="padding: 10px 20px; font-size: 0.9rem;">
                    <i class="fa-solid fa-download"></i> Télécharger / Imprimer PDF
                </button>
                <button type="button" class="btn-cancel-res" style="padding: 10px 18px; font-size: 0.85rem;" onclick="quitterPlace('<?= htmlspecialchars($ticket['reference']) ?>')">
                    <i class="fa-solid fa-right-from-bracket"></i> Quitter / Libérer la place
                </button>
            </div>

        </div>

    <?php endif; ?>

    <!-- HISTORIQUE DES STATIONNEMENTS (Fig. 27 bas de page) -->
    <div style="margin-top: 45px;">
        <h3 style="font-size: 1.3rem; font-weight: 700; margin-bottom: 18px;"><i class="fa-solid fa-history"></i> Historique de mes stationnements</h3>
        
        <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); overflow: hidden;">
            <table class="custom-table">
                <thead>
                    <tr>
                        <th>Référence</th>
                        <th>Parking / Place</th>
                        <th>Date & Heures</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($allReservations)): ?>
                        <tr><td colspan="6" style="text-align: center; color: var(--qp-text-muted);">Aucun historique.</td></tr>
                    <?php else: ?>
                        <?php foreach ($allReservations as $r): ?>
                            <tr>
                                <td style="font-family: monospace; font-weight: 700; color: var(--qp-orange);">
                                    #<?= htmlspecialchars(substr($r['reference'], -7)) ?>
                                </td>
                                <td><strong><?= htmlspecialchars($r['nom_parking']) ?></strong> (<?= htmlspecialchars($r['numero_place']) ?>)</td>
                                <td><?= htmlspecialchars($r['date_reservation']) ?> (<?= substr($r['heure_debut'], 0, 5) ?> - <?= substr($r['heure_fin'], 0, 5) ?>)</td>
                                <td><strong><?= formatDT($r['montant_total']) ?></strong></td>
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
                                    <a href="ticket.php?ref=<?= urlencode($r['reference']) ?>" style="color: var(--qp-orange); font-weight: 600;">
                                        <i class="fa-solid fa-eye"></i> Ticket
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- QR Code JS -->
<script src="assets/js/qrcode.min.js"></script>
<script>
<?php if ($ticket): ?>
document.addEventListener('DOMContentLoaded', () => {
    const qrData = "QUICKPARK:REF=<?= $ticket['reference'] ?>;PLACE=<?= $ticket['numero_place'] ?>;DATE=<?= $ticket['date_reservation'] ?>;CLIENT=<?= urlencode($ticket['prenom'] . ' ' . $ticket['nom']) ?>";
    new QRCode(document.getElementById("qrcodeBox"), {
        text: qrData,
        width: 140,
        height: 140
    });
});
<?php endif; ?>

async function quitterPlace(ref) {
    if (!confirm("Voulez-vous marquer votre stationnement comme terminé et libérer la place ?")) return;

    const fd = new FormData();
    fd.append('reference', ref);
    fd.append('action_type', 'quitter');

    try {
        const res = await fetch('api/cancel_reservation.php', { method: 'POST', body: fd });
        const data = await res.json();
        alert(data.message);
        window.location.reload();
    } catch (err) {
        alert('Erreur serveur.');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
