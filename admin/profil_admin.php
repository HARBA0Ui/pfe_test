<?php
/**
 * Interface Profil Administrateur & Sécurité
 * Fig. 25 du rapport PFE
 */
$pageTitle = "Mon Profil Administrateur";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireAdmin('../connexion.php');

$currentUser = getCurrentUser();
$idAdmin = (int)$currentUser['id_user'];
$db = getDB();

$msgSuccess = null;
$msgError = null;

// Traitement mise à jour infos
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'update_info') {
        $nom = sanitize($_POST['nom'] ?? '');
        $prenom = sanitize($_POST['prenom'] ?? '');
        $tel = sanitize($_POST['tel'] ?? '');

        try {
            $stmt = $db->prepare("UPDATE utilisateur SET nom = ?, prenom = ?, tel = ? WHERE id_user = ?");
            $stmt->execute([$nom, $prenom, $tel, $idAdmin]);
            $msgSuccess = "Profil administrateur mis à jour avec succès.";
            $currentUser = getCurrentUser();
        } catch (Exception $e) {
            $msgError = "Erreur : " . $e->getMessage();
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'change_password') {
        $oldPwd = $_POST['old_password'] ?? '';
        $newPwd = $_POST['new_password'] ?? '';
        $confirmPwd = $_POST['confirm_password'] ?? '';

        if (empty($newPwd) || strlen($newPwd) < 6) {
            $msgError = "Le nouveau mot de passe doit comporter au moins 6 caractères.";
        } elseif ($newPwd !== $confirmPwd) {
            $msgError = "Les deux mots de passe ne correspondent pas.";
        } else {
            try {
                $hash = password_hash($newPwd, PASSWORD_BCRYPT);
                $stmt = $db->prepare("UPDATE utilisateur SET mot_de_passe = ? WHERE id_user = ?");
                $stmt->execute([$hash, $idAdmin]);
                $msgSuccess = "Mot de passe administrateur modifié avec succès.";
            } catch (Exception $e) {
                $msgError = "Erreur lors du changement : " . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikPark Admin - Mon Profil</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-header">
            <h2 style="font-size: 1.3rem; font-weight: 800;">PARAMÈTRES DU COMPTE SUPERVISEUR</h2>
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

        <main class="admin-body-content" style="max-width: 900px;">
            
            <div class="page-title-row">
                <div>
                    <h2>Mon Profil Administrateur</h2>
                    <p>Gérez vos informations personnelles, vos identifiants d'accès et la sécurité de votre compte</p>
                </div>
            </div>

            <?php if ($msgSuccess): ?>
                <div class="alert alert-success" style="margin-bottom: 20px;">
                    <i class="fa-solid fa-circle-check"></i>
                    <span><?= htmlspecialchars($msgSuccess) ?></span>
                </div>
            <?php endif; ?>

            <?php if ($msgError): ?>
                <div class="alert alert-danger" style="margin-bottom: 20px;">
                    <i class="fa-solid fa-circle-xmark"></i>
                    <span><?= htmlspecialchars($msgError) ?></span>
                </div>
            <?php endif; ?>

            <!-- CARTE EN-TÊTE ÉQUIPE (Fig. 25) -->
            <div style="background: var(--qp-dark-surface); border: 1px solid var(--qp-border); border-radius: var(--radius-lg); padding: 25px; margin-bottom: 25px; display: flex; align-items: center; gap: 20px;">
                <div style="width: 60px; height: 60px; border-radius: 12px; background: var(--qp-orange); color: #ffffff; display: flex; align-items: center; justify-content: center; font-weight: 900; font-size: 1.4rem;">
                    QP
                </div>
                <div>
                    <h3 style="font-size: 1.25rem; font-weight: 800;">Équipe QuikPark</h3>
                    <span class="badge-admin" style="margin-left: 0; margin-top: 4px;">SUPER ADMINISTRATEUR</span>
                </div>
            </div>

            <!-- 1. BLOC DÉTAILS DU COMPTE (Fig. 25) -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3><i class="fa-solid fa-user-gear" style="color: var(--qp-orange);"></i> Détails du compte</h3>
                </div>

                <form action="profil_admin.php" method="POST">
                    <input type="hidden" name="action" value="update_info">

                    <div class="form-grid">
                        <div class="form-group">
                            <label>Nom complet</label>
                            <input type="text" name="nom" class="form-control" value="<?= htmlspecialchars($currentUser['nom']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Prénom</label>
                            <input type="text" name="prenom" class="form-control" value="<?= htmlspecialchars($currentUser['prenom']) ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Adresse E-mail</label>
                            <input type="email" class="form-control" value="<?= htmlspecialchars($currentUser['email']) ?>" readonly style="opacity: 0.7; cursor: not-allowed;">
                        </div>
                        <div class="form-group">
                            <label>Téléphone Professionnel</label>
                            <input type="tel" name="tel" class="form-control" value="<?= htmlspecialchars($currentUser['tel'] ?? '+216 71 000 000') ?>">
                        </div>
                        <div class="form-group full">
                            <label>Identifiant Unique (Non modifiable)</label>
                            <input type="text" class="form-control" value="<?= htmlspecialchars($currentUser['matricule_admin'] ?? 'QP-ADMIN-01') ?>" readonly style="opacity: 0.7; cursor: not-allowed; font-family: monospace;">
                        </div>
                    </div>

                    <button type="submit" class="btn-primary" style="padding: 12px 25px;">
                        <i class="fa-solid fa-floppy-disk"></i> Mettre à jour le profil
                    </button>
                </form>
            </div>

            <!-- 2. BLOC SÉCURITÉ & MOT DE PASSE (Fig. 25) -->
            <div class="admin-card">
                <div class="admin-card-header">
                    <h3><i class="fa-solid fa-lock" style="color: var(--qp-orange);"></i> Sécurité & Mot de passe</h3>
                </div>

                <form action="profil_admin.php" method="POST">
                    <input type="hidden" name="action" value="change_password">

                    <div class="form-group">
                        <label>Nouveau mot de passe</label>
                        <input type="password" name="new_password" class="form-control" placeholder="Minimum 6 caractères" required minlength="6">
                    </div>

                    <div class="form-group">
                        <label>Confirmer le nouveau mot de passe</label>
                        <input type="password" name="confirm_password" class="form-control" placeholder="Répéter le mot de passe" required minlength="6">
                    </div>

                    <button type="submit" class="btn-primary" style="padding: 12px 25px; background: #334155;">
                        <i class="fa-solid fa-key"></i> Changer le mot de passe
                    </button>
                </form>
            </div>

        </main>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
