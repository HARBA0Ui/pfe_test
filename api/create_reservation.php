<?php
/**
 * API : Création d'une réservation avec référence unique
 * QuickPark
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

if (!isLoggedIn()) {
    jsonResponse(['success' => false, 'message' => 'Veuillez vous connecter pour réserver.'], 401);
}

$currentUser = getCurrentUser();
$idClient = (int)$currentUser['id_user'];
$idParking = isset($_POST['id_parking']) ? (int)$_POST['id_parking'] : 0;
$duree = isset($_POST['duree']) ? (float)$_POST['duree'] : 1.0;
$heureDebut = isset($_POST['heure_debut']) ? sanitize($_POST['heure_debut']) : date('H:i');

if ($idParking <= 0 || $duree <= 0) {
    jsonResponse(['success' => false, 'message' => 'Données de réservation invalides.'], 400);
}

try {
    $db = getDB();
    $db->beginTransaction();

    // 1. Vérification de la disponibilité de la place
    $stmtSlot = $db->prepare("SELECT * FROM place_parking WHERE id_parking = ?");
    $stmtSlot->execute([$idParking]);
    $slot = $stmtSlot->fetch();

    if (!$slot) {
        $db->rollBack();
        jsonResponse(['success' => false, 'message' => 'Emplacement introuvable.'], 404);
    }

    if ($slot['statut'] !== 'disponible') {
        $db->rollBack();
        jsonResponse(['success' => false, 'message' => "Cette place ({$slot['numero_place']}) n'est plus disponible."], 400);
    }

    // 2. Calcul du montant total et des horaires
    $prixHeure = (float)$slot['prix_heure'];
    $montantTotal = $duree * $prixHeure;
    
    // Heure de début et de fin
    $startDateTime = new DateTime();
    if (!empty($heureDebut) && preg_match('/^\d{2}:\d{2}$/', $heureDebut)) {
        $parts = explode(':', $heureDebut);
        $startDateTime->setTime((int)$parts[0], (int)$parts[1], 0);
    }
    $endDateTime = clone $startDateTime;
    $minutesToAdd = (int)($duree * 60);
    $endDateTime->modify("+{$minutesToAdd} minutes");

    $heureDebutFormatted = $startDateTime->format('H:i:s');
    $heureFinFormatted = $endDateTime->format('H:i:s');
    $dateReservation = $startDateTime->format('Y-m-d');
    $reference = generateReservationRef();

    // 3. Insertion de la réservation
    $stmtInsert = $db->prepare("
        INSERT INTO reservation 
        (reference, id_client, id_parking, date_reservation, heure_debut, heure_fin, duree_heures, statut_reservation, montant_total, date_creation)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'en_attente', ?, NOW())
    ");
    $stmtInsert->execute([
        $reference,
        $idClient,
        $idParking,
        $dateReservation,
        $heureDebutFormatted,
        $heureFinFormatted,
        $duree,
        $montantTotal
    ]);
    $idReservation = $db->lastInsertId();

    // 4. Mise à jour de l'état de la place
    $stmtUpdateSlot = $db->prepare("UPDATE place_parking SET statut = 'reserve', places_disponibles = 0 WHERE id_parking = ?");
    $stmtUpdateSlot->execute([$idParking]);

    $db->commit();

    jsonResponse([
        'success' => true,
        'message' => 'Réservation créée avec succès en attente de confirmation.',
        'reservation' => [
            'id_reservation' => $idReservation,
            'reference' => $reference,
            'montant_total' => $montantTotal,
            'numero_place' => $slot['numero_place'],
            'zone' => $slot['zone'],
            'redirect_url' => "reservation.php?ref={$reference}"
        ]
    ]);

} catch (Exception $e) {
    if (isset($db) && $db->inTransaction()) {
        $db->rollBack();
    }
    jsonResponse(['success' => false, 'message' => 'Erreur lors de la réservation : ' . $e->getMessage()], 500);
}
