<?php
/**
 * Middleware d'authentification & contrôle d'accès
 * Quick-Park
 */

require_once __DIR__ . '/../config/db.php';
initSession();

/**
 * Définit un message flash pour la session
 */
function setFlash(string $type, string $message): void {
    initSession();
    $_SESSION['flash'] = [
        'type' => $type, // 'success', 'danger', 'warning', 'info'
        'message' => $message
    ];
}

/**
 * Récupère et supprime le message flash actuel
 */
function getFlash(): ?array {
    initSession();
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

/**
 * Exige que l'utilisateur soit connecté
 */
function requireLogin(string $redirectTo = 'connexion.php'): void {
    if (!isLoggedIn()) {
        setFlash('warning', 'Veuillez vous connecter pour accéder à cette page.');
        header("Location: {$redirectTo}");
        exit;
    }
}

/**
 * Exige que l'utilisateur soit un administrateur
 */
function requireAdmin(string $redirectTo = '../connexion.php?role=admin&redirect=admin/dashboard.php'): void {
    if (!isAdmin()) {
        setFlash('danger', 'Accès restreint aux administrateurs. Veuillez vous connecter avec le compte Superviseur.');
        header("Location: {$redirectTo}");
        exit;
    }
}

/**
 * Exige que l'utilisateur soit un client
 */
function requireClient(string $redirectTo = 'connexion.php'): void {
    if (!isClient()) {
        setFlash('warning', 'Cet espace est réservé aux clients.');
        header("Location: {$redirectTo}");
        exit;
    }
}
