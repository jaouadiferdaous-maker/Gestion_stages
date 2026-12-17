<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/connexion.php";

$err = "";
$success = "";
$token = trim($_GET["token"] ?? $_POST["token"] ?? "");

// Vérifier la validité du token
$reset = null;
if ($token !== "") {
  $stmt = $pdo->prepare("
    SELECT pr.id, pr.user_id, pr.expires_at, pr.used, u.username
    FROM password_resets pr
    JOIN users u ON u.id = pr.user_id
    WHERE pr.token = ? LIMIT 1
  ");
  $stmt->execute([$token]);
  $reset = $stmt->fetch();
}

$tokenValide = $reset && !$reset['used'] && strtotime($reset['expires_at']) > time();

if (!$token || !$tokenValide) {
  $err = "Ce lien de réinitialisation est invalide ou a expiré.";
}

if ($tokenValide && $_SERVER["REQUEST_METHOD"] === "POST") {
  $password     = (string)($_POST["password"] ?? "");
  $passwordConf = (string)($_POST["password_confirm"] ?? "");

  if (strlen($password) < 6) {
    $err = "Le mot de passe doit contenir au moins 6 caractères.";
  } elseif ($password !== $passwordConf) {
    $err = "Les mots de passe ne correspondent pas.";
  } else {
    $hash = password_hash($password, PASSWORD_DEFAULT);

    $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")
        ->execute([$hash, $reset['user_id']]);

    $pdo->prepare("UPDATE password_resets SET used = 1 WHERE id = ?")
        ->execute([$reset['id']]);

    $success = "Votre mot de passe a été réinitialisé avec succès.";
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8">
  <title>Réinitialiser le mot de passe | Gestion des Stages</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body class="auth-page">
  <div class="box">
    <div class="logo">
      <img src="<?= BASE_URL ?>/assets/img/logo.jpeg" alt="Logo">
    </div>

    <h3 class="text-center">Nouveau mot de passe</h3>

    <?php if ($err): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
          <?= htmlspecialchars($success) ?>
          <div class="text-center mt-2">
            <a href="<?= BASE_URL ?>/includes/login.php">Se connecter</a>
          </div>
        </div>
    <?php elseif ($tokenValide): ?>

    <form method="post" action="<?= BASE_URL ?>/admin/reset_password.php" autocomplete="off">
        <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">

        <div class="mb-3">
            <label class="form-label">Nouveau mot de passe</label>
            <input type="password" name="password" class="form-control" placeholder="Au moins 6 caractères" required autofocus>
        </div>

        <div class="mb-3">
            <label class="form-label">Confirmer le mot de passe</label>
            <input type="password" name="password_confirm" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-action w-100">Réinitialiser</button>
    </form>

    <?php else: ?>
        <div class="text-center">
            <a href="<?= BASE_URL ?>/admin/forgot_password.php">Demander un nouveau lien</a>
        </div>
    <?php endif; ?>
  </div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>