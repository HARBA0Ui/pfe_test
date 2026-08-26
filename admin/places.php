<?php
/**
 * Interface Supervision & Gestion des Places Admin
 * Fig. 33 du rapport PFE
 */
$pageTitle = "Gestion des Places";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireAdmin('../connexion.php');

$currentUser = getCurrentUser();
$db = getDB();

// Statistiques des places
$totalPlaces = (int)$db->query("SELECT COUNT(*) FROM place_parking")->fetchColumn();
$freeCount = (int)$db->query("SELECT COUNT(*) FROM place_parking WHERE statut = 'disponible'")->fetchColumn();
$occCount = (int)$db->query("SELECT COUNT(*) FROM place_parking WHERE statut = 'occupe'")->fetchColumn();
$resCount = (int)$db->query("SELECT COUNT(*) FROM place_parking WHERE statut = 'reserve'")->fetchColumn();
$maintCount = (int)$db->query("SELECT COUNT(*) FROM place_parking WHERE statut = 'maintenance'")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikPark Admin - Gestion des Places</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

    <!-- SIDEBAR NAVIGATION -->
    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <!-- CONTENU PRINCIPAL -->
    <div class="admin-main">
        
        <header class="admin-header">
            <h2 style="font-size: 1.3rem; font-weight: 800;">CONSOLE D'ADMINISTRATION DES INFRASTRUCTURES</h2>
            <div class="admin-user-profile">
                <a href="profil_admin.php" class="admin-info-box" style="text-decoration: none;">
                    <div class="admin-avatar">AD</div>
                    <div>
                        <span class="name"><?= htmlspecialchars($currentUser['prenom'] . ' ' . $currentUser['nom']) ?></span>
                        <span class="role">Admin Superviseur</span>
                    </div>
                </a>
            </div>
        </header>

        <main class="admin-body-content">
            
            <!-- COMPTEURS D'ÉTAT DU PARKING (Fig. 33) -->
            <div class="stats-cards-grid" style="grid-template-columns: repeat(4, 1fr); margin-bottom: 25px;">
                <div class="stat-box">
                    <div class="info">
                        <h3>Places Libres</h3>
                        <p style="color: var(--status-success);" id="statFree"><?= $freeCount ?></p>
                    </div>
                    <div class="stat-icon green"><i class="fa-solid fa-circle-check"></i></div>
                </div>

                <div class="stat-box">
                    <div class="info">
                        <h3>Occupées</h3>
                        <p style="color: var(--status-danger);" id="statOccupied"><?= $occCount ?></p>
                    </div>
                    <div class="stat-icon red"><i class="fa-solid fa-car"></i></div>
                </div>

                <div class="stat-box">
                    <div class="info">
                        <h3>Réservées</h3>
                        <p style="color: var(--status-warning);"><?= $resCount ?></p>
                    </div>
                    <div class="stat-icon orange"><i class="fa-solid fa-clock"></i></div>
                </div>

                <div class="stat-box">
                    <div class="info">
                        <h3>En Maintenance</h3>
                        <p style="color: var(--qp-text-muted);"><?= $maintCount ?></p>
                    </div>
                    <div class="stat-icon blue"><i class="fa-solid fa-wrench"></i></div>
                </div>
            </div>

            <!-- LAYOUT DEUX COLONNES : PLAN DU PARKING & VOLET MODIFICATION (Fig. 33) -->
            <div class="slot-management-layout">
                
                <!-- COLONNE GAUCHE : VUE EN TEMPS RÉEL DU PARKING -->
                <div class="admin-card">
                    <div class="admin-card-header">
                        <h3><i class="fa-solid fa-map-location-dot" style="color: var(--qp-orange);"></i> Vue en temps réel — Terminal Central</h3>
                        <div style="display: flex; gap: 12px; font-size: 0.78rem;">
                            <span><span style="display:inline-block; width:10px; height:10px; background:var(--status-success); border-radius:50%;"></span> Libre</span>
                            <span><span style="display:inline-block; width:10px; height:10px; background:var(--status-danger); border-radius:50%;"></span> Occupé</span>
                            <span><span style="display:inline-block; width:10px; height:10px; background:var(--status-warning); border-radius:50%;"></span> Réservé</span>
                            <span><span style="display:inline-block; width:10px; height:10px; background:#64748b; border-radius:50%;"></span> Bloqué/Maint.</span>
                        </div>
                    </div>

                    <!-- Filtres par Zone -->
                    <div class="zone-tabs" style="margin-bottom: 20px;">
                        <button type="button" class="zone-tab-btn active" data-zone="all">Toutes</button>
                        <button type="button" class="zone-tab-btn" data-zone="Zone A">Zone A</button>
                        <button type="button" class="zone-tab-btn" data-zone="Zone B">Zone B</button>
                        <button type="button" class="zone-tab-btn" data-zone="Zone Électrique">Zone Électrique</button>
                    </div>

                    <!-- Grille des Places Admin -->
                    <div id="slotsGrid" class="slots-grid" style="grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));">
                        <div style="grid-column: 1/-1; text-align: center; padding: 40px; color: var(--qp-text-muted);">
                            <i class="fa-solid fa-spinner fa-spin fa-2x"></i>
                        </div>
                    </div>
                </div>

                <!-- COLONNE DROITE : VOLET LATÉRAL DE MODIFICATION RAPIDE (Fig. 33) -->
                <aside class="slot-editor-drawer">
                    <h3><i class="fa-solid fa-pen-to-square" style="color: var(--qp-orange);"></i> Modifier l'Emplacement</h3>

                    <form id="adminSlotForm">
                        <input type="hidden" id="adminPlaceId" name="id_parking" value="1">

                        <div style="background: var(--qp-dark-primary); border: 1px solid var(--qp-border); border-radius: var(--radius-md); padding: 15px; margin-bottom: 20px;">
                            <small style="color: var(--qp-text-muted); font-size: 0.75rem; text-transform: uppercase;">Place Sélectionnée :</small>
                            <div id="adminPlaceTitle" style="font-size: 1.25rem; font-weight: 800; color: var(--qp-orange); margin-top: 4px;">
                                Zone A - A-01
                            </div>
                        </div>

                        <div class="form-group-admin">
                            <label for="adminPlaceType">Type de place</label>
                            <select id="adminPlaceType" name="type_place">
                                <option value="standard">Standard</option>
                                <option value="premium">Premium</option>
                                <option value="electrique">Borne Électrique EV</option>
                            </select>
                        </div>

                        <div class="form-group-admin">
                            <label for="adminPlaceStatus">Changer le Statut</label>
                            <select id="adminPlaceStatus" name="statut">
                                <option value="disponible">🟢 Disponible (Libre)</option>
                                <option value="occupe">🔴 Occupé (Présent)</option>
                                <option value="reserve">🟠 Réservé (Attente)</option>
                                <option value="maintenance">⚪ Bloqué (Maintenance)</option>
                            </select>
                        </div>

                        <div class="form-group-admin">
                            <label for="adminPlacePrice">Tarif Horaire (DT)</label>
                            <input type="number" step="0.100" id="adminPlacePrice" name="prix_heure" value="1.200">
                        </div>

                        <div class="form-group-admin">
                            <label for="adminPlaceNotes">Note / Motif du changement</label>
                            <textarea id="adminPlaceNotes" name="note_maintenance" rows="3" placeholder="Ex: Capteur défectueux, Réparation borne..."></textarea>
                        </div>

                        <button type="submit" class="btn-update-slot">
                            <i class="fa-solid fa-floppy-disk"></i> Mettre à jour la Place
                        </button>
                    </form>
                </aside>

            </div>

        </main>
    </div>

    <!-- Scripts -->
    <script src="../assets/js/slots.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', () => {
        // Mode admin activé pour le plan
        initParkingGrid(true);

        const form = document.getElementById('adminSlotForm');
        if (form) {
            form.addEventListener('submit', async function(e) {
                e.preventDefault();
                const fd = new FormData(this);
                try {
                    const res = await fetch('../api/update_slot.php', { method: 'POST', body: fd });
                    const data = await res.json();
                    alert(data.message);
                    if (data.success) {
                        loadSlots(true);
                    }
                } catch (err) {
                    alert('Erreur lors de la mise à jour de la place.');
                }
            });
        }
    });
    </script>
    <script src="../assets/js/main.js"></script>
</body>
</html>
