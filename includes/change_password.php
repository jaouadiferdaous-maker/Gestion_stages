<?php

require_once __DIR__ . "/config.php";
require_once __DIR__ . "/connexion.php";
require_once __DIR__ . "/auth.php"; // session requise + csrf_check()/csrf_field()

// Cette page suppose une session déjà ouverte (redirection depuis login.php
// quand users.must_change_password = 1). Pas de session -> retour au login.
if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/includes/login.php");
    exit;
}

function urlPourRole(string $role): string
{
    switch ($role) {
        case 'stagiaire':
            return STAGIAIRE_URL . '/dashboard_stagiaire.php';
        case 'encadrant':
            return defined('ENCADRANT_URL')
                ? ENCADRANT_URL . '/dashboard_encadrant.php'
                : ADMIN_URL . '/accueil.php';
        case 'admin':
        case 'rh':
        default:
            return ADMIN_URL . '/accueil.php';
    }
}

$err = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    csrf_check();

    $password     = (string)($_POST["password"] ?? "");
    $passwordConf = (string)($_POST["password_confirm"] ?? "");

    if (strlen($password) < 6) {
        $err = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif ($password !== $passwordConf) {
        $err = "Les mots de passe ne correspondent pas.";
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        $stmt = $pdo->prepare("
            UPDATE users
            SET password_hash = ?, must_change_password = 0
            WHERE id = ?
        ");
        $stmt->execute([$hash, $_SESSION['user_id']]);

        header("Location: " . urlPourRole($_SESSION['role'] ?? ''));
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
    <meta charset="UTF-8">
    <title>Changer le mot de passe | Gestion des Stages</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>
<body class="auth-page">
<div class="box">
    <div class="logo">
        <img src="<?= BASE_URL ?>/assets/img/logo.jpeg" alt="Logo">
    </div>

    <h3>Changer le mot de passe</h3>
    <p class="desc">Pour des raisons de sécurité, vous devez définir un nouveau mot de passe avant de continuer.</p>

    <?php if ($err): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/includes/change_password.php" autocomplete="off">
        <?= csrf_field() ?>
        <div class="mb-3">
            <label class="form-label">Nouveau mot de passe</label>
            <input type="password" name="password" class="form-control" placeholder="Au moins 6 caractères" required autofocus>
        </div>

        <div class="mb-3">
            <label class="form-label">Confirmer le mot de passe</label>
            <input type="password" name="password_confirm" class="form-control" required>
        </div>

        <button type="submit" class="btn btn-action">Valider</button>
    </form>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
