<?php
/**
 * header.php — en-tête commun (espace admin / RH).
 *
 * Ouvre <html>, <head>, <body>, la barre du haut et <main class="container">.
 * La fermeture de <main>, du pied de page, de <script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body> et de </html> est dans
 * includes/footer.php : les deux fichiers vont toujours par paire, header
 * n'écrit aucune balise fermante de structure.
 *
 * Variables optionnelles définies par la page avant l'inclusion :
 *   $pageTitle  titre de l'onglet (défaut « Gestion des Stages »)
 *   $navActive  rubrique active : accueil|stagiaires|stages|encadrants|comptes
 *
 * Aucune ressource externe : style local assets/css/app.css, icônes SVG
 * inline (includes/icons.php).
 */
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/icons.php';

$pageTitle = $pageTitle ?? 'Gestion des Stages';
$navActive = $navActive ?? '';

$gsNavLinks = [
    'accueil'    => ['Accueil',    BASE_URL . '/admin/accueil.php'],
    'stagiaires' => ['Stagiaires', BASE_URL . '/admin/list_stagi.php'],
    'stages'     => ['Stages',     BASE_URL . '/admin/stages_list.php'],
    'encadrants' => ['Encadrants', BASE_URL . '/admin/encadrants.php'],
];
if (($_SESSION['role'] ?? null) === 'admin') {
    $gsNavLinks['comptes'] = ['Gestion comptes', BASE_URL . '/admin/create_admin.php'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<a class="gs-skip-link" href="#contenu">Aller au contenu</a>

<header class="navbar gs-topbar">
    <a class="navbar-brand" href="<?= BASE_URL ?>/admin/accueil.php">
        <span class="logo-badge"><?= gs_icon('graduation') ?></span>
        <span>Gestion des Stages</span>
    </a>

    <button class="gs-nav-toggle" type="button" data-gs-toggle="#gsTopNav"
            aria-controls="gsTopNav" aria-expanded="false" aria-label="Ouvrir le menu">
        <span></span><span></span><span></span>
    </button>

    <nav class="gs-topnav" id="gsTopNav" aria-label="Navigation principale">
        <ul class="navbar-nav">
            <?php foreach ($gsNavLinks as $cle => [$libelle, $url]): ?>
                <li class="nav-item">
                    <a class="nav-link<?= $navActive === $cle ? ' active' : '' ?>"
                       href="<?= $url ?>"<?= $navActive === $cle ? ' aria-current="page"' : '' ?>><?= $libelle ?></a>
                </li>
            <?php endforeach; ?>
        </ul>

        <ul class="navbar-nav gs-topnav-user">
            <?php if (isset($_SESSION['username'])): ?>
                <li class="nav-item">
                    <span class="gs-user-chip">
                        <?= gs_icon('user') ?>
                        <?= htmlspecialchars($_SESSION['username']) ?>
                        <small>(<?= htmlspecialchars($_SESSION['role'] ?? '') ?>)</small>
                    </span>
                </li>
            <?php endif; ?>
            <li class="nav-item">
                <a class="nav-link gs-topnav-logout" href="<?= BASE_URL ?>/includes/logout.php">
                    <?= gs_icon('logout') ?> Déconnexion
                </a>
            </li>
        </ul>
    </nav>
</header>

<main class="container gs-page" id="contenu">
