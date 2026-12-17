<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']); // adapte les rôles autorisés si besoin
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$userId = (int)$_SESSION['user_id'];

$err = "";
$success = "";

// Récupérer les infos actuelles
$stmt = $pdo->prepare("SELECT id, username, email FROM users WHERE id = ? LIMIT 1");
$stmt->execute([$userId]);
$currentUser = $stmt->fetch();

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $action = $_POST['action'] ?? '';

  // --- Mise à jour du profil (nom d'utilisateur / e-mail) ---
  if ($action === 'update_profile') {
    $newUsername = trim($_POST['username'] ?? '');
    $newEmail    = trim($_POST['email'] ?? '');

    if ($newUsername === '' || $newEmail === '') {
      $err = "Veuillez remplir tous les champs.";
    } elseif (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
      $err = "Adresse e-mail invalide.";
    } else {
      $check = $pdo->prepare("SELECT id FROM users WHERE (username = ? OR email = ?) AND id != ? LIMIT 1");
      $check->execute([$newUsername, $newEmail, $userId]);

      if ($check->fetch()) {
        $err = "Ce nom d'utilisateur ou cet e-mail est déjà utilisé par un autre compte.";
      } else {
        $upd = $pdo->prepare("UPDATE users SET username = ?, email = ? WHERE id = ?");
        $upd->execute([$newUsername, $newEmail, $userId]);

        $_SESSION['username'] = $newUsername;
        $currentUser['username'] = $newUsername;
        $currentUser['email'] = $newEmail;

        $success = "Profil mis à jour avec succès.";
      }
    }
  }

  // --- Changement de mot de passe ---
  if ($action === 'update_password') {
    $currentPassword = (string)($_POST['current_password'] ?? '');
    $newPassword     = (string)($_POST['new_password'] ?? '');
    $newPasswordConf = (string)($_POST['new_password_confirm'] ?? '');

    $stmt = $pdo->prepare("SELECT password_hash FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $row = $stmt->fetch();

    if (!$row || !password_verify($currentPassword, $row['password_hash'])) {
      $err = "Mot de passe actuel incorrect.";
    } elseif (strlen($newPassword) < 6) {
      $err = "Le nouveau mot de passe doit contenir au moins 6 caractères.";
    } elseif ($newPassword !== $newPasswordConf) {
      $err = "Les mots de passe ne correspondent pas.";
    } else {
      $hash = password_hash($newPassword, PASSWORD_DEFAULT);
      $pdo->prepare("UPDATE users SET password_hash = ? WHERE id = ?")->execute([$hash, $userId]);
      $success = "Mot de passe modifié avec succès.";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Gestion des Stages — Paramètres</title>
</head>
<body>

  <?php $navActiveAdmin='parametres'; require __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <div class="main-wrapper">

    <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

    <main class="main-content">
      <div class="welcome">
        <h2>Paramètres</h2>
        <p>Gérez les informations de votre compte</p>
      </div>

      <?php if ($err): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
      <?php endif; ?>
      <?php if ($success): ?>
        <div class="alert alert-success"><?= htmlspecialchars($success) ?></div>
      <?php endif; ?>

      <div class="param-tabs"><a href="#profil">Informations du profil</a><a href="#mot-de-passe">Changer le mot de passe</a></div>
      <div class="panel" id="profil">
        <h3>Informations du profil</h3>
        <form method="post" action="<?= ADMIN_URL ?>/parametres.php">
<?= csrf_field() ?>
          <input type="hidden" name="action" value="update_profile">

          <div class="form-group">
            <label>Nom d'utilisateur</label>
            <input type="text" name="username" value="<?= htmlspecialchars($currentUser['username'] ?? '') ?>" required>
          </div>

          <div class="form-group">
            <label>Adresse e-mail</label>
            <input type="email" name="email" value="<?= htmlspecialchars($currentUser['email'] ?? '') ?>" required>
          </div>

          <button type="submit" class="btn-save">Enregistrer</button>
        </form>
      </div>

      <div class="panel" id="mot-de-passe">
        <h3>Changer le mot de passe</h3>
        <form method="post" action="<?= ADMIN_URL ?>/parametres.php">
<?= csrf_field() ?>
          <input type="hidden" name="action" value="update_password">

          <div class="form-group">
            <label>Mot de passe actuel</label>
            <input type="password" name="current_password" required>
          </div>

          <div class="form-group">
            <label>Nouveau mot de passe</label>
            <input type="password" name="new_password" placeholder="Au moins 6 caractères" required>
          </div>

          <div class="form-group">
            <label>Confirmer le nouveau mot de passe</label>
            <input type="password" name="new_password_confirm" required>
          </div>

          <button type="submit" class="btn-save">Modifier le mot de passe</button>
        </form>
      </div>

    </main>
  </div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>