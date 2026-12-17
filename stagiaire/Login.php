<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/connexion.php";

/**
 * Retourne l'URL du dashboard correspondant au rôle de l'utilisateur.
 * Ajoute d'autres rôles ici si besoin (rh, encadrant, ...).
 */
function urlPourRole(string $role): string
{
  switch ($role) {
    case 'stagiaire':
      return STAGIAIRE_URL . '/dashboard_stagiaire.php';
    case 'encadrant':
      // Si tu as un espace dédié pour les encadrants, définis ENCADRANT_URL
      // dans config.php. Sinon on retombe sur l'espace admin.
      return defined('ENCADRANT_URL') ? ENCADRANT_URL . '/dashboard_encadrant.php' : ADMIN_URL . '/accueil.php';
    case 'admin':
    case 'rh':
    default:
      return ADMIN_URL . '/accueil.php';
  }
}

// Redirection si déjà connecté
if (isset($_SESSION["user_id"])) {
  $role = $_SESSION['role'] ?? '';
  header("Location: " . urlPourRole($role));
  exit;
}

$err = "";
if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $username = trim($_POST["username"] ?? "");
  $password = (string)($_POST["password"] ?? "");

  if ($username === "" || $password === "") {
    $err = "Veuillez remplir tous les champs.";
  } else {
    $stmt = $pdo->prepare("SELECT id, username, password_hash, role, statut, must_change_password FROM users WHERE username = ? LIMIT 1");
    $stmt->execute([$username]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user["password_hash"])) {
      $err = "Nom d'utilisateur ou mot de passe incorrect.";
    } elseif (($user["statut"] ?? "actif") !== "actif") {
      $err = "Votre compte est actuellement désactivé.";
    } else {
      // Le rôle est maintenant déterminé automatiquement à partir de la base,
      // l'utilisateur n'a plus besoin de le choisir.
      session_regenerate_id(true);
      $_SESSION["user_id"]  = (int)$user["id"];
      $_SESSION["username"] = $user["username"];
      $_SESSION["role"]     = $user["role"]; // 'admin', 'rh', 'stagiaire' ou 'encadrant'

      $upd = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
      $upd->execute([$user["id"]]);

      if (!empty($user["must_change_password"])) {
        header("Location: " . BASE_URL . "/includes/change_password.php");
      } else {
        header("Location: " . urlPourRole($user["role"]));
      }
      exit;
    }
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <meta charset="UTF-8">
  <title>Connexion | Gestion des Stages</title>
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body class="auth-page">
  <div class="login-box">
    <div class="logo">
      <img src="<?= BASE_URL ?>/assets/img/logo.jpeg" alt="Logo">
    </div>

    <h3 class="text-center mb-4">Connexion</h3>

    <?php if ($err): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($err) ?>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= BASE_URL ?>/includes/login.php" autocomplete="off">

        <input type="text" name="fake_user" style="display:none">
        <input type="password" name="fake_pass" style="display:none">

        <div class="mb-3">
            <label class="form-label">Nom d'utilisateur</label>
            <input
                type="text"
                name="username"
                class="form-control"
                placeholder="Entrer votre nom d'utilisateur"
                value="<?= htmlspecialchars($_POST['username'] ?? '') ?>"
                required
                autofocus
            >
        </div>

        <div class="mb-3">
            <label class="form-label">Mot de passe</label>
            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="********"
                required
            >
        </div>

        <button type="submit" class="btn btn-login w-100">
            Se connecter
        </button>

        <div class="text-center mt-3">
            <a href="<?= BASE_URL ?>/includes/forgot_password.php">
                Mot de passe oublié ?
            </a>
        </div>

        <div class="text-center mt-2">
            Vous n'avez pas de compte ?
            <a href="<?= BASE_URL ?>/includes/register.php">
                Créer un compte
            </a>
        </div>

    </form>
  </div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>