<?php
/**
 * API : Annulation ou Libération d'une réservation ("Quitter" / "Annuler")
 * QuickPark
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Non authentifié.'], 401);
}

$currentUser = getCurrentUser();
$idUser = (int)$currentUser['id_user'];
$isAdminUser = isAdmin();

$reference = isset($_POST['reference']) ? sanitize($_POST['reference']) : '';
$actionType = isset($_POST['action_type']) ? sanitize($_POST['action_type']) : 'annuler'; // 'annuler' ou 'quitter'

if (empty($reference)) {
    jsonResponse(['success' => false, 'message' => 'Référence de réservation requise.'], 400);
}

try {
    $db = getDB();
    $db->beginTransaction();

    // 1. Recherche de la réservation
    if ($isAdminUser) {
        $stmt = $db->prepare("SELECT * FROM reservation WHERE reference = ?");
        $stmt->execute([$reference]);
    } else {
        $stmt = $db->prepare("SELECT * FROM reservation WHERE reference = ? AND id_client = ?");
        $stmt->execute([$reference, $idUser]);
    }
    $res = $stmt->fetch();

    if (!$res) {
        $db->rollBack();
        jsonResponse(['success' => false, 'message' => 'Réservation introuvable ou accès non autorisé.'], 404);
    }

    $nouveauStatut = ($actionType === 'quitter') ? 'terminee' : 'annulee';

    // 2. Mise à jour de la réservation
    $stmtUpdate = $db->prepare("UPDATE reservation SET statut_reservation = ? WHERE id_reservation = ?");
    $stmtUpdate->execute([$nouveauStatut, $res['id_reservation']]);

    // 3. Libération de la place de parking
    $stmtSlot = $db->prepare("UPDATE place_parking SET statut = 'disponible', places_disponibles = 1 WHERE id_parking = ?");
    $stmtSlot->execute([$res['id_parking']]);

    $db->commit();

    $msg = ($actionType === 'quitter') 
        ? "Stationnement terminé. La place a été libérée avec succès." 
        : "La réservation a été annulée et la place libérée.";

    jsonResponse([
        'success' => true,
        'message' => $msg,
        'nouveau_statut' => $nouveauStatut
    ]);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    jsonResponse(['success' => false, 'message' => 'Erreur lors de la modification : ' . $e->getMessage()], 500);
}
