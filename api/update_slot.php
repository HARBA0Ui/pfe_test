<?php
/**
 * API : Mise à jour du statut d'une place (Espace Supervision Admin)
 * Fig. 33 du rapport PFE
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

if (!isAdmin()) {
    jsonResponse(['success' => false, 'message' => 'Action réservée aux administrateurs.'], 403);
}

$idParking = isset($_POST['id_parking']) ? (int)$_POST['id_parking'] : 0;
$typePlace = isset($_POST['type_place']) ? sanitize($_POST['type_place']) : 'standard';
$statut = isset($_POST['statut']) ? sanitize($_POST['statut']) : 'disponible';
$prixHeure = isset($_POST['prix_heure']) ? (float)$_POST['prix_heure'] : 1.200;
$noteMaintenance = isset($_POST['note_maintenance']) ? sanitize($_POST['note_maintenance']) : null;

if ($idParking <= 0) {
    jsonResponse(['success' => false, 'message' => 'ID de place invalide.'], 400);
}

try {
    $db = getDB();
    $placesDispo = ($statut === 'disponible') ? 1 : 0;

    $stmt = $db->prepare("
        UPDATE place_parking 
        SET type_place = ?, statut = ?, prix_heure = ?, places_disponibles = ?, note_maintenance = ?
        WHERE id_parking = ?
    ");
    $stmt->execute([$typePlace, $statut, $prixHeure, $placesDispo, $noteMaintenance, $idParking]);

    jsonResponse([
        'success' => true,
        'message' => 'Emplacement mis à jour avec succès.'
    ]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Erreur lors de la mise à jour : ' . $e->getMessage()], 500);
}
