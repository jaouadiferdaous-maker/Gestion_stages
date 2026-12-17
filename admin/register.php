<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/connexion.php";

if (isset($_SESSION["user_id"])) {
  header("Location: " . BASE_URL . "/includes/login.php");
  exit;
}

$err = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username     = trim($_POST["username"] ?? "");
  $email        = trim($_POST["email"] ?? "");
  $password     = (string)($_POST["password"] ?? "");
  $passwordConf = (string)($_POST["password_confirm"] ?? "");
  // Par sécurité, l'inscription publique ne permet de créer que des comptes "stagiaire".
  // Les comptes admin/rh/encadrant doivent être créés depuis l'espace admin.
  $role = 'stagiaire';

  if ($username === "" || $email === "" || $password === "" || $passwordConf === "") {
    $err = "Veuillez remplir tous les champs.";
  } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $err = "Adresse e-mail invalide.";
  } elseif (strlen($password) < 6) {
    $err = "Le mot de passe doit contenir au moins 6 caractères.";
  } elseif ($password !== $passwordConf) {
    $err = "Les mots de passe ne correspondent pas.";
  } else {
    // Vérifier que le nom d'utilisateur / email n'existe pas déjà
    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
    $stmt->execute([$username, $email]);

    if ($stmt->fetch()) {
      $err = "Ce nom d'utilisateur ou cet e-mail est déjà utilisé.";
    } else {
      $hash = password_hash($password, PASSWORD_DEFAULT);

      $stmt = $pdo->prepare("INSERT INTO users (username, email, password_hash, role, created_at) VALUES (?, ?, ?, ?, NOW())");
      $stmt->execute([$username, $email, $hash, $role]);

      $success = "Compte créé avec succès. Vous pouvez maintenant vous connecter.";
    }
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8">
  <title>Créer un compte | Gestion des Stages</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body class="auth-page">
  <div class="register-box">
    <div class="logo">
      <img src="<?= BASE_URL ?>/assets/img/logo.jpeg" alt="Logo">
    </div>

    <h3 class="text-center mb-4">Créer un compte</h3>

    <?php if ($err): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <?php if ($success): ?>
        <div class="alert alert-success">
          <?= htmlspecialchars($success) ?>
          <a href="<?= BASE_URL ?>/includes/login.php">Se connecter</a>
        </div>
    <?php else: ?>

    <form method="post" action="<?= BASE_URL ?>/includes/register.php" autocomplete="off">

        <div class="mb-3">
            <label class="form-label">Nom d'utilisateur</label>
            <input type="text" name="username" class="form-control"
                   value="<?= htmlspecialchars($_POST['username'] ?? '') ?>" required autofocus>
        </div>

        <div class="mb-3">
            <label class="form-label">Adresse e-mail</label>
            <input type="email" name="email" class="form-control"
                   value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Mot de passe</label>
            <input type="password" name="password" class="form-control" placeholder="Au moins 6 caractères" required>
        </div>

        <div class="mb-3">
            <label class="form-label">Confirmer le mot de passe</label>
            <input type="password" name="password_confirm" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-register w-100">Créer mon compte</button>

        <div class="text-center mt-3">
            Vous avez déjà un compte ?
            <a href="<?= BASE_URL ?>/includes/login.php">Se connecter</a>
        </div>

    </form>
    <?php endif; ?>
  </div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>