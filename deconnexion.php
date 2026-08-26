<?php
/**
 * Script de déconnexion QuickPark
 */
require_once __DIR__ . '/config/db.php';
initSession();

// Destruction de toutes les données de session
$_SESSION = [];
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(session_name(), '', time() - 42000,
        $params["path"], $params["domain"],
        $params["secure"], $params["httponly"]
    );
}
session_destroy();

header('Location: connexion.php');
exit;
