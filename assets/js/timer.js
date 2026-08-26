/**
 * Gestionnaire de compte à rebours pour réservation QuickPark
 * Règle métier : 2 heures maximum avant confirmation obligatoire
 */
function initReservationCountdown(createdAtTimestamp, durationHours = 2, timerElementId = 'countdownTimer') {
    const timerElement = document.getElementById(timerElementId);
    if (!timerElement) return;

    // Calcul de l'heure d'expiration (Création + 2 heures)
    const startTime = new Date(createdAtTimestamp).getTime();
    const expiryTime = startTime + (durationHours * 60 * 60 * 1000);

    function updateTimer() {
        const now = new Date().getTime();
        const distance = expiryTime - now;

        if (distance <= 0) {
            timerElement.innerHTML = "00:00:00 - Expirée";
            timerElement.style.color = "#ef4444";
            clearInterval(interval);
            
            // Notification et redirection / rafraîchissement
            setTimeout(() => {
                alert("Votre délai de confirmation de 2 heures est expiré. La réservation a été automatiquement annulée et la place libérée.");
                window.location.reload();
            }, 1000);
            return;
        }

        const hours = Math.floor((distance % (1000 * 60 * 60 * 24)) / (1000 * 60 * 60));
        const minutes = Math.floor((distance % (1000 * 60 * 60)) / (1000 * 60));
        const seconds = Math.floor((distance % (1000 * 60)) / 1000);

        const pad = (n) => n.toString().padStart(2, '0');
        timerElement.innerHTML = `${pad(hours)}:${pad(minutes)}:${pad(seconds)}`;
    }

    updateTimer();
    const interval = setInterval(updateTimer, 1000);
}
