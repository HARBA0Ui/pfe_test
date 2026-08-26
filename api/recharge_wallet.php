<?php
/**
 * API : Rechargement du Portefeuille QuickPark
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Non connecté.'], 401);
}

$currentUser = getCurrentUser();
$idClient = (int)$currentUser['id_user'];
$montant = isset($_POST['montant']) ? (float)$_POST['montant'] : 0.0;

if ($montant <= 0 || $montant > 500) {
    jsonResponse(['success' => false, 'message' => 'Montant de rechargement invalide (entre 5 DT et 500 DT).'], 400);
}

try {
    $db = getDB();
    $stmt = $db->prepare("UPDATE client SET solde_wallet = solde_wallet + ? WHERE id_client = ?");
    $stmt->execute([$montant, $idClient]);

    $stmtGet = $db->prepare("SELECT solde_wallet FROM client WHERE id_client = ?");
    $stmtGet->execute([$idClient]);
    $newSolde = (float)$stmtGet->fetchColumn();

    jsonResponse([
        'success' => true,
        'message' => 'Portefeuille rechargé de ' . formatDT($montant) . ' avec succès !',
        'nouveau_solde' => formatDT($newSolde),
        'solde_raw' => $newSolde
    ]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()], 500);
}
