<?php
/**
 * En-tête global et Barre de navigation QuickPark
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/auth_check.php';

$currentUser = getCurrentUser();
$currentPage = basename($_SERVER['PHP_SELF']);
$flash = getFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= isset($pageTitle) ? htmlspecialchars($pageTitle) . " - " : "" ?>QuickPark</title>
    <!-- Polices Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <!-- Icônes FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Style Principal QuickPark -->
    <link rel="stylesheet" href="assets/css/style.css">
    <?php if (isset($extraCss)): ?>
        <link rel="stylesheet" href="<?= htmlspecialchars($extraCss) ?>">
    <?php endif; ?>
</head>
<body>

    <!-- NAVBAR PRINCIPALE -->
    <header class="main-header">
        <div class="navbar-container">
            <a href="index.php" class="logo">
                <span class="p-icon">P</span>
                <span class="brand-text">Quik<span>Park</span></span>
            </a>

            <nav class="nav-menu">
                <a href="index.php" class="<?= $currentPage === 'index.php' ? 'active' : '' ?>">ACCUEIL</a>
                <a href="index.php#apropos">A PROPOS</a>
                <a href="index.php#services">SERVICES</a>
                <a href="recherche.php" class="<?= $currentPage === 'recherche.php' ? 'active' : '' ?>">PARKING</a>
                <a href="reservation.php" class="<?= in_array($currentPage, ['reservation.php', 'ticket.php', 'paiment.php']) ? 'active' : '' ?>">RÉSERVATION</a>
                <a href="contact.php" class="<?= $currentPage === 'contact.php' ? 'active' : '' ?>">CONTACT</a>
                
                <?php if (isLoggedIn()): ?>
                    <?php if (isAdmin()): ?>
                        <a href="admin/dashboard.php" class="btn-nav-admin"><i class="fa-solid fa-gauge-high"></i> SUPERVISION</a>
                    <?php else: ?>
                        <a href="profil.php" class="<?= $currentPage === 'profil.php' ? 'active' : '' ?>"><i class="fa-solid fa-user"></i> PROFIL</a>
                    <?php endif; ?>
                    <a href="deconnexion.php" class="btn-connexion btn-logout" title="Se déconnecter"><i class="fa-solid fa-right-from-bracket"></i></a>
                <?php else: ?>
                    <a href="connexion.php?role=admin&redirect=admin/dashboard.php" class="btn-nav-admin" title="Espace Superviseur Admin"><i class="fa-solid fa-user-shield"></i> SUPERVISION</a>
                    <a href="connexion.php" class="btn-connexion"><i class="fa-solid fa-arrow-right-to-bracket"></i> Connexion</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <!-- ZONE D'ALERTES FLASH -->
    <?php if ($flash): ?>
        <div class="flash-container">
            <div class="alert alert-<?= htmlspecialchars($flash['type']) ?>">
                <i class="fa-solid <?= $flash['type'] === 'success' ? 'fa-circle-check' : ($flash['type'] === 'danger' ? 'fa-circle-xmark' : 'fa-triangle-exclamation') ?>"></i>
                <span><?= htmlspecialchars($flash['message']) ?></span>
                <button type="button" class="close-flash" onclick="this.parentElement.remove();">&times;</button>
            </div>
        </div>
    <?php endif; ?>
