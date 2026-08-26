/**
 * Moteur interactif des Places de Parking QuickPark
 * Gère le chargement, les filtres par zone, le calcul des tarifs et la sélection de place
 */

let allSlots = [];
let selectedSlot = null;
let currentZoneFilter = 'all';

/**
 * Initialisation du plan de parking
 */
function initParkingGrid(isAdminMode = false) {
    loadSlots(isAdminMode);
    
    // Filtres par zone
    const tabButtons = document.querySelectorAll('.zone-tab-btn');
    tabButtons.forEach(btn => {
        btn.addEventListener('click', () => {
            tabButtons.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            currentZoneFilter = btn.getAttribute('data-zone');
            renderSlots(isAdminMode);
        });
    });

    // Écouteurs de changement d'horaires pour calcul automatique
    const durationInput = document.getElementById('resDuration');
    if (durationInput) {
        durationInput.addEventListener('change', updatePriceCalculation);
        durationInput.addEventListener('input', updatePriceCalculation);
    }
}

/**
 * Chargement des places via API
 */
async function loadSlots(isAdminMode = false) {
    try {
        const response = await fetch('api/get_slots.php');
        const data = await response.json();
        
        if (data.success) {
            allSlots = data.slots;
            updateCounters(data.stats);
            renderSlots(isAdminMode);
        }
    } catch (err) {
        console.error("Erreur de chargement des places:", err);
    }
}

/**
 * Mise à jour des compteurs KPI
 */
function updateCounters(stats) {
    if (!stats) return;
    const totalEl = document.getElementById('statTotal');
    const freeEl = document.getElementById('statFree');
    const occupiedEl = document.getElementById('statOccupied');
    const evEl = document.getElementById('statEv');

    if (totalEl) totalEl.innerText = stats.total || 0;
    if (freeEl) freeEl.innerText = stats.libres || 0;
    if (occupiedEl) occupiedEl.innerText = stats.occupes || 0;
    if (evEl) evEl.innerText = stats.electriques || 0;
}

/**
 * Affichage des cartes de place
 */
function renderSlots(isAdminMode = false) {
    const grid = document.getElementById('slotsGrid');
    if (!grid) return;

    grid.innerHTML = '';

    const filtered = allSlots.filter(s => {
        if (currentZoneFilter === 'all') return true;
        return s.zone === currentZoneFilter;
    });

    filtered.forEach(slot => {
        const card = document.createElement('div');
        let statusClass = 'free';
        let statusText = 'Libre';

        if (slot.statut === 'occupe') {
            statusClass = 'occupied';
            statusText = 'Occupé';
        } else if (slot.statut === 'reserve') {
            statusClass = 'reserved';
            statusText = 'Réservé';
        } else if (slot.statut === 'maintenance') {
            statusClass = 'occupied';
            statusText = 'Maintenance';
        } else if (slot.type_place === 'electrique') {
            statusClass = 'ev';
            statusText = 'Borne EV';
        }

        card.className = `slot-card ${statusClass}`;
        card.setAttribute('data-id', slot.id_parking);
        
        if (selectedSlot && selectedSlot.id_parking === slot.id_parking) {
            card.classList.add('selected');
        }

        card.innerHTML = `
            <div class="slot-id">${slot.numero_place}</div>
            <div class="slot-status-badge">${statusText}</div>
        `;

        card.addEventListener('click', () => {
            if (isAdminMode) {
                selectSlotAdmin(slot);
            } else {
                if (slot.statut === 'disponible') {
                    selectSlotClient(slot);
                } else {
                    alert(`La place ${slot.numero_place} n'est pas disponible actuellement (${statusText}).`);
                }
            }
        });

        grid.appendChild(card);
    });
}

/**
 * Sélection de place côté Client
 */
function selectSlotClient(slot) {
    selectedSlot = slot;
    document.querySelectorAll('.slot-card').forEach(c => c.classList.remove('selected'));
    
    const selectedEl = document.querySelector(`.slot-card[data-id="${slot.id_parking}"]`);
    if (selectedEl) selectedEl.classList.add('selected');

    const displayPlace = document.getElementById('selectedPlaceDisplay');
    const inputPlace = document.getElementById('selectedPlaceId');
    const unitPriceEl = document.getElementById('selectedUnitPrice');
    const submitBtn = document.getElementById('btnSubmitBooking');

    if (displayPlace) displayPlace.innerText = `${slot.zone} - Place ${slot.numero_place} (${slot.type_place.toUpperCase()})`;
    if (inputPlace) inputPlace.value = slot.id_parking;
    if (unitPriceEl) unitPriceEl.innerText = parseFloat(slot.prix_heure).toFixed(3) + ' DT/h';
    if (submitBtn) submitBtn.disabled = false;

    updatePriceCalculation();
}

/**
 * Calcul dynamique du montant de réservation
 */
function updatePriceCalculation() {
    if (!selectedSlot) return;
    const durationInput = document.getElementById('resDuration');
    const totalEl = document.getElementById('calculatedTotal');
    const hours = durationInput ? parseFloat(durationInput.value) || 1 : 1;
    const rate = parseFloat(selectedSlot.prix_heure) || 1.200;
    const total = hours * rate;

    if (totalEl) {
        totalEl.innerText = total.toFixed(3) + ' DT';
    }
}

/**
 * Sélection de place côté Admin (Volet de modification rapide)
 */
function selectSlotAdmin(slot) {
    selectedSlot = slot;
    document.querySelectorAll('.slot-card').forEach(c => c.classList.remove('selected'));
    
    const selectedEl = document.querySelector(`.slot-card[data-id="${slot.id_parking}"]`);
    if (selectedEl) selectedEl.classList.add('selected');

    const adminPlaceTitle = document.getElementById('adminPlaceTitle');
    const adminPlaceId = document.getElementById('adminPlaceId');
    const adminPlaceType = document.getElementById('adminPlaceType');
    const adminPlaceStatus = document.getElementById('adminPlaceStatus');
    const adminPlacePrice = document.getElementById('adminPlacePrice');
    const adminPlaceNotes = document.getElementById('adminPlaceNotes');

    if (adminPlaceTitle) adminPlaceTitle.innerText = `${slot.zone} - ${slot.numero_place}`;
    if (adminPlaceId) adminPlaceId.value = slot.id_parking;
    if (adminPlaceType) adminPlaceType.value = slot.type_place;
    if (adminPlaceStatus) adminPlaceStatus.value = slot.statut;
    if (adminPlacePrice) adminPlacePrice.value = parseFloat(slot.prix_heure).toFixed(3);
    if (adminPlaceNotes) adminPlaceNotes.value = slot.note_maintenance || '';
}
