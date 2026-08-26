<?php
/**
 * Interface Paiement & Facturation
 * Fig. 28 du rapport PFE
 */
$pageTitle = "Paiement & Facturation";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

requireLogin('connexion.php?redirect=paiment.php');

$currentUser = getCurrentUser();
$idClient = (int)$currentUser['id_user'];
$db = getDB();

$ref = isset($_GET['ref']) ? sanitize($_GET['ref']) : '';
$reservation = null;

if (!empty($ref)) {
    $stmt = $db->prepare("
        SELECT r.*, p.nom_parking, p.numero_place, p.zone, p.type_place, p.prix_heure
        FROM reservation r
        JOIN place_parking p ON r.id_parking = p.id_parking
        WHERE r.reference = ? AND r.id_client = ?
        LIMIT 1
    ");
    $stmt->execute([$ref, $idClient]);
    $reservation = $stmt->fetch();
}

// Récupération de l'historique récent des paiements du client
$stmtHistory = $db->prepare("
    SELECT p.*, r.reference, pl.nom_parking, pl.numero_place
    FROM paiement p
    JOIN reservation r ON p.id_reservation = r.id_reservation
    JOIN place_parking pl ON p.id_parking = pl.id_parking
    WHERE r.id_client = ?
    ORDER BY p.date_paiement DESC
    LIMIT 5
");
$stmtHistory->execute([$idClient]);
$recentPayments = $stmtHistory->fetchAll();

require_once __DIR__ . '/includes/header.php';
?>

<div style="max-width: 1200px; margin: 35px auto; padding: 0 24px;">
    
    <div style="margin-bottom: 30px;">
        <h1 style="font-size: 2rem; font-weight: 800;">Paiement & <span style="color: var(--qp-orange);">Facturation</span></h1>
        <p style="color: var(--qp-text-muted);">Gérez votre solde de compte, vos cartes bancaires et téléchargez vos reçus</p>
    </div>

    <div style="display: grid; grid-template-columns: 1fr 380px; gap: 30px;">
        
        <!-- COLONNE GAUCHE : FORMULAIRE DE PAIEMENT & CARTES -->
        <div>
            
            <!-- SOLDE WALLET & RECHARGE -->
            <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); padding: 25px; margin-bottom: 25px; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <span style="font-size: 0.82rem; color: var(--qp-text-muted); text-transform: uppercase; font-weight: 600;">Solde de compte Portefeuille :</span>
                    <div style="font-size: 2.2rem; font-weight: 800; color: #ffffff; margin-top: 4px;" id="displayWalletBalance">
                        <?= formatDT($currentUser['solde_wallet'] ?? 0) ?>
                    </div>
                </div>
                <button type="button" class="btn-primary" onclick="rechargePrompt()" style="background: #334155;">
                    <i class="fa-solid fa-plus-circle"></i> + Recharger le compte
                </button>
            </div>

            <!-- CARTE BANCAIRE ENREGISTRÉE & SAISIE -->
            <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); padding: 30px;">
                <h3 style="font-size: 1.25rem; font-weight: 700; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
                    <span><i class="fa-regular fa-credit-card" style="color: var(--qp-orange);"></i> Cartes de paiement</span>
                    <span style="font-size: 0.8rem; color: var(--status-free);"><i class="fa-solid fa-lock"></i> SSL 256-bit Sécurisé</span>
                </h3>

                <!-- Aperçu Visuel Carte Bancaire Orange (Fig. 28) -->
                <div style="background: linear-gradient(135deg, #f97316 0%, #ea580c 100%); border-radius: var(--radius-md); padding: 25px; max-width: 420px; margin: 0 auto 30px; box-shadow: 0 10px 25px rgba(249, 115, 22, 0.4); color: #ffffff;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 25px;">
                        <i class="fa-solid fa-microchip fa-2x" style="color: #fef08a;"></i>
                        <span style="font-size: 1.4rem; font-weight: 900; font-style: italic;">VISA</span>
                    </div>
                    <div style="font-size: 1.4rem; font-family: monospace; letter-spacing: 3px; margin-bottom: 20px;">
                        •••• •••• •••• 4321
                    </div>
                    <div style="display: flex; justify-content: space-between; font-size: 0.85rem; text-transform: uppercase;">
                        <div>
                            <small style="opacity: 0.8; font-size: 0.65rem;">Titulaire</small><br>
                            <strong><?= htmlspecialchars(strtoupper($currentUser['prenom'] . ' ' . $currentUser['nom'])) ?></strong>
                        </div>
                        <div>
                            <small style="opacity: 0.8; font-size: 0.65rem;">Expire</small><br>
                            <strong>09/28</strong>
                        </div>
                    </div>
                </div>

                <!-- FORMULAIRE DE PAIEMENT -->
                <?php if ($reservation && $reservation['statut_reservation'] === 'en_attente'): ?>
                    <form id="paymentForm">
                        <input type="hidden" name="reference" value="<?= htmlspecialchars($reservation['reference']) ?>">
                        
                        <div style="margin-bottom: 20px;">
                            <label style="font-size: 0.88rem; font-weight: 600; color: #cbd5e1; margin-bottom: 10px; display: block;">Choisissez votre mode de paiement :</label>
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                                <label style="background: var(--qp-bg); border: 2px solid var(--qp-orange); border-radius: var(--radius-md); padding: 15px; cursor: pointer; display: flex; align-items: center; gap: 10px;">
                                    <input type="radio" name="mode_paiement" value="carte" checked>
                                    <span><i class="fa-regular fa-credit-card"></i> Carte Bancaire</span>
                                </label>
                                <label style="background: var(--qp-bg); border: 2px solid var(--qp-border); border-radius: var(--radius-md); padding: 15px; cursor: pointer; display: flex; align-items: center; gap: 10px;">
                                    <input type="radio" name="mode_paiement" value="wallet">
                                    <span><i class="fa-solid fa-wallet"></i> Solde Wallet</span>
                                </label>
                            </div>
                        </div>

                        <div id="cardFields" class="form-grid">
                            <div class="form-group full">
                                <label>Nom sur la carte</label>
                                <input type="text" class="form-control" placeholder="Nom et Prénom" value="<?= htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']) ?>">
                            </div>
                            <div class="form-group full">
                                <label>Numéro de carte</label>
                                <input type="text" class="form-control" placeholder="4152 •••• •••• 4321" value="4152 7890 1234 4321">
                            </div>
                            <div class="form-group">
                                <label>Date d'expiration</label>
                                <input type="text" class="form-control" placeholder="MM/AA" value="09/28">
                            </div>
                            <div class="form-group">
                                <label>Code de sécurité (CVV)</label>
                                <input type="password" class="form-control" placeholder="•••" value="789" maxlength="4">
                            </div>
                        </div>

                        <button type="submit" class="btn-primary" style="width: 100%; padding: 16px; font-size: 1.1rem; margin-top: 10px;">
                            <i class="fa-solid fa-lock"></i> PAYER <?= formatDT($reservation['montant_total']) ?> MAINTENANT
                        </button>
                    </form>
                <?php else: ?>
                    <div style="text-align: center; padding: 20px; color: var(--qp-text-muted);">
                        <p>Aucune réservation en attente de paiement immédiat.</p>
                        <a href="recherche.php" class="btn-primary" style="display: inline-block; margin-top: 15px;">
                            <i class="fa-solid fa-square-parking"></i> Nouvelle Réservation
                        </a>
                    </div>
                <?php endif; ?>

            </div>

        </div>

        <!-- COLONNE DROITE : RÉCAPITULATIF & HISTORIQUE RÉCENT (Fig. 28) -->
        <div>
            
            <?php if ($reservation): ?>
                <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); padding: 25px; margin-bottom: 25px;">
                    <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 15px; border-bottom: 1px solid var(--qp-border); padding-bottom: 10px;">
                        <i class="fa-solid fa-file-invoice-dollar" style="color: var(--qp-orange);"></i> Récapitulatif
                    </h3>
                    <div class="calc-row">
                        <span>Référence :</span>
                        <strong style="color: var(--qp-orange); font-family: monospace;"><?= htmlspecialchars($reservation['reference']) ?></strong>
                    </div>
                    <div class="calc-row">
                        <span>Parking :</span>
                        <span><?= htmlspecialchars($reservation['nom_parking']) ?></span>
                    </div>
                    <div class="calc-row">
                        <span>Place :</span>
                        <span><strong><?= htmlspecialchars($reservation['numero_place']) ?></strong> (<?= htmlspecialchars($reservation['zone']) ?>)</span>
                    </div>
                    <div class="calc-row">
                        <span>Durée :</span>
                        <span><?= (float)$reservation['duree_heures'] ?> heure(s)</span>
                    </div>
                    <div class="calc-row total">
                        <span>Total à régler :</span>
                        <span><?= formatDT($reservation['montant_total']) ?></span>
                    </div>
                </div>
            <?php endif; ?>

            <!-- HISTORIQUE RÉCENT (Fig. 28) -->
            <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); padding: 25px;">
                <h3 style="font-size: 1.15rem; font-weight: 700; margin-bottom: 15px; border-bottom: 1px solid var(--qp-border); padding-bottom: 10px;">
                    <i class="fa-solid fa-clock-rotate-left"></i> Historique Récent
                </h3>

                <?php if (empty($recentPayments)): ?>
                    <p style="color: var(--qp-text-muted); font-size: 0.85rem;">Aucune transaction enregistrée.</p>
                <?php else: ?>
                    <div style="display: grid; gap: 14px;">
                        <?php foreach ($recentPayments as $pay): ?>
                            <div style="padding-bottom: 12px; border-bottom: 1px solid rgba(255,255,255,0.05); display: flex; justify-content: space-between; align-items: center;">
                                <div>
                                    <strong style="font-size: 0.9rem; color: #ffffff;">Réservation Place <?= htmlspecialchars($pay['numero_place']) ?></strong>
                                    <div style="font-size: 0.75rem; color: var(--qp-text-muted);"><?= htmlspecialchars($pay['date_paiement']) ?></div>
                                </div>
                                <div style="font-weight: 800; color: #f87171; font-size: 0.95rem;">
                                    - <?= formatDT($pay['montant']) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </div>

    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const pForm = document.getElementById('paymentForm');
    if (pForm) {
        pForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const fd = new FormData(this);

            try {
                const res = await fetch('api/process_payment.php', {
                    method: 'POST',
                    body: fd
                });
                const data = await res.json();
                
                if (data.success) {
                    alert(data.message);
                    window.location.href = data.redirect_url;
                } else {
                    alert(data.message || 'Erreur lors du paiement.');
                }
            } catch (err) {
                alert('Erreur réseau lors de la transaction.');
            }
        });
    }
});

async function rechargePrompt() {
    const montant = prompt("Entrez le montant en Dinars Tunisiens (DT) à recharger :", "20.000");
    if (!montant || isNaN(montant) || parseFloat(montant) <= 0) return;

    const fd = new FormData();
    fd.append('montant', montant);

    try {
        const res = await fetch('api/recharge_wallet.php', {
            method: 'POST',
            body: fd
        });
        const data = await res.json();
        if (data.success) {
            alert(data.message);
            document.getElementById('displayWalletBalance').innerText = data.nouveau_solde;
        } else {
            alert(data.message);
        }
    } catch (err) {
        alert('Erreur lors du rechargement.');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
