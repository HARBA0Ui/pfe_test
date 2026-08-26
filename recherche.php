<?php
/**
 * Interface Recherche & Plan Interactif des Places de Parking
 * Fig. 22 du rapport PFE
 */
$pageTitle = "Recherche & Réservation de Place";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/header.php';
?>

<div class="parking-view-container">
    
    <!-- COLONNE GAUCHE : PLAN DU PARKING -->
    <div class="parking-map-section">
        
        <!-- En-tête du Parking -->
        <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: flex-end;">
            <div>
                <span style="color: var(--qp-orange); font-weight: 700; font-size: 0.85rem; text-transform: uppercase;">
                    <i class="fa-solid fa-location-dot"></i> Emplacement Sélectionné
                </span>
                <h2 style="font-size: 1.8rem; font-weight: 800;">Terminal Central - Tunis (Lafayette)</h2>
            </div>
            <button onclick="loadSlots()" class="btn-primary" style="padding: 8px 16px; font-size: 0.85rem;">
                <i class="fa-solid fa-rotate"></i> Actualiser en direct
            </button>
        </div>

        <!-- BARRE DES COMPTEURS KPI (Fig. 22) -->
        <div class="kpi-bar">
            <div class="kpi-card">
                <div class="num" id="statTotal">--</div>
                <div class="label">Places Totales</div>
            </div>
            <div class="kpi-card">
                <div class="num" id="statOccupied" style="color: var(--status-occupied);">--</div>
                <div class="label">Occupées</div>
            </div>
            <div class="kpi-card free">
                <div class="num" id="statFree">--</div>
                <div class="label">Places Libres</div>
            </div>
            <div class="kpi-card ev">
                <div class="num" id="statEv">--</div>
                <div class="label">Bornes Électriques</div>
            </div>
        </div>

        <!-- ONGLET FILTRES DE ZONE -->
        <div class="zone-tabs">
            <button type="button" class="zone-tab-btn active" data-zone="all"><i class="fa-solid fa-layer-group"></i> Toutes les Zones</button>
            <button type="button" class="zone-tab-btn" data-zone="Zone A"><i class="fa-solid fa-car"></i> Zone A (Standard)</button>
            <button type="button" class="zone-tab-btn" data-zone="Zone B"><i class="fa-solid fa-star"></i> Zone B (Premium)</button>
            <button type="button" class="zone-tab-btn" data-zone="Zone Électrique"><i class="fa-solid fa-bolt"></i> Zone Électrique</button>
        </div>

        <!-- PLAN INTERACTIF DES PLACES -->
        <div class="parking-grid-panel">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h4 style="color: #cbd5e1; font-weight: 600;"><i class="fa-solid fa-map-location-dot"></i> Cliquez sur une place disponible pour la sélectionner :</h4>
                
                <!-- Légende -->
                <div style="display: flex; gap: 15px; font-size: 0.8rem; color: var(--qp-text-muted);">
                    <span><span style="display:inline-block; width:10px; height:10px; background:var(--status-free); border-radius:50%; margin-right:4px;"></span> Libre</span>
                    <span><span style="display:inline-block; width:10px; height:10px; background:var(--status-occupied); border-radius:50%; margin-right:4px;"></span> Occupé</span>
                    <span><span style="display:inline-block; width:10px; height:10px; background:var(--status-reserved); border-radius:50%; margin-right:4px;"></span> Réservé</span>
                    <span><span style="display:inline-block; width:10px; height:10px; background:var(--status-ev); border-radius:50%; margin-right:4px;"></span> Borne EV</span>
                </div>
            </div>

            <!-- Grille injectée via JavaScript -->
            <div id="slotsGrid" class="slots-grid">
                <div style="grid-column: 1/-1; text-align: center; padding: 40px; color: var(--qp-text-muted);">
                    <i class="fa-solid fa-spinner fa-spin fa-2x"></i><br><br>Chargement des places en temps réel...
                </div>
            </div>
        </div>

    </div>

    <!-- COLONNE DROITE : PANNEAU RÉCAPITULATIF DE RÉSERVATION -->
    <aside class="booking-summary-panel">
        <h3><i class="fa-solid fa-receipt" style="color: var(--qp-orange);"></i> Réserver la Place</h3>

        <form id="bookingForm">
            <input type="hidden" id="selectedPlaceId" name="id_parking" value="">

            <div style="background: var(--qp-surface-light); border: 1px solid var(--qp-border); border-radius: var(--radius-md); padding: 15px; margin-bottom: 20px;">
                <span style="font-size: 0.8rem; color: var(--qp-text-muted); text-transform: uppercase; font-weight: 600;">Emplacement Choisi :</span>
                <div id="selectedPlaceDisplay" style="font-size: 1.15rem; font-weight: 800; color: var(--qp-orange); margin-top: 4px;">
                    Aucune place sélectionnée
                </div>
            </div>

            <div class="form-group">
                <label for="heureDebut"><i class="fa-solid fa-clock"></i> Heure d'arrivée prévue</label>
                <input type="time" id="heureDebut" name="heure_debut" class="form-control" value="<?= date('H:i') ?>" required>
            </div>

            <div class="form-group">
                <label for="resDuration"><i class="fa-solid fa-hourglass-half"></i> Durée estimée (Heures)</label>
                <select id="resDuration" name="duree" class="form-control">
                    <option value="1" selected>1 heure</option>
                    <option value="2">2 heures</option>
                    <option value="3">3 heures</option>
                    <option value="4">4 heures</option>
                    <option value="5">5 heures</option>
                    <option value="8">8 heures (Journée)</option>
                </select>
            </div>

            <!-- Calcul automatique -->
            <div style="margin: 25px 0;">
                <div class="calc-row">
                    <span>Tarif horaire de la place :</span>
                    <span id="selectedUnitPrice" style="font-weight: 600; color: #ffffff;">--</span>
                </div>
                <div class="calc-row">
                    <span>Délai de confirmation :</span>
                    <span style="color: #fbbf24;"><i class="fa-solid fa-stopwatch"></i> 2 Heures max</span>
                </div>
                <div class="calc-row total">
                    <span>Total Estimé :</span>
                    <span id="calculatedTotal">0.000 DT</span>
                </div>
            </div>

            <?php if (isLoggedIn()): ?>
                <button type="submit" id="btnSubmitBooking" class="btn-primary" style="width: 100%;" disabled>
                    <i class="fa-solid fa-circle-check"></i> VALIDER L'EMPLACEMENT
                </button>
            <?php else: ?>
                <a href="connexion.php?redirect=recherche.php" class="btn-primary" style="display: block; text-align: center; width: 100%;">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i> Connectez-vous pour réserver
                </a>
            <?php endif; ?>
        </form>
    </aside>

</div>

<script src="assets/js/slots.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    initParkingGrid(false);

    const bookingForm = document.getElementById('bookingForm');
    if (bookingForm) {
        bookingForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            const placeId = document.getElementById('selectedPlaceId').value;
            if (!placeId) {
                alert('Veuillez d\'abord cliquer sur une place disponible (verte ou bleue) sur le plan.');
                return;
            }

            const formData = new FormData(this);
            try {
                const res = await fetch('api/create_reservation.php', {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                
                if (data.success) {
                    window.location.href = data.reservation.redirect_url;
                } else {
                    alert(data.message || 'Erreur lors de la réservation.');
                }
            } catch (err) {
                alert('Erreur réseau lors de la réservation.');
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
