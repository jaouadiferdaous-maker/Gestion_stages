<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('encadrant');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stmt = $pdo->prepare("SELECT e.*, u.username FROM encadrants e INNER JOIN users u ON u.id = e.user_id WHERE e.user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();
if (!$moi) { $moi = ensureEncadrantFiche($pdo, (int)$_SESSION['user_id']); }

$navActive = 'profil';
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (($_POST['action'] ?? '') === 'infos') {
        $email = trim($_POST['email'] ?? '');
        $telephone = trim($_POST['telephone'] ?? '');
        $pdo->prepare("UPDATE encadrants SET email = ?, telephone = ? WHERE id = ?")
            ->execute([$email ?: null, $telephone ?: null, $moi['id']]);
        $message = "<div class='alert alert-success'>Coordonnées mises à jour.</div>";
        $moi['email'] = $email;
        $moi['telephone'] = $telephone;
    } elseif (($_POST['action'] ?? '') === 'password') {
        $actuel = $_POST['mdp_actuel'] ?? '';
        $nouveau = $_POST['mdp_nouveau'] ?? '';
        $confirme = $_POST['mdp_confirme'] ?? '';

        $stmtU = $pdo->prepare("SELECT password_hash FROM users WHERE id = ?");
        $stmtU->execute([$_SESSION['user_id']]);
        $hashActuel = $stmtU->fetchColumn();

        if (!password_verify($actuel, $hashActuel)) {
            $message = "<div class='alert alert-danger'>Mot de passe actuel incorrect.</div>";
        } elseif (strlen($nouveau) < 6) {
            $message = "<div class='alert alert-danger'>Le nouveau mot de passe doit contenir au moins 6 caractères.</div>";
        } elseif ($nouveau !== $confirme) {
            $message = "<div class='alert alert-danger'>La confirmation ne correspond pas.</div>";
        } else {
            $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
                ->execute([password_hash($nouveau, PASSWORD_DEFAULT), $_SESSION['user_id']]);
            $message = "<div class='alert alert-success'>Mot de passe modifié avec succès.</div>";
        }
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Mon profil</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>
<div class="box box-narrow">
    <div class="d-flex justify-content-between mb-3">
        <h2>Mon profil</h2>
    </div>

    <?= $message ?>

    <h5>Informations</h5>
    <form method="POST" class="mb-4">
<?= csrf_field() ?>
        <input type="hidden" name="action" value="infos">
        <div class="mb-2">
            <label>Nom d'utilisateur</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($moi['username']) ?>" disabled>
        </div>
        <div class="mb-2">
            <label>Nom et prénom</label>
            <input type="text" class="form-control" value="<?= htmlspecialchars($moi['nom'].' '.$moi['prenom']) ?>" disabled>
        </div>
        <div class="mb-2">
            <label>Email</label>
            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($moi['email'] ?? '') ?>">
        </div>
        <div class="mb-2">
            <label>Téléphone</label>
            <input type="text" name="telephone" class="form-control" value="<?= htmlspecialchars($moi['telephone'] ?? '') ?>">
        </div>
        <button class="btn btn-primary">Enregistrer</button>
    </form>

    <h5>Changer mon mot de passe</h5>
    <form method="POST">
<?= csrf_field() ?>
        <input type="hidden" name="action" value="password">
        <div class="mb-2">
            <label>Mot de passe actuel</label>
            <input type="password" name="mdp_actuel" class="form-control" required>
        </div>
        <div class="mb-2">
            <label>Nouveau mot de passe</label>
            <input type="password" name="mdp_nouveau" class="form-control" required minlength="6">
        </div>
        <div class="mb-2">
            <label>Confirmer le nouveau mot de passe</label>
            <input type="password" name="mdp_confirme" class="form-control" required minlength="6">
        </div>
        <button class="btn btn-primary">Changer le mot de passe</button>
    </form>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>