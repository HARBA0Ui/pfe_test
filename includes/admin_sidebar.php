<?php
/**
 * Barre latérale unifiée du Panneau d'Administration QuickPark
 */
$adminPage = basename($_SERVER['PHP_SELF']);

// Compter les messages non lus
try {
    $db = getDB();
    $unreadCount = (int)$db->query("SELECT COUNT(*) FROM message WHERE statut_lecture = 0")->fetchColumn();
    $pendingRes = (int)$db->query("SELECT COUNT(*) FROM reservation WHERE statut_reservation = 'en_attente'")->fetchColumn();
} catch (Exception $e) {
    $unreadCount = 0;
    $pendingRes = 0;
}
?>
<aside class="sidebar">
    <div class="sidebar-top">
        <div class="logo">
            <h1><span class="p-icon">P</span> Quik<span>Park</span> <span class="badge-admin">Admin</span></h1>
        </div>

        <ul class="nav-links">
            <li class="<?= $adminPage === 'dashboard.php' ? 'active' : '' ?>">
                <a href="dashboard.php">
                    <i class="fa-solid fa-chart-pie"></i>
                    <span>Vue d'ensemble</span>
                </a>
            </li>
            <li class="<?= $adminPage === 'places.php' ? 'active' : '' ?>">
                <a href="places.php">
                    <i class="fa-solid fa-square-parking"></i>
                    <span>Gestion des Places</span>
                </a>
            </li>
            <li class="<?= $adminPage === 'reservations.php' ? 'active' : '' ?>">
                <a href="reservations.php">
                    <i class="fa-solid fa-calendar-check"></i>
                    <span>Réservations</span>
                    <?php if ($pendingRes > 0): ?>
                        <span class="nav-badge"><?= $pendingRes ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="<?= $adminPage === 'clients.php' ? 'active' : '' ?>">
                <a href="clients.php">
                    <i class="fa-solid fa-users"></i>
                    <span>Clients & Fidélité</span>
                </a>
            </li>
            <li class="<?= $adminPage === 'messages.php' ? 'active' : '' ?>">
                <a href="messages.php">
                    <i class="fa-solid fa-envelope"></i>
                    <span>Messages</span>
                    <?php if ($unreadCount > 0): ?>
                        <span class="nav-badge alert-badge"><?= $unreadCount ?></span>
                    <?php endif; ?>
                </a>
            </li>
            <li class="<?= $adminPage === 'finances.php' ? 'active' : '' ?>">
                <a href="finances.php">
                    <i class="fa-solid fa-wallet"></i>
                    <span>Paiements & Recettes</span>
                </a>
            </li>
            <li class="<?= $adminPage === 'profil_admin.php' ? 'active' : '' ?>">
                <a href="profil_admin.php">
                    <i class="fa-solid fa-user-shield"></i>
                    <span>Mon Profil Admin</span>
                </a>
            </li>
        </ul>
    </div>

    <div class="sidebar-bottom">
        <a href="../index.php" class="btn-public-view" target="_blank">
            <i class="fa-solid fa-globe"></i> <span>Voir le site</span>
        </a>
        <a href="../deconnexion.php" class="btn-logout-admin">
            <i class="fa-solid fa-right-from-bracket"></i> <span>Déconnexion</span>
        </a>
    </div>
</aside>
