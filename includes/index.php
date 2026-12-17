<?php
/**
 * Page publique d'accueil (landing) + aiguillage des utilisateurs connectés.
 *
 * - Visiteur non connecté : page de présentation (hero, fonctionnalités,
 *   les 3 rôles, le parcours demande → affectation → suivi → attestation,
 *   appels à l'action connexion / inscription stagiaire / encadrant).
 * - Utilisateur connecté : redirection immédiate vers son tableau de bord.
 *
 * Aucune ressource externe (ni CDN, ni police web) : le style vient de
 * assets/css/app.css et les icônes sont des SVG inline (includes/icons.php).
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/icons.php';

// Utilisateur connecté -> son tableau de bord, selon le rôle.
if (isset($_SESSION['user_id'], $_SESSION['role'])) {
    switch ($_SESSION['role']) {
        case 'admin':
        case 'rh':
            header('Location: ' . ADMIN_URL . '/accueil.php');
            exit;
        case 'stagiaire':
            header('Location: ' . STAGIAIRE_URL . '/dashboard_stagiaire.php');
            exit;
        case 'encadrant':
            header('Location: ' . ENCADRANT_URL . '/dashboard_encadrant.php');
            exit;
        default:
            // Rôle inconnu -> déconnexion de sécurité, puis landing publique.
            session_destroy();
            break;
    }
}

$loginUrl            = BASE_URL . '/includes/login.php';
$registerStagiaire   = BASE_URL . '/includes/register.php';
$registerEncadrant   = BASE_URL . '/includes/register_encadrant.php';

$fonctionnalites = [
    ['clipboard',      'Demandes de stage',   'Dépôt d’une demande (stage ouvrier, technicien, PFE ou stage d’été) et consultation de son état : en attente, acceptée ou refusée.'],
    ['users',          'Affectation',         'Après acceptation, le service RH rattache le stagiaire à un service d’accueil et à un encadrant, pour une période déterminée.'],
    ['list-check',     'Tâches et suivi',     'L’encadrant attribue les tâches à réaliser ; le stagiaire indique leur avancement au fur et à mesure.'],
    ['calendar-check', 'Présences',           'Enregistrement des présences, absences et retards pendant la durée du stage.'],
    ['file-check',     'Rapport de stage',    'Dépôt du rapport en fin de stage, pour lecture et validation par l’encadrant.'],
    ['star',           'Évaluation et attestation', 'Évaluation du stagiaire par l’encadrant, puis délivrance de l’attestation de stage.'],
];

$roles = [
    ['graduation', 'Espace stagiaire', 'Pour déposer une demande de stage, consulter son suivi, ses présences et, en fin de stage, son attestation.', $registerStagiaire, 'Inscription stagiaire'],
    ['users',      'Espace encadrant', 'Pour suivre les stagiaires affectés, leur attribuer des tâches, valider les rapports et procéder à l’évaluation.', $registerEncadrant, 'Inscription encadrant'],
    ['building',   'Service RH',       'Accès réservé au personnel chargé de l’examen des demandes et de la gestion des stages.', $loginUrl, 'Connexion'],
];

$etapes = [
    ['send',           '1. Dépôt de la demande', 'Le candidat crée un compte stagiaire et remplit le formulaire : type de stage et dates souhaitées.'],
    ['users',          '2. Examen et affectation', 'Le service RH examine la demande. Si elle est acceptée, un service d’accueil et un encadrant sont désignés.'],
    ['route',          '3. Déroulement du stage', 'Le stagiaire réalise les tâches confiées par son encadrant ; les présences sont enregistrées chaque jour.'],
    ['award',          '4. Rapport et attestation', 'En fin de stage, le rapport est déposé, l’évaluation est établie et l’attestation peut être retirée.'],
];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="Portail des stages du service des ressources humaines : dépôt des demandes de stage, suivi, présences, rapports et attestations.">
    <title>Portail des stages — Service des ressources humaines</title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body class="lp-body">

<header class="lp-topbar">
    <a class="lp-brand" href="<?= BASE_URL ?>/">
        <span class="logo-badge"><?= gs_icon('graduation') ?></span>
        <span><b>Portail des stages</b><small>Service des ressources humaines</small></span>
    </a>
    <nav class="lp-topnav" aria-label="Navigation principale">
        <a href="#fonctionnalites">Présentation</a>
        <a href="#roles">Accès par espace</a>
        <a href="#parcours">Procédure</a>
        <a class="btn btn-outline-light btn-sm lp-topnav-login" href="<?= $loginUrl ?>">Se connecter</a>
    </nav>
</header>

<main>
    <!-- ================= Hero ================= -->
    <section class="lp-hero">
        <div class="lp-hero-inner">
            <h1>Demandes et suivi des stages</h1>
            <p class="lp-lead">
                Ce portail permet de déposer une demande de stage auprès du service
                des ressources humaines et, une fois la demande acceptée, de suivre
                le déroulement du stage : tâches, présences, rapport et attestation.
                Il est également utilisé par les encadrants et le service RH.
            </p>
            <div class="lp-cta">
                <a class="btn btn-light btn-lg" href="<?= $loginUrl ?>">Se connecter</a>
                <a class="btn btn-outline-light btn-lg" href="<?= $registerStagiaire ?>">Inscription stagiaire</a>
                <a class="btn btn-outline-light btn-lg" href="<?= $registerEncadrant ?>">Inscription encadrant</a>
            </div>
        </div>
    </section>

    <!-- ================= Fonctionnalités ================= -->
    <section class="lp-section" id="fonctionnalites">
        <div class="lp-container">
            <h2 class="lp-section-title">Présentation du service</h2>
            <p class="lp-section-sub">Les principales démarches prises en charge par le portail.</p>
            <div class="lp-grid lp-grid-3">
                <?php foreach ($fonctionnalites as [$icone, $titre, $texte]): ?>
                    <article class="lp-card">
                        <span class="lp-card-ic"><?= gs_icon($icone) ?></span>
                        <h3><?= htmlspecialchars($titre) ?></h3>
                        <p><?= htmlspecialchars($texte) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================= Les 3 rôles ================= -->
    <section class="lp-section lp-section-alt" id="roles">
        <div class="lp-container">
            <h2 class="lp-section-title">Accès selon votre qualité</h2>
            <p class="lp-section-sub">L’accès est organisé en trois espaces distincts.</p>
            <div class="lp-grid lp-grid-3">
                <?php foreach ($roles as [$icone, $titre, $texte, $url, $cta]): ?>
                    <article class="lp-card lp-role">
                        <span class="lp-card-ic"><?= gs_icon($icone) ?></span>
                        <h3><?= htmlspecialchars($titre) ?></h3>
                        <p><?= htmlspecialchars($texte) ?></p>
                        <a class="lp-role-link" href="<?= $url ?>"><?= htmlspecialchars($cta) ?></a>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- ================= Parcours ================= -->
    <section class="lp-section" id="parcours">
        <div class="lp-container">
            <h2 class="lp-section-title">Procédure à suivre</h2>
            <p class="lp-section-sub">De la demande de stage à la délivrance de l’attestation.</p>
            <ol class="lp-steps">
                <?php foreach ($etapes as [$icone, $titre, $texte]): ?>
                    <li class="lp-step">
                        <span class="lp-card-ic"><?= gs_icon($icone) ?></span>
                        <h3><?= htmlspecialchars($titre) ?></h3>
                        <p><?= htmlspecialchars($texte) ?></p>
                    </li>
                <?php endforeach; ?>
            </ol>

            <div class="lp-final-cta">
                <div>
                    <h2>Déposer une demande de stage</h2>
                    <p>Les candidats au stage doivent d’abord créer un compte stagiaire. Les personnes disposant déjà d’un compte peuvent se connecter directement.</p>
                </div>
                <div class="lp-cta lp-cta-compact">
                    <a class="btn btn-primary btn-lg" href="<?= $registerStagiaire ?>">Inscription stagiaire</a>
                    <a class="btn btn-outline-primary btn-lg" href="<?= $registerEncadrant ?>">Inscription encadrant</a>
                    <a class="btn btn-secondary btn-lg" href="<?= $loginUrl ?>">Se connecter</a>
                </div>
            </div>
        </div>
    </section>
</main>

<footer class="lp-footer">
    <div class="lp-container lp-footer-inner">
        <span class="lp-brand">
            <span class="logo-badge"><?= gs_icon('graduation') ?></span>
            <span><b>Portail des stages</b><small>Service des ressources humaines</small></span>
        </span>
        <nav class="lp-footer-nav" aria-label="Pied de page">
            <a href="#fonctionnalites">Présentation</a>
            <a href="#roles">Accès par espace</a>
            <a href="#parcours">Procédure</a>
            <a href="<?= $loginUrl ?>">Se connecter</a>
        </nav>
        <p class="lp-copy">&copy; <?= date('Y') ?> Portail des stages — Service des ressources humaines.</p>
    </div>
</footer>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
