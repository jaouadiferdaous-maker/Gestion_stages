<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE id = ?");
$stmt->execute([$id]);
$encadrant = $stmt->fetch();

if (!$encadrant) {
    header('Location: ' . ADMIN_URL . '/encadrants.php');
    exit;
}

$message = "";
$identifiants = null;

if (!array_key_exists('user_id', $encadrant)) {
    $message = "<div class='alert alert-danger'>La colonne <code>user_id</code> n'existe pas encore dans la table <code>encadrants</code>. Exécutez d'abord la migration Phase 1 (ALTER TABLE encadrants ADD COLUMN user_id...).</div>";
}

$aDejaUnCompte = array_key_exists('user_id', $encadrant) && !empty($encadrant['user_id']);

// ----- Création d'un tout premier compte -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? 'creer') === 'creer'
    && array_key_exists('user_id', $encadrant) && !$aDejaUnCompte) {

    $base = strtolower(preg_replace('/[^a-z0-9]/i', '', $encadrant['nom'])) . '.' .
            strtolower(preg_replace('/[^a-z0-9]/i', '', $encadrant['prenom']));
    $username = $base;
    $n = 1;
    while (true) {
        $check = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $check->execute([$username]);
        if ($check->rowCount() === 0) break;
        $username = $base . $n;
        $n++;
    }

    $motDePasse = substr(bin2hex(random_bytes(4)), 0, 8);
    $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, 'encadrant')");
        $stmt->execute([$username, $hash]);
        $userId = (int)$pdo->lastInsertId();

        $pdo->prepare("UPDATE encadrants SET user_id = ? WHERE id = ?")->execute([$userId, $id]);
        $pdo->commit();

        $identifiants = ['username' => $username, 'password' => $motDePasse];
        $aDejaUnCompte = true;
        $encadrant['user_id'] = $userId;
    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = "<div class='alert alert-danger'>Erreur : " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}

// ----- Réinitialisation du mot de passe d'un compte existant -----
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'reinitialiser' && $aDejaUnCompte) {

    $stmtU = $pdo->prepare("SELECT username FROM users WHERE id = ?");
    $stmtU->execute([$encadrant['user_id']]);
    $username = $stmtU->fetchColumn();

    $motDePasse = substr(bin2hex(random_bytes(4)), 0, 8);
    $hash = password_hash($motDePasse, PASSWORD_DEFAULT);

    $pdo->prepare("UPDATE users SET password_hash = ?, must_change_password = 1 WHERE id = ?")
        ->execute([$hash, $encadrant['user_id']]);

    $identifiants = ['username' => $username, 'password' => $motDePasse];
}
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Créer un compte encadrant</title>
</head>
<body>
<div class="box box-narrow">
    <h2>Compte de connexion — <?= htmlspecialchars($encadrant['nom'].' '.$encadrant['prenom']) ?></h2>

    <?= $message ?>

    <?php if ($identifiants): ?>
        <div class="alert alert-success">
            <strong>Identifiants générés !</strong><br>
            Nom d'utilisateur : <code><?= htmlspecialchars($identifiants['username']) ?></code><br>
            Mot de passe temporaire : <code><?= htmlspecialchars($identifiants['password']) ?></code><br>
            <small>Transmettez ces identifiants à l'encadrant — ce mot de passe ne sera plus jamais affiché.</small>
        </div>
    <?php elseif (!$aDejaUnCompte && array_key_exists('user_id', $encadrant)): ?>
        <form method="POST">
<?= csrf_field() ?>
            <input type="hidden" name="action" value="creer">
            <p>Aucun compte n'existe encore pour cet encadrant.</p>
            <button type="submit" class="btn btn-primary">Générer un compte de connexion</button>
        </form>
    <?php elseif ($aDejaUnCompte): ?>
        <div class="alert alert-info">Cet encadrant possède déjà un compte.</div>
        <form method="POST" onsubmit="return confirm('Générer un nouveau mot de passe pour cet encadrant ?');">
<?= csrf_field() ?>
            <input type="hidden" name="action" value="reinitialiser">
            <button type="submit" class="btn btn-warning">Réinitialiser le mot de passe</button>
        </form>
    <?php endif; ?>

    <a href="<?= ADMIN_URL ?>/encadrants.php" class="btn btn-secondary mt-3">Retour à la liste</a>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>