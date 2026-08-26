<?php
/**
 * API : Récupération des places et statistiques temps réel
 * QuickPark
 */
require_once __DIR__ . '/../config/db.php';

header('Content-Type: application/json; charset=utf-8');

try {
    $db = getDB();
    
    // Récupération de toutes les places
    $stmt = $db->query("SELECT * FROM place_parking ORDER BY zone ASC, numero_place ASC");
    $slots = $stmt->fetchAll();

    // Calcul des statistiques
    $total = count($slots);
    $libres = 0;
    $occupes = 0;
    $reserves = 0;
    $electriques = 0;

    foreach ($slots as $s) {
        if ($s['statut'] === 'disponible') {
            $libres++;
        } elseif ($s['statut'] === 'occupe' || $s['statut'] === 'maintenance') {
            $occupes++;
        } elseif ($s['statut'] === 'reserve') {
            $reserves++;
        }
        if ($s['type_place'] === 'electrique') {
            $electriques++;
        }
    }

    jsonResponse([
        'success' => true,
        'slots' => $slots,
        'stats' => [
            'total' => $total,
            'libres' => $libres,
            'occupes' => $occupes,
            'reserves' => $reserves,
            'electriques' => $electriques
        ]
    ]);
} catch (Exception $e) {
    jsonResponse([
        'success' => false,
        'message' => 'Erreur serveur : ' . $e->getMessage()
    ], 500);
}
