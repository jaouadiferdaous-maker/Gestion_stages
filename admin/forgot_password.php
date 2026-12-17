<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/connexion.php";

$err = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $identifiant = trim($_POST["identifiant"] ?? "");

    if ($identifiant === "") {

        $err = "Veuillez saisir votre nom d'utilisateur ou votre e-mail.";

    } else {

        $stmt = $pdo->prepare("
            SELECT id, username, email
            FROM users
            WHERE username = ? OR email = ?
            LIMIT 1
        ");

        $stmt->execute([$identifiant, $identifiant]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        /*
         * Message générique pour éviter de révéler
         * si un compte existe ou non.
         */
        $success = "Si ce compte existe, un lien de réinitialisation sera envoyé à votre adresse e-mail.";

        if ($user && !empty($user["email"])) {

            // Supprimer les anciens tokens de cet utilisateur
            $delete = $pdo->prepare("
                DELETE FROM password_resets
                WHERE user_id = ?
            ");
            $delete->execute([$user["id"]]);

            // Générer un token sécurisé
            $token = bin2hex(random_bytes(32));

            // Token valable pendant 1 heure
            $expires = date("Y-m-d H:i:s", time() + 3600);

            // Enregistrer le token
            $insert = $pdo->prepare("
                INSERT INTO password_resets
                (user_id, token, expires_at)
                VALUES (?, ?, ?)
            ");

            $insert->execute([
                $user["id"],
                $token,
                $expires
            ]);

            // Lien de réinitialisation
            $resetLink =
                BASE_URL .
                "/admin/reset_password.php?token=" .
                urlencode($token);

            /*
             * TEMPORAIRE POUR TEST LOCAL
             *
             * Sur localhost, mail() ne fonctionne généralement pas
             * sans configuration SMTP.
             *
             * On affiche donc le lien pour vérifier que
             * la génération du token fonctionne.
             */
            // Le lien n'est affiché qu'en développement explicite
            // (APP_ENV=development) : sinon n'importe qui connaissant
            // un identifiant pourrait prendre le compte. En production,
            // envoyer $resetLink par e-mail (SMTP/PHPMailer).
            if (getenv('APP_ENV') === 'development') {
                $success .= "<br><br>";
                $success .= "<strong>Lien de test (dev) :</strong><br>";
                $success .= '<a href="' .
                    htmlspecialchars($resetLink) .
                    '">' .
                    htmlspecialchars($resetLink) .
                    '</a>';
            } else {
                @mail($user["email"], "Réinitialisation de votre mot de passe",
                    "Cliquez sur ce lien (valable 1 heure) : " . $resetLink);
            }

            /*
             * Quand SMTP sera configuré,
             * on remplacera cette partie par PHPMailer.
             */
        }
    }
}
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">

    <meta charset="UTF-8">

    <title>
        Mot de passe oublié | Gestion des Stages
    </title>

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >



</head>

<body class="auth-page">

<div class="box">

    <div class="logo">

        <img
            src="<?= BASE_URL ?>/assets/img/logo.jpeg"
            alt="Logo"
        >

    </div>

    <h3>
        Mot de passe oublié
    </h3>

    <p class="desc">

        Saisissez votre nom d'utilisateur ou votre e-mail.
        Un lien de réinitialisation sera généré.

    </p>

    <?php if ($err): ?>

        <div class="alert alert-danger">

            <?= htmlspecialchars($err) ?>

        </div>

    <?php endif; ?>


    <?php if ($success): ?>

        <div class="alert alert-success">

            <?= $success ?>

        </div>

    <?php endif; ?>


    <form
        method="POST"
        action="<?= BASE_URL ?>/admin/forgot_password.php"
        autocomplete="off"
    >

        <div class="mb-3">

            <label class="form-label">

                Nom d'utilisateur ou e-mail

            </label>

            <input
                type="text"
                name="identifiant"
                class="form-control"
                placeholder="Exemple : benali.amine ou nom@exemple.com"
                required
                autofocus
            >

        </div>


        <button
            type="submit"
            class="btn btn-action"
        >

            Envoyer le lien

        </button>


        <div class="text-center mt-3">

            <a
                href="<?= BASE_URL ?>/includes/login.php"
            >

                Retour à la connexion

            </a>

        </div>

    </form>

</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>

</html>
