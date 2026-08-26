<?php
/**
 * API : Traitement du paiement (Carte Bancaire ou Wallet)
 * QuickPark
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Veuillez vous connecter.'], 401);
}

$currentUser = getCurrentUser();
$idClient = (int)$currentUser['id_user'];

$reference = isset($_POST['reference']) ? sanitize($_POST['reference']) : '';
$modePaiement = isset($_POST['mode_paiement']) ? sanitize($_POST['mode_paiement']) : 'carte'; // 'carte' ou 'wallet'

if (empty($reference)) {
    jsonResponse(['success' => false, 'message' => 'Référence manquante.'], 400);
}

try {
    $db = getDB();
    $db->beginTransaction();

    // 1. Récupération de la réservation
    $stmt = $db->prepare("
        SELECT r.*, p.prix_heure, p.numero_place, p.zone
        FROM reservation r
        JOIN place_parking p ON r.id_parking = p.id_parking
        WHERE r.reference = ? AND r.id_client = ?
    ");
    $stmt->execute([$reference, $idClient]);
    $res = $stmt->fetch();

    if (!$res) {
        $db->rollBack();
        jsonResponse(['success' => false, 'message' => 'Réservation introuvable.'], 404);
    }

    if ($res['statut_reservation'] === 'confirmee') {
        $db->rollBack();
        jsonResponse(['success' => true, 'message' => 'Cette réservation est déjà payée et confirmée.', 'redirect_url' => "ticket.php?ref={$reference}"]);
    }

    $montant = (float)$res['montant_total'];

    // 2. Gestion du paiement par Portefeuille (Wallet)
    if ($modePaiement === 'wallet') {
        $solde = (float)$currentUser['solde_wallet'];
        if ($solde < $montant) {
            $db->rollBack();
            jsonResponse([
                'success' => false, 
                'message' => "Solde insuffisant dans votre portefeuille QuickPark (" . formatDT($solde) . " disponible, " . formatDT($montant) . " requis)."
            ], 400);
        }

        // Débit du portefeuille
        $stmtDebit = $db->prepare("UPDATE client SET solde_wallet = solde_wallet - ? WHERE id_client = ?");
        $stmtDebit->execute([$montant, $idClient]);
    }

    // 3. Enregistrement dans la table `paiement`
    $stmtPaiement = $db->prepare("
        INSERT INTO paiement (id_reservation, id_parking, prix_heurs, montant, mode_paiement, date_paiement, statut)
        VALUES (?, ?, ?, ?, ?, NOW(), 'succes')
    ");
    $stmtPaiement->execute([
        $res['id_reservation'],
        $res['id_parking'],
        $res['prix_heure'],
        $montant,
        $modePaiement
    ]);

    // 4. Mise à jour de la réservation
    $stmtUpdateRes = $db->prepare("UPDATE reservation SET statut_reservation = 'confirmee' WHERE id_reservation = ?");
    $stmtUpdateRes->execute([$res['id_reservation']]);

    // 5. Mise à jour du statut de la place en `occupe`
    $stmtSlot = $db->prepare("UPDATE place_parking SET statut = 'occupe', places_disponibles = 0 WHERE id_parking = ?");
    $stmtSlot->execute([$res['id_parking']]);

    // 6. Incrémentation des points de fidélité (+1 par réservation confirmée)
    $stmtFidel = $db->prepare("UPDATE client SET Points_fidelite = Points_fidelite + 1 WHERE id_client = ?");
    $stmtFidel->execute([$idClient]);

    $db->commit();

    jsonResponse([
        'success' => true,
        'message' => 'Paiement effectué avec succès ! Votre réservation est confirmée.',
        'redirect_url' => "ticket.php?ref={$reference}"
    ]);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    jsonResponse(['success' => false, 'message' => 'Erreur lors du traitement du paiement : ' . $e->getMessage()], 500);
}
