<?php
// Gestion des comptes : création d'un compte administrateur ou RH.
// Réservé aux administrateurs connectés (lien « Gestion comptes » du menu).
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin']);

if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_POST['csrf']) || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {
        $message = "<div class='alert alert-danger'>Session expirée, veuillez réessayer.</div>";
    } else {
        $username = trim($_POST['username'] ?? '');
        $email    = trim($_POST['email'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $role     = $_POST['role'] ?? 'admin';

        if ($username === '' || strlen($password) < 8) {
            $message = "<div class='alert alert-danger'>Nom d'utilisateur requis et mot de passe d'au moins 8 caractères.</div>";
        } elseif (!in_array($role, ['admin', 'rh'], true)) {
            $message = "<div class='alert alert-danger'>Rôle invalide.</div>";
        } elseif ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $message = "<div class='alert alert-danger'>Adresse e-mail invalide.</div>";
        } else {
            $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
            $check->execute([$username]);
            if ($check->rowCount() > 0) {
                $message = "<div class='alert alert-danger'>Ce nom d'utilisateur existe déjà.</div>";
            } else {
                $hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare(
                    "INSERT INTO users (username, email, password_hash, role, statut, must_change_password)
                     VALUES (?, ?, ?, ?, 'actif', 1)"
                );
                $stmt->execute([$username, $email !== '' ? $email : null, $hash, $role]);
                $message = "<div class='alert alert-success'>Compte « " . htmlspecialchars($username)
                         . " » (" . htmlspecialchars($role) . ") créé. "
                         . "Le mot de passe devra être changé à la première connexion.</div>";
            }
        }
    }
}

$comptes = $pdo->query(
    "SELECT username, email, role, statut, created_at FROM users
     WHERE role IN ('admin', 'rh') ORDER BY created_at"
)->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Gestion des comptes — Gestion des Stages</title>
</head>
<body>
<div class="box box-narrow">
  <h4 class="mb-3">Gestion des comptes administrateurs</h4>
  <?= $message ?>

  <form method="post" class="mb-4">
    <input type="hidden" name="csrf" value="<?= htmlspecialchars($_SESSION['csrf']) ?>">
    <div class="mb-3">
      <label class="form-label">Nom d'utilisateur</label>
      <input type="text" name="username" class="form-control" required>
    </div>
    <div class="mb-3">
      <label class="form-label">E-mail (optionnel)</label>
      <input type="email" name="email" class="form-control">
    </div>
    <div class="mb-3">
      <label class="form-label">Mot de passe provisoire (8 caractères minimum)</label>
      <input type="password" name="password" class="form-control" required minlength="8">
    </div>
    <div class="mb-3">
      <label class="form-label">Rôle</label>
      <select name="role" class="form-select">
        <option value="admin">Administrateur</option>
        <option value="rh">RH</option>
      </select>
    </div>
    <button type="submit" class="btn btn-primary">Créer le compte</button>
    <a href="<?= ADMIN_URL ?>/accueil.php" class="btn btn-secondary">Retour</a>
  </form>

  <h5>Comptes existants</h5>
  <table class="table table-hover align-middle">
    <thead><tr><th>Utilisateur</th><th>E-mail</th><th>Rôle</th><th>Statut</th><th>Créé le</th></tr></thead>
    <tbody>
    <?php foreach ($comptes as $c): ?>
      <tr>
        <td><?= htmlspecialchars($c['username']) ?></td>
        <td><?= htmlspecialchars($c['email'] ?? '—') ?></td>
        <td><?= htmlspecialchars($c['role']) ?></td>
        <td><?= htmlspecialchars($c['statut']) ?></td>
        <td><?= htmlspecialchars($c['created_at']) ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
