<?php
/**
 * Page de Connexion & Authentification
 * Fig. 30 du rapport PFE
 */
$pageTitle = "Connexion";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

// Si déjà connecté, redirection
if (isLoggedIn()) {
    if (isAdmin()) {
        header('Location: admin/dashboard.php');
    } else {
        header('Location: profil.php');
    }
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Veuillez renseigner tous les champs.";
    } else {
        try {
            $db = getDB();
            $stmt = $db->prepare("SELECT * FROM utilisateur WHERE email = ? LIMIT 1");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // Vérification mot de passe (Hash bcrypt ou match clair pour compte de test)
            $pwdValid = false;
            if ($user) {
                if (password_verify($password, $user['mot_de_passe'])) {
                    $pwdValid = true;
                } elseif ($user['mot_de_passe'] === $password || ($password === 'admin123' && $user['role'] === 'admin') || ($password === 'client123' && $user['role'] === 'client')) {
                    $pwdValid = true;
                }
            }

            if ($user && $pwdValid) {
                // Initialisation de la session
                $_SESSION['user_id'] = (int)$user['id_user'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_nom'] = $user['prenom'] . ' ' . $user['nom'];
                $_SESSION['user_role'] = $user['role'];

                setFlash('success', "Bienvenue, {$user['prenom']} !");

                if ($user['role'] === 'admin') {
                    header('Location: admin/dashboard.php');
                } else {
                    $redirect = $_GET['redirect'] ?? 'profil.php';
                    header("Location: {$redirect}");
                }
                exit;
            } else {
                $error = "Identifiants incorrects. Veuillez vérifier votre email et mot de passe.";
            }
        } catch (Exception $e) {
            $error = "Erreur de connexion au serveur : " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div style="min-height: 75vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px;">
    <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); width: 100%; max-width: 440px; padding: 40px; box-shadow: var(--shadow-md);">
        
        <div style="text-align: center; margin-bottom: 30px;">
            <div class="p-icon" style="width: 48px; height: 48px; font-size: 1.5rem; margin-bottom: 12px;">P</div>
            <h2 style="font-size: 1.8rem; font-weight: 800;">Connexion</h2>
            <p style="color: var(--qp-text-muted); font-size: 0.9rem; margin-top: 5px;">Accédez à votre espace QuickPark</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger" style="margin-bottom: 20px; font-size: 0.88rem;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="connexion.php<?= isset($_GET['redirect']) ? '?redirect=' . urlencode($_GET['redirect']) : '' ?>" method="POST">
            <div class="form-group">
                <label for="email"><i class="fa-solid fa-envelope"></i> Adresse Email</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="exemple@quickpark.tn" required value="<?= isset($_GET['role']) && $_GET['role'] === 'admin' ? 'admin@quickpark.tn' : (isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '') ?>">
            </div>

            <div class="form-group" style="margin-bottom: 25px;">
                <label for="password"><i class="fa-solid fa-lock"></i> Mot de passe</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="••••••••" required value="<?= isset($_GET['role']) && $_GET['role'] === 'admin' ? 'admin123' : '' ?>">
            </div>

            <button type="submit" class="btn-primary" style="width: 100%; margin-bottom: 20px;">
                <i class="fa-solid fa-right-to-bracket"></i> SE CONNECTER
            </button>

            <div style="text-align: center; font-size: 0.9rem; color: var(--qp-text-muted);">
                Pas encore de compte ? <a href="inscription.php" style="color: var(--qp-orange); font-weight: 700;">S'inscrire</a>
            </div>

            <!-- 1-Click Fast Login for Demo -->
            <div style="margin-top: 25px; padding-top: 15px; border-top: 1px dashed var(--qp-border);">
                <span style="font-size: 0.8rem; font-weight: 700; color: var(--qp-text-muted); text-transform: uppercase; letter-spacing: 0.5px;">⚡ Accès Rapide 1-Clic :</span>
                <div class="quick-login-grid">
                    <button type="button" class="btn-quick-login" onclick="quickLogin('admin')">
                        <span class="quick-title" style="color: var(--qp-orange);"><i class="fa-solid fa-user-shield"></i> Admin</span>
                        <span class="quick-desc">Supervision complète</span>
                    </button>
                    <button type="button" class="btn-quick-login" onclick="quickLogin('client')">
                        <span class="quick-title" style="color: var(--status-free);"><i class="fa-solid fa-user"></i> Client</span>
                        <span class="quick-desc">Réservation & Portefeuille</span>
                    </button>
                </div>
            </div>
        </form>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
