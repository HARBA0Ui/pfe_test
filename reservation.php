<?php
/**
 * Interface Mes Réservations & Compte à Rebours de Confirmation
 * Fig. 24 du rapport PFE
 */
$pageTitle = "Mes Réservations";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

requireLogin('connexion.php?redirect=reservation.php');

$currentUser = getCurrentUser();
$idClient = (int)$currentUser['id_user'];
$db = getDB();

$ref = isset($_GET['ref']) ? sanitize($_GET['ref']) : '';

// Recherche de la réservation demandée ou de la plus récente
if (!empty($ref)) {
    $stmt = $db->prepare("
        SELECT r.*, p.nom_parking, p.adresse, p.zone, p.numero_place, p.type_place, p.prix_heure
        FROM reservation r
        JOIN place_parking p ON r.id_parking = p.id_parking
        WHERE r.reference = ? AND r.id_client = ?
        LIMIT 1
    ");
    $stmt->execute([$ref, $idClient]);
} else {
    $stmt = $db->prepare("
        SELECT r.*, p.nom_parking, p.adresse, p.zone, p.numero_place, p.type_place, p.prix_heure
        FROM reservation r
        JOIN place_parking p ON r.id_parking = p.id_parking
        WHERE r.id_client = ?
        ORDER BY r.id_reservation DESC
        LIMIT 1
    ");
    $stmt->execute([$idClient]);
}
$currentRes = $stmt->fetch();

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 900px; margin: 40px auto; padding: 0 20px;">
    
    <div style="text-align: center; margin-bottom: 30px;">
        <h1 style="font-size: 2.2rem; font-weight: 800;">Mes <span style="color: var(--qp-orange);">Réservations</span></h1>
        <p style="color: var(--qp-text-muted);">Suivez et gérez l'état de votre réservation en cours</p>
    </div>

    <?php if (!$currentRes): ?>
        <div class="reservation-card-box" style="text-align: center; padding: 60px 30px;">
            <i class="fa-solid fa-calendar-xmark fa-3x" style="color: var(--qp-text-muted); margin-bottom: 20px;"></i>
            <h3>Aucune réservation en cours</h3>
            <p style="color: var(--qp-text-muted); margin: 15px 0 25px;">Vous n'avez pas de réservation active pour le moment.</p>
            <a href="recherche.php" class="btn-primary"><i class="fa-solid fa-square-parking"></i> Trouver et Réserver une place</a>
        </div>
    <?php else: ?>

        <div class="reservation-card-box">
            
            <!-- ALERTE DE CONFIRMATION OBLIGATOIRE (RÈGLE 2 HEURES - Fig. 24) -->
            <?php if ($currentRes['statut_reservation'] === 'en_attente'): ?>
                <div class="warning-countdown-box">
                    <i class="fa-solid fa-triangle-exclamation fa-2x" style="color: var(--status-reserved);"></i>
                    <div style="flex: 1;">
                        <strong>⚠️ Confirmation Obligatoire :</strong>
                        <p style="font-size: 0.9rem; margin-top: 4px;">
                            Votre réservation (Réf: <strong><?= htmlspecialchars($currentRes['reference']) ?></strong>) n'est pas encore confirmée. 
                            Elle sera <strong>automatiquement annulée et la place libérée</strong> après expiration du délai.
                        </p>
                    </div>
                    <div class="timer-val" id="countdownTimer">02:00:00</div>
                </div>
            <?php elseif ($currentRes['statut_reservation'] === 'confirmee'): ?>
                <div class="alert alert-success" style="margin-bottom: 25px;">
                    <i class="fa-solid fa-circle-check fa-lg"></i>
                    <div>
                        <strong>Réservation Confirmée & Payée !</strong><br>
                        Votre place vous est réservée. Votre ticket numérique avec QR Code d'accès est prêt.
                    </div>
                    <a href="ticket.php?ref=<?= urlencode($currentRes['reference']) ?>" class="btn-primary" style="margin-left: auto; padding: 8px 16px; font-size: 0.88rem;">
                        <i class="fa-solid fa-qrcode"></i> Voir mon Ticket
                    </a>
                </div>
            <?php elseif ($currentRes['statut_reservation'] === 'terminee'): ?>
                <div class="alert alert-info" style="margin-bottom: 25px;">
                    <i class="fa-solid fa-flag-checkered fa-lg"></i>
                    <span>Stationnement terminé. Place libérée.</span>
                </div>
            <?php else: ?>
                <div class="alert alert-danger" style="margin-bottom: 25px;">
                    <i class="fa-solid fa-ban fa-lg"></i>
                    <span>Cette réservation a été annulée.</span>
                </div>
            <?php endif; ?>

            <!-- DÉTAILS DE LA RÉSERVATION (Fig. 24) -->
            <div style="margin-bottom: 25px;">
                <h3 style="font-size: 1.35rem; font-weight: 700; color: #ffffff; display: flex; align-items: center; gap: 10px;">
                    <i class="fa-solid fa-location-dot" style="color: var(--qp-orange);"></i> 
                    PARKING : <?= htmlspecialchars($currentRes['nom_parking']) ?>
                </h3>
                <p style="color: var(--qp-text-muted); font-size: 0.88rem; margin-top: 4px;"><?= htmlspecialchars($currentRes['adresse']) ?></p>
            </div>

            <div class="res-info-list">
                <div class="res-info-row">
                    <span>Référence Unique :</span>
                    <strong style="color: var(--qp-orange); font-family: monospace; font-size: 1rem;"><?= htmlspecialchars($currentRes['reference']) ?></strong>
                </div>
                <div class="res-info-row">
                    <span>Emplacement :</span>
                    <span><strong><?= htmlspecialchars($currentRes['zone']) ?></strong> — Place <strong><?= htmlspecialchars($currentRes['numero_place']) ?></strong> (<?= strtoupper($currentRes['type_place']) ?>)</span>
                </div>
                <div class="res-info-row">
                    <span>Date & Heure Début :</span>
                    <span><?= htmlspecialchars($currentRes['date_reservation']) ?> à <?= htmlspecialchars(substr($currentRes['heure_debut'], 0, 5)) ?></span>
                </div>
                <div class="res-info-row">
                    <span>Durée Prévue :</span>
                    <span><?= (float)$currentRes['duree_heures'] ?> heure(s) (Jusqu'à <?= htmlspecialchars(substr($currentRes['heure_fin'], 0, 5)) ?>)</span>
                </div>
                <div class="res-info-row">
                    <span>Prix / h :</span>
                    <span><?= formatDT($currentRes['prix_heure']) ?></span>
                </div>
                <div class="res-info-row" style="border-top: 1px solid var(--qp-border); padding-top: 12px; margin-top: 6px;">
                    <span style="font-size: 1.15rem; font-weight: 700; color: #ffffff;">Montant Total :</span>
                    <span style="font-size: 1.3rem; font-weight: 800; color: var(--qp-orange);"><?= formatDT($currentRes['montant_total']) ?></span>
                </div>
            </div>

            <!-- BOUTONS D'ACTION (Fig. 24 : Annuler, Quitter, Paiement) -->
            <?php if ($currentRes['statut_reservation'] === 'en_attente'): ?>
                <div class="action-buttons-group">
                    <a href="paiment.php?ref=<?= urlencode($currentRes['reference']) ?>" class="btn-confirm-pay">
                        <i class="fa-solid fa-credit-card"></i> CONFIRMER & PAYER (<?= formatDT($currentRes['montant_total']) ?>)
                    </a>
                    <button type="button" class="btn-cancel-res" onclick="cancelReservation('<?= htmlspecialchars($currentRes['reference']) ?>', 'annuler')">
                        <i class="fa-solid fa-xmark"></i> Annuler
                    </button>
                    <button type="button" class="btn-cancel-res" style="color: #cbd5e1; border-color: var(--qp-border);" onclick="cancelReservation('<?= htmlspecialchars($currentRes['reference']) ?>', 'quitter')">
                        <i class="fa-solid fa-door-open"></i> Quitter
                    </button>
                </div>
            <?php elseif ($currentRes['statut_reservation'] === 'confirmee'): ?>
                <div class="action-buttons-group">
                    <a href="ticket.php?ref=<?= urlencode($currentRes['reference']) ?>" class="btn-confirm-pay">
                        <i class="fa-solid fa-qrcode"></i> AFFICHER LE TICKET DE CONTRÔLE
                    </a>
                    <button type="button" class="btn-cancel-res" style="color: #cbd5e1; border-color: var(--qp-border);" onclick="cancelReservation('<?= htmlspecialchars($currentRes['reference']) ?>', 'quitter')">
                        <i class="fa-solid fa-right-from-bracket"></i> Libérer la Place (Quitter)
                    </button>
                </div>
            <?php else: ?>
                <div style="text-align: center;">
                    <a href="recherche.php" class="btn-primary"><i class="fa-solid fa-plus"></i> Nouvelle Réservation</a>
                </div>
            <?php endif; ?>

        </div>

    <?php endif; ?>

</div>

<!-- Script Timer 2h -->
<script src="assets/js/timer.js"></script>
<script>
<?php if ($currentRes && $currentRes['statut_reservation'] === 'en_attente'): ?>
document.addEventListener('DOMContentLoaded', () => {
    initReservationCountdown("<?= $currentRes['date_creation'] ?>", 2, 'countdownTimer');
});
<?php endif; ?>

async function cancelReservation(ref, actionType) {
    const confirmMsg = (actionType === 'quitter') 
        ? "Voulez-vous quitter et libérer la place réservée ?" 
        : "Êtes-vous sûr de vouloir annuler votre réservation ?";
    
    if (!confirm(confirmMsg)) return;

    const fd = new FormData();
    fd.append('reference', ref);
    fd.append('action_type', actionType);

    try {
        const res = await fetch('api/cancel_reservation.php', {
            method: 'POST',
            body: fd
        });
        const data = await res.json();
        alert(data.message);
        if (data.success) {
            window.location.href = 'recherche.php';
        }
    } catch (err) {
        alert('Erreur de communication avec le serveur.');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
