<?php
/**
 * Page d'Accueil QuickPark
 * Fig. 21 du rapport PFE
 */
$pageTitle = "Accueil - Supervision & Réservation de Parking";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';

// Récupération rapide des statistiques réelles pour le Hero
try {
    $db = getDB();
    $totalPlaces = (int)$db->query("SELECT COUNT(*) FROM place_parking")->fetchColumn();
    $placesLibres = (int)$db->query("SELECT COUNT(*) FROM place_parking WHERE statut = 'disponible'")->fetchColumn();
    $prixMin = $db->query("SELECT MIN(prix_heure) FROM place_parking")->fetchColumn() ?: 1.200;
} catch (Exception $e) {
    $totalPlaces = 18;
    $placesLibres = 12;
    $prixMin = 1.200;
}
?>

<!-- HERO SECTION -->
<section class="hero">
    <div class="hero-content">
        <h1 class="hero-title"><span>QuickPark</span> Meilleure solution de stationnement</h1>
        <p class="hero-desc">
            Nous sommes là pour faciliter la vie de tous ceux qui cherchent rapidement une place de parking libre et proche de leur destination. 
            Grâce à notre plateforme interactive, trouvez en quelques clics un parking disponible près de vous, avec des informations claires en temps réel sur les tarifs et le nombre de places libres.
        </p>

        <!-- Recherche rapide de parking -->
        <div class="search-container">
            <p><i class="fa-solid fa-location-crosshairs"></i> Saisir votre localisation et trouver le parking le plus proche</p>
            <form action="recherche.php" method="GET" class="search-box">
                <input type="text" name="q" placeholder="Ex: Tunis Lafayette, Centre Ville, Ennasr..." value="Tunis Lafayette">
                <button type="submit"><i class="fa-solid fa-magnifying-glass"></i> Trouver</button>
            </form>
            <div style="margin-top: 15px; display: flex; justify-content: center; gap: 20px; font-size: 0.88rem; color: var(--qp-text-muted);">
                <span><i class="fa-solid fa-circle-check" style="color: var(--status-free);"></i> <strong><?= $placesLibres ?></strong> places disponibles</span>
                <span><i class="fa-solid fa-tag" style="color: var(--qp-orange);"></i> À partir de <strong><?= formatDT($prixMin) ?>/h</strong></span>
            </div>
        </div>
    </div>
</section>

<!-- FEATURES SECTION (Avantages) -->
<section class="features">
    <div class="feature-item">
        <div class="icon-circle"><i class="fa-solid fa-wallet"></i></div>
        <h3>Gardez votre argent</h3>
        <p>Ne payez plus trop cher pour vous garer. Comparez les zones et profitez de tarifs horaires transparents et de réductions fidélité.</p>
    </div>
    <div class="feature-item">
        <div class="icon-circle"><i class="fa-solid fa-clock"></i></div>
        <h3>Gagnez du temps</h3>
        <p>Évitez les longues recherches et garez-vous immédiatement grâce à notre plan interactif connecté en temps réel.</p>
    </div>
    <div class="feature-item">
        <div class="icon-circle"><i class="fa-solid fa-face-smile"></i></div>
        <h3>Évitez le stress</h3>
        <p>Réservez à l'avance votre place avec une référence unique et un ticket QR Code sécurisé pour un accès fluide.</p>
    </div>
</section>

<!-- À PROPOS SECTION -->
<section id="apropos" class="section-container">
    <div class="about-grid">
        <div class="about-text">
            <span style="color: var(--qp-orange); font-weight: 700; text-transform: uppercase; font-size: 0.85rem; letter-spacing: 1px;">Qui sommes-nous</span>
            <h3 style="margin-top: 5px;">Quick<span style="color: var(--qp-orange);">Park</span></h3>
            <p style="color: var(--qp-text-muted); margin-bottom: 20px;">
                Nous sommes une plateforme innovante dédiée à faciliter la recherche et la supervision de places de parking en temps réel. 
                Nous offrons aux automobilistes une solution rapide et fiable pour localiser des emplacements adaptés, connaître le nombre exact de places libres et réserver en toute sérénité.
            </p>
            <a href="recherche.php" class="btn-primary"><i class="fa-solid fa-square-parking"></i> Explorer les Places</a>
        </div>
        <div class="about-gallery">
            <img src="https://images.unsplash.com/photo-1506521781263-d8422e82f27a?q=80&w=400&auto=format&fit=crop" alt="Parking 1">
            <img src="https://images.unsplash.com/photo-1590674899484-d5640e854abe?q=80&w=400&auto=format&fit=crop" alt="Parking 2">
            <img src="https://images.unsplash.com/photo-1573348722427-f1d6819fdf98?q=80&w=400&auto=format&fit=crop" alt="Parking 3">
            <img src="https://images.unsplash.com/photo-1542282088-72c9c27ed0cd?q=80&w=400&auto=format&fit=crop" alt="Parking 4">
        </div>
    </div>
</section>

<!-- SERVICES SECTION -->
<section id="services" class="section-container">
    <div class="section-header">
        <h2>Nos <span>Services</span></h2>
        <p>Découvrez une gamme complète de services intelligents pour agrémenter votre expérience de stationnement.</p>
    </div>

    <div class="services-grid">
        <!-- Service 1 -->
        <div class="service-card">
            <img src="https://images.unsplash.com/photo-1607860108855-64acf2078ed9?q=80&w=600&auto=format&fit=crop" alt="Lavage de voiture">
            <div class="service-content">
                <h3><i class="fa-solid fa-soap" style="color: var(--qp-orange);"></i> Lavage de voiture</h3>
                <p>Service de lavage de voiture rapide et soigné. Profitez d'un nettoyage intérieur et extérieur écologique pendant la durée de votre stationnement pour retrouver un véhicule impeccable sans perdre une minute.</p>
            </div>
        </div>

        <!-- Service 2 -->
        <div class="service-card">
            <img src="https://images.unsplash.com/photo-1563986768609-322da13575f3?q=80&w=600&auto=format&fit=crop" alt="Conciergerie">
            <div class="service-content">
                <h3><i class="fa-solid fa-bell-concierge" style="color: var(--qp-orange);"></i> Services de conciergerie</h3>
                <p>Des options sur mesure pour faciliter votre quotidien : dépôt ou retrait de clés sécurisé, assistance au stationnement, et gestion prioritaire de votre réservation pour vous concentrer sur l'essentiel.</p>
            </div>
        </div>

        <!-- Service 3 -->
        <div class="service-card">
            <img src="https://images.unsplash.com/photo-1557597774-9d273605dfa9?q=80&w=600&auto=format&fit=crop" alt="Sécurité garantie">
            <div class="service-content">
                <h3><i class="fa-solid fa-shield-halved" style="color: var(--qp-orange);"></i> Sécurité garantie & Bornes EV</h3>
                <p>Tous nos parkings partenaires sont surveillés 24h/24 par caméras haute définition, éclairage moderne et gardiennage sur site. Des bornes de recharge ultra-rapides sont également à disposition des véhicules électriques.</p>
            </div>
        </div>
    </div>
</section>

<!-- CONTACT SECTION -->
<section id="contact" class="section-container">
    <div class="contact-box">
        <div class="section-header" style="margin-bottom: 30px;">
            <h2>Contactez-<span>nous</span></h2>
            <p>Une question, une réclamation ou besoin d'assistance ? Écrivez-nous directement.</p>
        </div>

        <form id="homeContactForm" action="api/send_message.php" method="POST">
            <div class="form-grid">
                <div class="form-group">
                    <label for="nom">Nom et Prénom</label>
                    <input type="text" id="nom" name="nom" class="form-control" placeholder="Votre nom" required value="<?= $currentUser ? htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']) : '' ?>">
                </div>
                <div class="form-group">
                    <label for="email">Adresse Email</label>
                    <input type="email" id="email" name="email" class="form-control" placeholder="votre.email@exemple.com" required value="<?= $currentUser ? htmlspecialchars($currentUser['email']) : '' ?>">
                </div>
                <div class="form-group">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone" class="form-control" placeholder="+216 XX XXX XXX" value="<?= $currentUser ? htmlspecialchars($currentUser['tel'] ?? '') : '' ?>">
                </div>
                <div class="form-group">
                    <label for="sujet">Sujet</label>
                    <input type="text" id="sujet" name="sujet" class="form-control" placeholder="Objet de votre message" required>
                </div>
                <div class="form-group full">
                    <label for="message">Votre Message</label>
                    <textarea id="message" name="message" class="form-control" placeholder="Décrivez votre demande en détail..." required></textarea>
                </div>
            </div>
            <button type="submit" class="btn-primary" style="width: 100%;"><i class="fa-solid fa-paper-plane"></i> ENVOYER LE MESSAGE</button>
        </form>
    </div>
</section>

<script>
document.getElementById('homeContactForm').addEventListener('submit', async function(e) {
    e.preventDefault();
    const formData = new FormData(this);
    try {
        const res = await fetch('api/send_message.php', {
            method: 'POST',
            body: formData
        });
        const data = await res.json();
        if (data.success) {
            alert(data.message);
            this.reset();
        } else {
            alert(data.message || 'Erreur lors de l\'envoi.');
        }
    } catch (err) {
        alert('Erreur réseau. Veuillez réessayer.');
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
