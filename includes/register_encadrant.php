<?php
/**
 * register_encadrant.php — inscription publique d'un encadrant.
 * L'encadrant crée lui-même son compte (plus besoin de l'admin) :
 * compte users (rôle encadrant) + fiche encadrants, en transaction.
 * L'admin/RH peut toujours créer et gérer les comptes depuis l'espace admin.
 */
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/connexion.php";

$err = "";
$success = "";
$old = ['nom' => '', 'prenom' => '', 'cin' => '', 'email' => '', 'telephone' => '', 'division' => '', 'username' => ''];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nom          = trim($_POST["nom"] ?? "");
    $prenom       = trim($_POST["prenom"] ?? "");
    $cin          = trim($_POST["cin"] ?? "");
    $email        = trim($_POST["email"] ?? "");
    $telephone    = trim($_POST["telephone"] ?? "");
    $division     = trim($_POST["division"] ?? "");
    $username     = trim($_POST["username"] ?? "");
    $password     = $_POST["password"] ?? "";
    $passwordConf = $_POST["password_confirm"] ?? "";
    $old = compact('nom', 'prenom', 'cin', 'email', 'telephone', 'division', 'username');

    if ($nom === "" || $prenom === "" || $email === "" || $username === "" || $password === "" || $passwordConf === "") {
        $err = "Veuillez remplir tous les champs obligatoires.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $err = "Adresse e-mail invalide.";
    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {
        $err = "Le nom d'utilisateur doit contenir 3 à 50 caractères (lettres, chiffres, point, tiret).";
    } elseif (strlen($password) < 6) {
        $err = "Le mot de passe doit contenir au moins 6 caractères.";
    } elseif ($password !== $passwordConf) {
        $err = "Les mots de passe ne correspondent pas.";
    } else {
        try {
            $pdo->beginTransaction();

            // Doublons compte (username / email)
            $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ? OR email = ? LIMIT 1");
            $stmt->execute([$username, $email]);
            if ($stmt->fetch(PDO::FETCH_ASSOC)) {
                $pdo->rollBack();
                $err = "Ce nom d'utilisateur ou cet e-mail est déjà utilisé.";
            } else {
                // Doublons fiche encadrant (CIN / email), si renseignés
                $stmt = $pdo->prepare("SELECT id, user_id FROM encadrants WHERE email = ? OR (? <> '' AND cin = ?) LIMIT 1");
                $stmt->execute([$email, $cin, $cin]);
                $ficheExistante = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($ficheExistante && !empty($ficheExistante['user_id'])) {
                    $pdo->rollBack();
                    $err = "Un compte encadrant existe déjà pour cet e-mail ou ce CIN. Connectez-vous ou utilisez « Mot de passe oublié ».";
                } else {
                    $hash = password_hash($password, PASSWORD_DEFAULT);

                    $stmt = $pdo->prepare("
                        INSERT INTO users (username, email, password_hash, role, statut, must_change_password)
                        VALUES (?, ?, ?, 'encadrant', 'actif', 0)
                    ");
                    $stmt->execute([$username, $email, $hash]);
                    $userId = (int)$pdo->lastInsertId();

                    if ($ficheExistante) {
                        // Fiche déjà créée par le RH sans compte : on la rattache.
                        $pdo->prepare("
                            UPDATE encadrants
                            SET user_id = ?, nom = ?, prenom = ?,
                                cin = COALESCE(NULLIF(?, ''), cin),
                                telephone = COALESCE(NULLIF(?, ''), telephone),
                                division = COALESCE(NULLIF(?, ''), division),
                                archived = 0
                            WHERE id = ?
                        ")->execute([$userId, $nom, $prenom, $cin, $telephone, $division, $ficheExistante['id']]);
                    } else {
                        $pdo->prepare("
                            INSERT INTO encadrants (nom, prenom, cin, email, telephone, division, user_id)
                            VALUES (?, ?, ?, ?, ?, ?, ?)
                        ")->execute([
                            $nom, $prenom, $cin !== '' ? $cin : null, $email,
                            $telephone !== '' ? $telephone : null,
                            $division !== '' ? $division : null, $userId
                        ]);
                    }

                    $pdo->commit();

                    // Connexion immédiate
                    session_regenerate_id(true);
                    $_SESSION["user_id"]  = $userId;
                    $_SESSION["username"] = $username;
                    $_SESSION["role"]     = "encadrant";
                    header("Location: " . ENCADRANT_URL . "/dashboard_encadrant.php");
                    exit;
                }
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $err = "Erreur lors de la création du compte. Réessayez.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Créer un compte encadrant | Gestion des Stages</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>
<a class="auth-back" href="<?= BASE_URL ?>/"><span class="auth-back-arrow">&larr;</span> Retour à l'accueil</a>
<div class="auth-wrap">
    <div class="auth-card" style="max-width:680px;">
        <div class="text-center mb-3">
            <span class="logo-badge auth-icon d-inline-flex align-items-center justify-content-center">
                <i class="fa-solid fa-user-tie"></i>
            </span>
            <h2 class="mt-3">Créer un compte encadrant</h2>
            <p class="text-muted mb-0">Inscrivez-vous vous-même, puis connectez-vous à votre espace encadrant.</p>
        </div>

        <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
        <?php if ($success): ?><div class="alert alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>

        <form method="POST" novalidate>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nom *</label>
                    <input type="text" name="nom" class="form-control" required value="<?= htmlspecialchars($old['nom']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Prénom *</label>
                    <input type="text" name="prenom" class="form-control" required value="<?= htmlspecialchars($old['prenom']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">E-mail *</label>
                    <input type="email" name="email" class="form-control" required value="<?= htmlspecialchars($old['email']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Téléphone</label>
                    <input type="tel" name="telephone" class="form-control" value="<?= htmlspecialchars($old['telephone']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">CIN</label>
                    <input type="text" name="cin" class="form-control" value="<?= htmlspecialchars($old['cin']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Division / Service</label>
                    <input type="text" name="division" class="form-control" placeholder="Ex : Direction technique" value="<?= htmlspecialchars($old['division']) ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Nom d'utilisateur *</label>
                    <input type="text" name="username" class="form-control" required autocomplete="username" value="<?= htmlspecialchars($old['username']) ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Mot de passe *</label>
                    <input type="password" name="password" class="form-control" required autocomplete="new-password">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Confirmer *</label>
                    <input type="password" name="password_confirm" class="form-control" required autocomplete="new-password">
                </div>
            </div>
            <button type="submit" class="btn btn-primary w-100 mt-4 py-2">
                <i class="fa-solid fa-user-plus me-1"></i> Créer mon compte encadrant
            </button>
        </form>

        <p class="text-center text-muted mt-4 mb-0">
            Déjà un compte ?
            <a href="<?= BASE_URL ?>/includes/login.php">Se connecter</a>
            · Vous êtes stagiaire ?
            <a href="<?= BASE_URL ?>/includes/register.php">Créer un compte stagiaire</a>
        </p>
    </div>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
