<?php

require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/connexion.php";

$err = "";
$success = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // ==============================
    // RÉCUPÉRATION DES DONNÉES
    // ==============================

    $nom            = trim($_POST["nom"] ?? "");
    $prenom         = trim($_POST["prenom"] ?? "");
    $cin            = trim($_POST["cin"] ?? "");
    $email          = trim($_POST["email"] ?? "");
    $telephone      = trim($_POST["telephone"] ?? "");
    $etablissement  = trim($_POST["etablissement"] ?? "");
    $specialite     = trim($_POST["specialite"] ?? "");
    $username       = trim($_POST["username"] ?? "");
    $password       = $_POST["password"] ?? "";
    $passwordConf   = $_POST["password_confirm"] ?? "";

    // Inscription publique = stagiaire uniquement
    $role = "stagiaire";

    // ==============================
    // VALIDATION
    // ==============================

    if (
        $nom === "" ||
        $prenom === "" ||
        $cin === "" ||
        $email === "" ||
        $telephone === "" ||
        $etablissement === "" ||
        $specialite === "" ||
        $username === "" ||
        $password === "" ||
        $passwordConf === ""
    ) {

        $err = "Veuillez remplir tous les champs.";

    } elseif (!preg_match('/^[A-Za-z0-9._-]{3,50}$/', $username)) {

        $err = "Le nom d'utilisateur doit contenir 3 à 50 caractères (lettres, chiffres, point, tiret).";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $err = "Adresse e-mail invalide.";

    } elseif (strlen($password) < 6) {

        $err = "Le mot de passe doit contenir au moins 6 caractères.";

    } elseif ($password !== $passwordConf) {

        $err = "Les mots de passe ne correspondent pas.";

    } else {

        try {

            // ==============================
            // TRANSACTION
            // ==============================

            $pdo->beginTransaction();

            // ==============================
            // VÉRIFIER LES DOUBLONS
            // ==============================

            // Vérifier username / email dans users
            $stmt = $pdo->prepare("
                SELECT id
                FROM users
                WHERE username = ? OR email = ?
                LIMIT 1
            ");

            $stmt->execute([
                $username,
                $email
            ]);

            if ($stmt->fetch(PDO::FETCH_ASSOC)) {

                $pdo->rollBack();

                $err = "Ce nom d'utilisateur ou cet e-mail est déjà utilisé.";

            } else {

                // Vérifier CIN / email / téléphone (colonnes UNIQUE) dans stagiaires
                $stmt = $pdo->prepare("
                    SELECT id
                    FROM stagiaires
                    WHERE cin = ? OR email = ? OR telephone = ?
                    LIMIT 1
                ");

                $stmt->execute([
                    $cin,
                    $email,
                    $telephone
                ]);

                if ($stmt->fetch(PDO::FETCH_ASSOC)) {

                    $pdo->rollBack();

                    $err = "Ce CIN, cet e-mail ou ce téléphone est déjà enregistré.";

                } else {

                    // ==============================
                    // HASH PASSWORD
                    // ==============================

                    $hash = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );

                    // ==============================
                    // CRÉER LE COMPTE USER
                    // ==============================

                    $stmt = $pdo->prepare("
                        INSERT INTO users
                        (
                            username,
                            email,
                            password_hash,
                            role,
                            statut,
                            must_change_password
                        )
                        VALUES (?, ?, ?, ?, 'actif', 0)
                    ");

                    $stmt->execute([
                        $username,
                        $email,
                        $hash,
                        $role
                    ]);

                    // Récupérer l'ID du compte
                    $userId = $pdo->lastInsertId();

                    // ==============================
                    // CRÉER LA FICHE STAGIAIRE
                    // ==============================

                    $stmt = $pdo->prepare("
                        INSERT INTO stagiaires
                        (
                            nom,
                            prenom,
                            cin,
                            specialite,
                            email,
                            telephone,
                            etablissement,
                            user_id
                        )
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                    ");

                    $stmt->execute([
                        $nom,
                        $prenom,
                        $cin,
                        $specialite,
                        $email,
                        $telephone,
                        $etablissement,
                        $userId
                    ]);

                    // ==============================
                    // VALIDER
                    // ==============================

                    $pdo->commit();

                    $success =
                        "Compte créé avec succès. "
                        . "Votre fiche stagiaire a également été créée. "
                        . "Vous pouvez maintenant vous connecter.";
                }
            }

        } catch (PDOException $e) {

            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $err = "Erreur lors de la création du compte.";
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
        Créer un compte | Gestion des Stages
    </title>

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >



</head>

<body class="auth-page">
<a class="auth-back" href="<?= BASE_URL ?>/"><span class="auth-back-arrow">&larr;</span> Retour à l'accueil</a>


<div class="register-box">

    <!-- LOGO -->

    <div class="logo">

        <img
            src="<?= BASE_URL ?>/assets/img/logo.jpeg"
            alt="Logo"
        >

    </div>


    <h3>
        Créer mon compte stagiaire
    </h3>


    <!-- ERREUR -->

    <?php if ($err): ?>

        <div class="alert alert-danger">

            <?= htmlspecialchars($err) ?>

        </div>

    <?php endif; ?>


    <!-- SUCCÈS -->

    <?php if ($success): ?>

        <div class="alert alert-success">

            <?= htmlspecialchars($success) ?>

            <hr>

            <a
                href="<?= BASE_URL ?>/includes/login.php"
                class="btn btn-success"
            >
                Se connecter
            </a>

        </div>

    <?php endif; ?>


    <!-- FORMULAIRE -->

    <?php if (!$success): ?>

    <form
        method="POST"
        action="<?= BASE_URL ?>/includes/register.php"
        autocomplete="off"
    >

        <!-- ==============================
             INFORMATIONS PERSONNELLES
        =============================== -->

        <div class="section-title">
            Informations personnelles
        </div>

        <div class="row">

            <!-- NOM -->

            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Nom
                </label>

                <input
                    type="text"
                    name="nom"
                    class="form-control"
                    value="<?= htmlspecialchars($_POST["nom"] ?? "") ?>"
                    required
                >

            </div>


            <!-- PRÉNOM -->

            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Prénom
                </label>

                <input
                    type="text"
                    name="prenom"
                    class="form-control"
                    value="<?= htmlspecialchars($_POST["prenom"] ?? "") ?>"
                    required
                >

            </div>

        </div>


        <div class="row">

            <!-- CIN -->

            <div class="col-md-6 mb-3">

                <label class="form-label">
                    CIN
                </label>

                <input
                    type="text"
                    name="cin"
                    class="form-control"
                    value="<?= htmlspecialchars($_POST["cin"] ?? "") ?>"
                    required
                >

            </div>


            <!-- TÉLÉPHONE -->

            <div class="col-md-6 mb-3">

                <label class="form-label">
                    Téléphone
                </label>

                <input
                    type="text"
                    name="telephone"
                    class="form-control"
                    value="<?= htmlspecialchars($_POST["telephone"] ?? "") ?>"
                    required
                >

            </div>

        </div>


        <!-- EMAIL -->

        <div class="mb-3">

            <label class="form-label">
                Adresse e-mail
            </label>

            <input
                type="email"
                name="email"
                class="form-control"
                value="<?= htmlspecialchars($_POST["email"] ?? "") ?>"
                required
            >

        </div>


        <!-- ÉTABLISSEMENT -->

        <div class="mb-3">

            <label class="form-label">
                Établissement
            </label>

            <input
                type="text"
                name="etablissement"
                class="form-control"
                value="<?= htmlspecialchars($_POST["etablissement"] ?? "") ?>"
                placeholder="Exemple : ISET Béja"
                required
            >

        </div>


        <!-- SPÉCIALITÉ -->

        <div class="mb-3">

            <label class="form-label">
                Spécialité
            </label>

            <input
                type="text"
                name="specialite"
                class="form-control"
                value="<?= htmlspecialchars($_POST["specialite"] ?? "") ?>"
                placeholder="Exemple : Développement des Systèmes d'Information"
                required
            >

        </div>


        <!-- ==============================
             INFORMATIONS DU COMPTE
        =============================== -->

        <div class="section-title">
            Informations du compte
        </div>


        <!-- USERNAME -->

        <div class="mb-3">

            <label class="form-label">
                Nom d'utilisateur
            </label>

            <input
                type="text"
                name="username"
                class="form-control"
                value="<?= htmlspecialchars($_POST["username"] ?? "") ?>"
                required
            >

        </div>


        <!-- PASSWORD -->

        <div class="mb-3">

            <label class="form-label">
                Mot de passe
            </label>

            <input
                type="password"
                name="password"
                class="form-control"
                placeholder="Au moins 6 caractères"
                required
            >

        </div>


        <!-- CONFIRM PASSWORD -->

        <div class="mb-3">

            <label class="form-label">
                Confirmer le mot de passe
            </label>

            <input
                type="password"
                name="password_confirm"
                class="form-control"
                required
            >

        </div>


        <!-- BUTTON -->

        <button
            type="submit"
            class="btn btn-register"
        >
            Créer mon compte
        </button>


        <!-- LOGIN -->

        <div class="text-center mt-3">

            Vous avez déjà un compte ?

            <a
                href="<?= BASE_URL ?>/includes/login.php"
            >
                Se connecter
            </a>
            · Vous êtes encadrant ?
            <a href="<?= BASE_URL ?>/includes/register_encadrant.php">Créer un compte encadrant</a>
        </div>

    </form>

    <?php endif; ?>

</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>

</html>