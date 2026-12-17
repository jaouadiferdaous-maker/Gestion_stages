<?php

require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/connexion.php";

/*
|--------------------------------------------------------------------------
| URL selon le rôle
|--------------------------------------------------------------------------
*/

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


/*
|--------------------------------------------------------------------------
| Initialisation
|--------------------------------------------------------------------------
*/

$err = isset($_GET['session_expiree']) ? "Votre session a expiré (compte introuvable, base de données recréée ?). Veuillez vous reconnecter, ou créer un nouveau compte." : "";


/*
|--------------------------------------------------------------------------
| Connexion
|--------------------------------------------------------------------------
*/

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $username = trim($_POST["username"] ?? "");
    $password = (string)($_POST["password"] ?? "");


    // Vérification des champs
    if ($username === "" || $password === "") {

        $err = "Veuillez remplir tous les champs.";

    } else {

        try {

            /*
            |--------------------------------------------------------------------------
            | Chercher l'utilisateur
            |--------------------------------------------------------------------------
            */

            $stmt = $pdo->prepare("
                SELECT id, username, email, password_hash, role, statut, must_change_password
                FROM users
                WHERE username = ?
                LIMIT 1
            ");
            $stmt->execute([$username]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);


            /*
            |--------------------------------------------------------------------------
            | Vérifier utilisateur + mot de passe
            |--------------------------------------------------------------------------
            */

            if (
                !$user ||
                !password_verify(
                    $password,
                    $user["password_hash"]
                )
            ) {

                $err = "Nom d'utilisateur ou mot de passe incorrect.";

            } elseif ($user["statut"] !== "actif") {

                $err = "Votre compte est actuellement désactivé.";

            } else {

                /*
                |--------------------------------------------------------------------------
                | Nouvelle session
                |--------------------------------------------------------------------------
                */

                session_regenerate_id(true);


                $_SESSION["user_id"] =
                    (int)$user["id"];

                $_SESSION["username"] =
                    $user["username"];

                $_SESSION["role"] =
                    $user["role"];


                /*
                |--------------------------------------------------------------------------
                | Dernière connexion
                |--------------------------------------------------------------------------
                */

                $upd = $pdo->prepare("
                    UPDATE users
                    SET last_login = NOW()
                    WHERE id = ?
                ");

                $upd->execute([
                    $user["id"]
                ]);


                /*
                |--------------------------------------------------------------------------
                | Mot de passe à changer
                |--------------------------------------------------------------------------
                */

                if ((int)$user["must_change_password"] === 1) {

                    header(
                        "Location: " .
                        BASE_URL .
                        "/includes/change_password.php"
                    );

                    exit;
                }


                /*
                |--------------------------------------------------------------------------
                | Redirection selon rôle
                |--------------------------------------------------------------------------
                */

                header(
                    "Location: " .
                    urlPourRole($user["role"])
                );

                exit;
            }

        } catch (PDOException $e) {

            $err =
                "Erreur de connexion à la base de données.";
        }
    }
}

?>

<!DOCTYPE html>

<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Connexion | Gestion des Stages</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>
<a class="auth-back" href="<?= BASE_URL ?>/"><span class="auth-back-arrow">&larr;</span> Retour à l'accueil</a>
<div class="auth-wrap">
    <div class="auth-card" style="max-width:430px;">
        <div class="text-center mb-3">
            <img src="<?= BASE_URL ?>/assets/img/logo.jpeg" alt="Logo" class="auth-logo">
            <h2 class="mt-3">Gestion des Stages</h2>
            <p class="text-muted mb-0">Connectez-vous à votre espace</p>
        </div>
        <?php if ($err): ?><div class="alert alert-danger"><?= htmlspecialchars($err) ?></div><?php endif; ?>
        <form method="POST" action="<?= BASE_URL ?>/includes/login.php" autocomplete="off">
            <div class="mb-3">
                <label class="form-label">Nom d'utilisateur</label>
                <input type="text" name="username" class="form-control py-2" placeholder="Entrer votre nom d'utilisateur"
                       value="<?= htmlspecialchars($_POST["username"] ?? "") ?>" required autofocus>
            </div>
            <div class="mb-3">
                <label class="form-label">Mot de passe</label>
                <input type="password" name="password" class="form-control py-2" placeholder="********" required>
            </div>
            <button type="submit" class="btn btn-primary w-100 py-2">
                <i class="fa-solid fa-right-to-bracket me-1"></i> Se connecter
            </button>
            <div class="text-center mt-3">
                <a href="<?= BASE_URL ?>/admin/forgot_password.php">Mot de passe oublié ?</a>
            </div>
        </form>
        <hr class="my-4">
        <p class="text-center text-muted mb-0">Vous n'avez pas de compte ? Créez le vôtre :</p>
        <div class="auth-choice">
            <a href="<?= BASE_URL ?>/includes/register.php"><i class="fa-solid fa-user-graduate"></i>Je suis stagiaire</a>
            <a href="<?= BASE_URL ?>/includes/register_encadrant.php"><i class="fa-solid fa-user-tie"></i>Je suis encadrant</a>
        </div>
    </div>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
