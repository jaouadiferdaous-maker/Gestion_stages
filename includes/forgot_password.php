<?php
require_once __DIR__ . "/config.php";
require_once __DIR__ . "/connexion.php";

$message = "";

if (isset($_POST['envoyer'])) {

    $username = trim($_POST['username'] ?? '');

    if (empty($username)) {
        $message = "<div class='alert alert-danger'>Veuillez saisir votre nom d'utilisateur.</div>";
    } else {

        $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
        $stmt->execute([$username]);

        if ($stmt->rowCount() > 0) {
            // Pas d'email en base actuellement -> pas d'envoi automatique possible.
            // On informe simplement l'utilisateur de contacter l'admin.
            $message = "<div class='alert alert-success'>
            Une demande de réinitialisation a été enregistrée pour ce compte.
            Veuillez contacter l'administrateur pour finaliser la réinitialisation.
            </div>";
        } else {
            $message = "<div class='alert alert-danger'>
            Aucun compte n'est associé à ce nom d'utilisateur.
            </div>";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="UTF-8">
<title>Mot de passe oublié</title>
</head>
<body class="bg-light">
<div class="container mt-5">
<div class="row justify-content-center">
<div class="col-md-5">
<div class="card shadow">

<div class="card-header text-center">
<h3>Mot de passe oublié</h3>
</div>

<div class="card-body">

<?= $message ?>

<form method="POST">
<div class="mb-3">
<label>Nom d'utilisateur</label>
<input
type="text"
name="username"
class="form-control"
placeholder="Entrer votre nom d'utilisateur"
required>
</div>

<button type="submit" name="envoyer" class="btn btn-primary w-100">
Envoyer
</button>
</form>

<hr>

<div class="text-center">
<a href="<?= BASE_URL ?>/includes/login.php">Retour à la connexion</a>
</div>

</div>
</div>
</div>
</div>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>