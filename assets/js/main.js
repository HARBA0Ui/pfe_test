/**
 * Interactions Générales QuickPark
 * - Smooth Scrolling & Offset
 * - Barres de chargement & Spinners dynamiques
 * - Redirections douces & Auto-login
 */

// Création dynamique de la barre de progression supérieure
function initTopProgressBar() {
    if (!document.getElementById('qp-top-progress')) {
        const bar = document.createElement('div');
        bar.id = 'qp-top-progress';
        document.body.prepend(bar);
    }
}

// Animation de la barre de progression
function startProgress() {
    initTopProgressBar();
    const bar = document.getElementById('qp-top-progress');
    if (!bar) return;
    bar.style.opacity = '1';
    bar.style.width = '25%';
    setTimeout(() => { bar.style.width = '65%'; }, 150);
    setTimeout(() => { bar.style.width = '85%'; }, 350);
}

function finishProgress() {
    const bar = document.getElementById('qp-top-progress');
    if (!bar) return;
    bar.style.width = '100%';
    setTimeout(() => {
        bar.style.opacity = '0';
        setTimeout(() => { bar.style.width = '0%'; }, 300);
    }, 200);
}

// Gestionnaire du chargeur global (Overlay Loader)
function showGlobalLoader(message = 'Chargement en cours...') {
    let overlay = document.getElementById('qpGlobalLoader');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'qpGlobalLoader';
        overlay.className = 'qp-loader-overlay';
        overlay.innerHTML = `
            <div class="qp-spinner-ring"></div>
            <div class="qp-loader-msg" id="qpGlobalLoaderMsg">${message}</div>
        `;
        document.body.appendChild(overlay);
    } else {
        document.getElementById('qpGlobalLoaderMsg').textContent = message;
    }
    // Forcer le reflow puis ajouter la classe
    overlay.offsetHeight;
    overlay.classList.add('active');
    startProgress();
}

function hideGlobalLoader() {
    const overlay = document.getElementById('qpGlobalLoader');
    if (overlay) {
        overlay.classList.remove('active');
    }
    finishProgress();
}

// Redirection avec animation fluide
function smoothRedirect(url, message = 'Redirection en cours...') {
    showGlobalLoader(message);
    setTimeout(() => {
        window.location.href = url;
    }, 400);
}

// Auto-remplissage et soumission rapide pour la démo
function quickLogin(role) {
    const emailInput = document.getElementById('email');
    const passwordInput = document.getElementById('password');
    const form = document.querySelector('form');

    if (!emailInput || !passwordInput || !form) return;

    if (role === 'admin') {
        emailInput.value = 'admin@quickpark.tn';
        passwordInput.value = 'admin123';
        showGlobalLoader('Connexion Administrateur en cours...');
    } else {
        emailInput.value = 'achwek.jlassi@gmail.com';
        passwordInput.value = 'client123';
        showGlobalLoader('Connexion Client en cours...');
    }

    setTimeout(() => {
        form.submit();
    }, 350);
}

document.addEventListener('DOMContentLoaded', () => {
    initTopProgressBar();
    finishProgress();

    // 1. Auto-dismiss des alertes avec fondu doux
    const flashAlerts = document.querySelectorAll('.alert');
    flashAlerts.forEach(alert => {
        setTimeout(() => {
            alert.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            alert.style.opacity = '0';
            alert.style.transform = 'translateY(-10px)';
            setTimeout(() => alert.remove(), 400);
        }, 5000);
    });

    // 2. Défilement doux intelligent avec compensation navbar
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function(e) {
            const targetId = this.getAttribute('href');
            if (targetId && targetId !== '#' && targetId.length > 1) {
                const targetEl = document.querySelector(targetId);
                if (targetEl) {
                    e.preventDefault();
                    const headerHeight = document.querySelector('.main-header')?.offsetHeight || 80;
                    const elementPosition = targetEl.getBoundingClientRect().top;
                    const offsetPosition = elementPosition + window.pageYOffset - headerHeight - 15;

                    window.scrollTo({
                        top: offsetPosition,
                        behavior: 'smooth'
                    });
                }
            }
        });
    });

    // 3. Spinner dynamique sur tous les formulaires standard lors de la soumission
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && !submitBtn.classList.contains('btn-loading') && !submitBtn.dataset.noSpinner) {
                const originalHtml = submitBtn.innerHTML;
                submitBtn.classList.add('btn-loading');
                submitBtn.innerHTML = `
                    <span class="btn-text-hide">${originalHtml}</span>
                    <span class="btn-spinner-overlay">
                        <i class="fa-solid fa-circle-notch fa-spin"></i> Traitement...
                    </span>
                `;
                startProgress();
            }
        });
    });

    // 4. Animation sur les liens internes pour une navigation fluide
    document.querySelectorAll('a:not([target="_blank"]):not([href^="#"]):not([href^="javascript:"])').forEach(link => {
        link.addEventListener('click', function(e) {
            const href = this.getAttribute('href');
            if (href && !href.startsWith('tel:') && !href.startsWith('mailto:') && !this.classList.contains('no-loader')) {
                startProgress();
            }
        });
    });
});

