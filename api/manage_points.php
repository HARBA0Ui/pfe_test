<?php
/**
 * API : Gestion des points de fidélité et clients par l'administrateur
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

if (!isAdmin()) {
    jsonResponse(['success' => false, 'message' => 'Accès refusé.'], 403);
}

$idClient = isset($_POST['id_client']) ? (int)$_POST['id_client'] : 0;
$action = isset($_POST['action']) ? sanitize($_POST['action']) : 'add_points';

if ($idClient <= 0) {
    jsonResponse(['success' => false, 'message' => 'Client non valide.'], 400);
}

try {
    $db = getDB();
    
    if ($action === 'add_points') {
        $pointsToAdd = isset($_POST['points']) ? (int)$_POST['points'] : 1;
        $stmt = $db->prepare("UPDATE client SET Points_fidelite = Points_fidelite + ? WHERE id_client = ?");
        $stmt->execute([$pointsToAdd, $idClient]);

        jsonResponse(['success' => true, 'message' => "Points ajoutés avec succès."]);
    } elseif ($action === 'delete_user') {
        $stmt = $db->prepare("DELETE FROM utilisateur WHERE id_user = ? AND role = 'client'");
        $stmt->execute([$idClient]);

        jsonResponse(['success' => true, 'message' => "Compte client supprimé avec succès."]);
    }
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Erreur : ' . $e->getMessage()], 500);
}
