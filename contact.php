<?php
/**
 * Page de Contact & Réclamations
 * Fig. 29 du rapport PFE
 */
$pageTitle = "Contact & Réclamations";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

$currentUser = getCurrentUser();
?>

<div style="max-width: 900px; margin: 40px auto; padding: 0 24px;">
    
    <div style="text-align: center; margin-bottom: 35px;">
        <h1 style="font-size: 2.2rem; font-weight: 800;">Contactez-<span>nous</span></h1>
        <p style="color: var(--qp-text-muted); max-width: 600px; margin: 8px auto 0;">
            Vous avez une question, une suggestion ou une réclamation concernant une réservation ? 
            L'équipe d'administration QuickPark est à votre entière disposition.
        </p>
    </div>

    <div class="contact-box" style="margin-bottom: 40px;">
        <form id="pageContactForm">
            <div class="form-grid">
                <div class="form-group">
                    <label for="cNom">Nom et Prénom *</label>
                    <input type="text" id="cNom" name="nom" class="form-control" placeholder="Votre nom complet" required value="<?= $currentUser ? htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="cEmail">Adresse Email *</label>
                    <input type="email" id="cEmail" name="email" class="form-control" placeholder="exemple@domaine.tn" required value="<?= $currentUser ? htmlspecialchars($currentUser['email']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="cTel">Téléphone</label>
                    <input type="tel" id="cTel" name="telephone" class="form-control" placeholder="+216 XX XXX XXX" value="<?= $currentUser ? htmlspecialchars($currentUser['tel'] ?? '') : '' ?>">
                </div>

                <div class="form-group">
                    <label for="cSujet">Sujet de la demande *</label>
                    <input type="text" id="cSujet" name="sujet" class="form-control" placeholder="Ex: Problème d'accès barrière, Borne EV..." required>
                </div>

                <div class="form-group full">
                    <label for="cMsg">Votre Message *</label>
                    <textarea id="cMsg" name="message" class="form-control" placeholder="Expliquez en détail votre demande..." required style="min-height: 140px;"></textarea>
                </div>
            </div>

            <button type="submit" class="btn-primary" style="width: 100%; padding: 15px; font-size: 1rem;">
                <i class="fa-solid fa-paper-plane"></i> ENVOYER LE MESSAGE
            </button>
        </form>
    </div>

    <!-- COORDONNÉES RAPIDES -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); gap: 20px;">
        <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-md); padding: 20px; text-align: center;">
            <i class="fa-solid fa-location-dot fa-2x" style="color: var(--qp-orange); margin-bottom: 10px;"></i>
            <h4 style="font-size: 1rem;">Adresse</h4>
            <p style="color: var(--qp-text-muted); font-size: 0.85rem; margin-top: 4px;">Tunis Lafayette, Tunisie</p>
        </div>

        <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-md); padding: 20px; text-align: center;">
            <i class="fa-solid fa-phone fa-2x" style="color: var(--qp-orange); margin-bottom: 10px;"></i>
            <h4 style="font-size: 1rem;">Téléphone</h4>
            <p style="color: var(--qp-text-muted); font-size: 0.85rem; margin-top: 4px;">+216 71 000 000 / +216 98 765 432</p>
        </div>

        <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-md); padding: 20px; text-align: center;">
            <i class="fa-solid fa-envelope fa-2x" style="color: var(--qp-orange); margin-bottom: 10px;"></i>
            <h4 style="font-size: 1rem;">Email Support</h4>
            <p style="color: var(--qp-text-muted); font-size: 0.85rem; margin-top: 4px;">QuickPark@gmail.com</p>
        </div>
    </div>

</div>

<script>
document.getElementById('pageContactForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    try {
        const res = await fetch('api/send_message.php', { method: 'POST', body: fd });
        const data = await res.json();
        alert(data.message);
        if (data.success) {
            this.reset();
        }
    } catch (err) {
        alert('Erreur de connexion.');
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
