<?php
/**
 * Page d'Inscription Client
 * Fig. 31 du rapport PFE
 */
$pageTitle = "Inscription";
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/auth_check.php';

if (isLoggedIn()) {
    header('Location: profil.php');
    exit;
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nom = sanitize($_POST['nom'] ?? '');
    $prenom = sanitize($_POST['prenom'] ?? '');
    $adresse = sanitize($_POST['adresse'] ?? '');
    $telephone = sanitize($_POST['telephone'] ?? '');
    $matricule = sanitize($_POST['matricule'] ?? '123 TUN 0000');
    $email = sanitize($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($nom) || empty($prenom) || empty($email) || empty($password)) {
        $error = "Veuillez remplir tous les champs obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = "Format d'adresse email invalide.";
    } else {
        try {
            $db = getDB();
            
            // 1. Vérification si l'email existe déjà
            $stmtCheck = $db->prepare("SELECT id_user FROM utilisateur WHERE email = ?");
            $stmtCheck->execute([$email]);
            if ($stmtCheck->fetch()) {
                $error = "Un compte avec cette adresse email existe déjà. Veuillez vous connecter.";
            } else {
                $db->beginTransaction();

                // 2. Hash du mot de passe
                $passwordHash = password_hash($password, PASSWORD_BCRYPT);

                // 3. Insertion dans `utilisateur`
                $stmtUser = $db->prepare("
                    INSERT INTO utilisateur (nom, prenom, email, mot_de_passe, tel, adress, role, date_creation)
                    VALUES (?, ?, ?, ?, ?, ?, 'client', NOW())
                ");
                $stmtUser->execute([$nom, $prenom, $email, $passwordHash, $telephone, $adresse]);
                $idUser = $db->lastInsertId();

                // 4. Insertion dans `client` (avec solde 0 et points 0)
                $stmtClient = $db->prepare("INSERT INTO client (id_client, Points_fidelite, solde_wallet) VALUES (?, 0, 0.000)");
                $stmtClient->execute([$idUser]);

                // 5. Insertion dans `vehicule`
                $stmtVehicule = $db->prepare("INSERT INTO vehicule (id_client, referance, marque, modele) VALUES (?, ?, 'Véhicule', 'Standard')");
                $stmtVehicule->execute([$idUser, $matricule]);

                $db->commit();

                // Auto-connexion
                $_SESSION['user_id'] = (int)$idUser;
                $_SESSION['user_email'] = $email;
                $_SESSION['user_nom'] = $prenom . ' ' . $nom;
                $_SESSION['user_role'] = 'client';

                setFlash('success', "Votre compte a été créé avec succès ! Bienvenue sur QuickPark.");
                header('Location: profil.php');
                exit;
            }
        } catch (Exception $e) {
            if (isset($db) && $db->inTransaction()) {
                $db->rollBack();
            }
            $error = "Erreur lors de la création du compte : " . $e->getMessage();
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<div style="min-height: 80vh; display: flex; align-items: center; justify-content: center; padding: 40px 20px;">
    <div style="background: var(--qp-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); width: 100%; max-width: 520px; padding: 40px; box-shadow: var(--shadow-md);">
        
        <div style="text-align: center; margin-bottom: 25px;">
            <div class="p-icon" style="width: 48px; height: 48px; font-size: 1.5rem; margin-bottom: 12px;">P</div>
            <h2 style="font-size: 1.8rem; font-weight: 800;">Inscription</h2>
            <p style="color: var(--qp-text-muted); font-size: 0.9rem; margin-top: 5px;">Créez votre compte pour réserver vos places en temps réel</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger" style="margin-bottom: 20px; font-size: 0.88rem;">
                <i class="fa-solid fa-circle-exclamation"></i>
                <span><?= htmlspecialchars($error) ?></span>
            </div>
        <?php endif; ?>

        <form action="inscription.php" method="POST">
            <div class="form-grid" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="nom">Nom *</label>
                    <input type="text" id="nom" name="nom" class="form-control" placeholder="Nom" required value="<?= isset($_POST['nom']) ? htmlspecialchars($_POST['nom']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="prenom">Prénom *</label>
                    <input type="text" id="prenom" name="prenom" class="form-control" placeholder="Prénom" required value="<?= isset($_POST['prenom']) ? htmlspecialchars($_POST['prenom']) : '' ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="adresse">Adresse de résidence</label>
                <input type="text" id="adresse" name="adresse" class="form-control" placeholder="Ex: Tunis Lafayette, Ariana..." value="<?= isset($_POST['adresse']) ? htmlspecialchars($_POST['adresse']) : '' ?>">
            </div>

            <div class="form-grid" style="margin-bottom: 0;">
                <div class="form-group">
                    <label for="telephone">Téléphone</label>
                    <input type="tel" id="telephone" name="telephone" class="form-control" placeholder="+216 XX XXX XXX" value="<?= isset($_POST['telephone']) ? htmlspecialchars($_POST['telephone']) : '' ?>">
                </div>

                <div class="form-group">
                    <label for="matricule">N° Immatriculation</label>
                    <input type="text" id="matricule" name="matricule" class="form-control" placeholder="Ex: 123 TUN 4567" value="<?= isset($_POST['matricule']) ? htmlspecialchars($_POST['matricule']) : '' ?>">
                </div>
            </div>

            <div class="form-group">
                <label for="email">Adresse Email *</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="exemple@quickpark.tn" required value="<?= isset($_POST['email']) ? htmlspecialchars($_POST['email']) : '' ?>">
            </div>

            <div class="form-group" style="margin-bottom: 25px;">
                <label for="password">Mot de passe *</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Minimum 6 caractères" required minlength="6">
            </div>

            <button type="submit" class="btn-primary" style="width: 100%; margin-bottom: 20px;">
                <i class="fa-solid fa-user-plus"></i> S'INSCRIRE
            </button>

            <div style="text-align: center; font-size: 0.9rem; color: var(--qp-text-muted);">
                Déjà inscrit ? <a href="connexion.php" style="color: var(--qp-orange); font-weight: 700;">Se connecter</a>
            </div>
        </form>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
