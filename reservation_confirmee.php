<?php
/**
 * Confirmation de Réservation (Fig. 23 du rapport PFE)
 */
$pageTitle = "Réservation Confirmée";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

requireLogin();

$ref = isset($_GET['ref']) ? sanitize($_GET['ref']) : '';
if (empty($ref)) {
    header('Location: profil.php');
    exit;
}

require_once __DIR__ . '/includes/header.php';
?>

<div class="modal-backdrop" style="position: relative; min-height: 70vh; background: transparent; padding: 40px 20px;">
    <div class="modal-content-card">
        
        <div style="width: 80px; height: 80px; border-radius: 50%; background: rgba(16, 185, 129, 0.15); color: var(--status-free); display: flex; align-items: center; justify-content: center; font-size: 2.5rem; margin: 0 auto 20px; border: 2px solid var(--status-free);">
            <i class="fa-solid fa-car-side"></i>
        </div>

        <h2 style="font-size: 1.8rem; font-weight: 800; margin-bottom: 8px;">Réservation confirmée</h2>
        <p style="color: var(--qp-text-muted); font-size: 1rem; margin-bottom: 25px;">Votre place a été réservée avec succès !</p>
        
        <div style="background: var(--qp-bg); border: 1px dashed var(--qp-border); border-radius: var(--radius-md); padding: 15px; margin-bottom: 30px;">
            <span style="font-size: 0.82rem; color: var(--qp-text-muted); text-transform: uppercase;">Référence Unique :</span>
            <div style="font-family: monospace; font-size: 1.15rem; font-weight: 800; color: var(--qp-orange); margin-top: 4px;">
                <?= htmlspecialchars($ref) ?>
            </div>
        </div>

        <div style="display: flex; gap: 15px;">
            <a href="ticket.php?ref=<?= urlencode($ref) ?>" class="btn-primary" style="flex: 1;">
                <i class="fa-solid fa-qrcode"></i> VOIR LE TICKET & QR CODE
            </a>
            <a href="profil.php" class="btn-primary" style="background: #334155; flex: 1;">
                <i class="fa-solid fa-user"></i> MON PROFIL
            </a>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
