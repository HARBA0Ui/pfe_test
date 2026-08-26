<?php
/**
 * Pied de page global QuickPark
 */
?>
    <footer class="main-footer">
        <div class="footer-container">
            <div class="footer-brand">
                <div class="logo">
                    <span class="p-icon">P</span>
                    <span class="brand-text">Quik<span>Park</span></span>
                </div>
                <p>Trouvez le parking le plus proche en temps réel, consultez la disponibilité des places et réservez facilement votre stationnement en ligne avec confirmation sécurisée.</p>
                <div class="footer-badge-pfe">
                    <small>Projet de Fin d'Études — Spécialité BTP Informatique de Gestion (2025/2026)</small>
                </div>
            </div>

            <div class="footer-links">
                <h3>Nos liens</h3>
                <ul>
                    <li><a href="recherche.php"><i class="fa-solid fa-angle-right"></i> Réserver une Place</a></li>
                    <li><a href="index.php#services"><i class="fa-solid fa-angle-right"></i> Nos Services</a></li>
                    <li><a href="index.php#apropos"><i class="fa-solid fa-angle-right"></i> À Propos</a></li>
                    <li><a href="contact.php"><i class="fa-solid fa-angle-right"></i> Contact & Réclamations</a></li>
                    <li><a href="connexion.php"><i class="fa-solid fa-angle-right"></i> Espace Client / Admin</a></li>
                </ul>
            </div>

            <div class="footer-contacts">
                <h3>Contacts</h3>
                <p><i class="fa-solid fa-location-dot"></i> Tunis Lafayette, Tunisie</p>
                <p><i class="fa-solid fa-phone"></i> +216 71 000 000 / +216 98 765 432</p>
                <p><i class="fa-solid fa-envelope"></i> QuickPark@gmail.com</p>
                <p><i class="fa-solid fa-clock"></i> Service 24h/24 & 7j/7</p>
            </div>
        </div>

        <div class="footer-bottom">
            <p>&copy; <?= date('Y') ?> <strong>QuickPark</strong> — Développé par Jlassi Achwek & Kochbati Ghofrane. Encadré par Mme Ferjeni Syrine.</p>
        </div>
    </footer>

    <!-- Scripts Javascript Globaux -->
    <script src="assets/js/main.js"></script>
    <?php if (isset($extraJs)): ?>
        <script src="<?= htmlspecialchars($extraJs) ?>"></script>
    <?php endif; ?>
</body>
</html>
