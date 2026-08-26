<?php
/**
 * API : Envoi de message / réclamation depuis le formulaire de contact
 * Fig. 29 du rapport PFE
 */
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

$nom = isset($_POST['nom']) ? sanitize($_POST['nom']) : '';
$email = isset($_POST['email']) ? sanitize($_POST['email']) : '';
$telephone = isset($_POST['telephone']) ? sanitize($_POST['telephone']) : '';
$sujet = isset($_POST['sujet']) ? sanitize($_POST['sujet']) : 'Demande d\'information';
$contenu = isset($_POST['contenu']) ? sanitize($_POST['contenu']) : (isset($_POST['message']) ? sanitize($_POST['message']) : '');

if (empty($email) || empty($contenu)) {
    jsonResponse(['success' => false, 'message' => 'Veuillez renseigner votre email et le message.'], 400);
}

try {
    $db = getDB();
    $idClient = null;
    if (isLoggedIn()) {
        $user = getCurrentUser();
        $idClient = $user['id_user'];
    }

    $stmt = $db->prepare("
        INSERT INTO message (id_client, nom_complet, email, telephone, sujet, contenu, date_envoi, statut_lecture)
        VALUES (?, ?, ?, ?, ?, ?, NOW(), 0)
    ");
    $stmt->execute([$idClient, $nom, $email, $telephone, $sujet, $contenu]);

    jsonResponse([
        'success' => true,
        'message' => 'Votre message a été envoyé avec succès à l\'équipe QuickPark.'
    ]);
} catch (Exception $e) {
    jsonResponse(['success' => false, 'message' => 'Erreur lors de l\'envoi : ' . $e->getMessage()], 500);
}
