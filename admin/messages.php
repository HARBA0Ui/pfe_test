<?php
/**
 * Boîte de Réception des Réclamations & Messages (Admin)
 */
$pageTitle = "Messages & Réclamations";
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/auth_check.php';

requireAdmin('../connexion.php');

$currentUser = getCurrentUser();
$db = getDB();

// Action marquer comme lu ou répondre
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'reply') {
    $idMsg = (int)$_POST['id_message'];
    $reponse = sanitize($_POST['reponse'] ?? '');

    $stmt = $db->prepare("UPDATE message SET reponse = ?, statut_lecture = 1, id_admin = ? WHERE id_message = ?");
    $stmt->execute([$reponse, $currentUser['id_user'], $idMsg]);
    setFlash('success', "Réponse enregistrée.");
    header('Location: messages.php');
    exit;
}

$stmt = $db->query("
    SELECT m.*, u.nom, u.prenom
    FROM message m
    LEFT JOIN utilisateur u ON m.id_client = u.id_user
    ORDER BY m.id_message DESC
");
$messages = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QuikPark Admin - Messages</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin.css">
</head>
<body class="admin-body">

    <?php require_once __DIR__ . '/../includes/admin_sidebar.php'; ?>

    <div class="admin-main">
        <header class="admin-header">
            <h2 style="font-size: 1.3rem; font-weight: 800;">BOÎTE DE RÉCEPTION & SUPPORT CLIENT</h2>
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
            
            <div class="page-title-row">
                <div>
                    <h2>Messages & Réclamations</h2>
                    <p>Traitez les demandes des automobilistes et résolvez les litiges</p>
                </div>
            </div>

            <div class="admin-card">
                <?php if (empty($messages)): ?>
                    <p style="text-align: center; color: var(--qp-text-muted); padding: 40px;">Aucun message reçu.</p>
                <?php else: ?>
                    <div style="display: grid; gap: 20px;">
                        <?php foreach ($messages as $msg): ?>
                            <div style="background: var(--qp-dark-primary); border: 1px solid var(--qp-border); border-radius: var(--radius-md); padding: 20px;">
                                <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                    <div>
                                        <h4 style="font-size: 1.1rem; color: #ffffff;">
                                            <?= htmlspecialchars($msg['sujet']) ?>
                                            <?php if (!$msg['statut_lecture']): ?>
                                                <span class="badge badge-danger" style="margin-left: 8px;">Nouveau</span>
                                            <?php endif; ?>
                                        </h4>
                                        <small style="color: var(--qp-text-muted);">
                                            De : <strong><?= htmlspecialchars($msg['nom_complet'] ?: ($msg['prenom'] . ' ' . $msg['nom'])) ?></strong> 
                                            (<?= htmlspecialchars($msg['email']) ?><?= $msg['telephone'] ? ' | ' . htmlspecialchars($msg['telephone']) : '' ?>)
                                            — <?= htmlspecialchars($msg['date_envoi']) ?>
                                        </small>
                                    </div>
                                </div>

                                <p style="background: rgba(255,255,255,0.02); padding: 12px 15px; border-radius: var(--radius-sm); font-size: 0.92rem; color: #cbd5e1; margin-bottom: 15px;">
                                    <?= nl2br(htmlspecialchars($msg['contenu'])) ?>
                                </p>

                                <?php if (!empty($msg['reponse'])): ?>
                                    <div style="background: rgba(16, 185, 129, 0.1); border-left: 3px solid var(--status-success); padding: 10px 15px; border-radius: 4px; font-size: 0.88rem; color: #a7f3d0; margin-bottom: 10px;">
                                        <strong>Réponse de l'administration :</strong><br>
                                        <?= nl2br(htmlspecialchars($msg['reponse'])) ?>
                                    </div>
                                <?php endif; ?>

                                <details style="margin-top: 10px;">
                                    <summary style="color: var(--qp-orange); font-size: 0.85rem; font-weight: 600; cursor: pointer;">
                                        <i class="fa-solid fa-reply"></i> Répondre / Noter une réponse
                                    </summary>
                                    <form action="messages.php" method="POST" style="margin-top: 12px;">
                                        <input type="hidden" name="action" value="reply">
                                        <input type="hidden" name="id_message" value="<?= $msg['id_message'] ?>">
                                        <textarea name="reponse" class="form-control" rows="2" placeholder="Tapez votre réponse ici..." required><?= htmlspecialchars($msg['reponse'] ?? '') ?></textarea>
                                        <button type="submit" class="btn-primary" style="margin-top: 8px; padding: 8px 16px; font-size: 0.85rem;">
                                            Enregistrer la réponse
                                        </button>
                                    </form>
                                </details>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

        </main>
    </div>

    <script src="../assets/js/main.js"></script>
</body>
</html>
