<?php
/** Sidebar admin partagée. Définir $navActiveAdmin avant inclusion. */
require_once __DIR__ . '/icons.php';
$navActiveAdmin = $navActiveAdmin ?? '';
$gsAdminMenu = [
    ['accueil',     'home',          'Dashboard',    '/admin/accueil.php'],
    ['stagiaires',  'graduation',    'Stagiaires',   '/admin/list_stagi.php'],
    ['stages',      'briefcase',     'Stages',       '/admin/stages_list.php'],
    ['encadrants',  'users',         'Encadrants',   '/admin/encadrants.php'],
    ['demandes',    'file',          'Demandes',     '/admin/demande_list.php'],
    ['affectations','route',         'Affectations', '/admin/affectations_list.php'],
    ['rapports',    'file-check',    'Rapports',     '/admin/rapports_list.php'],
    ['evaluations', 'star',          'Évaluations',  '/admin/evaluations_list.php'],
    ['bilans',      'clipboard',     'Bilans de fin de stage', '/admin/bilans_list.php'],
    ['attestations','award',         'Attestations', '/admin/attestation.php'],
    ['archives',    'file',          'Archives',     '/admin/archive.php'],
    ['statistiques','chart',         'Statistiques', '/admin/statistiques.php'],
    ['parametres',  'settings',      'Paramètres',   '/admin/parametres.php'],
];
?>
<aside class="sidebar">
  <div class="logo">
    <span class="logo-badge"><?= gs_icon('graduation') ?></span>
    <h1>GESTION DES STAGES</h1>
  </div>
  <ul class="menu">
    <?php foreach ($gsAdminMenu as [$cle, $icone, $libelle, $url]): ?>
    <li><a href="<?= BASE_URL . $url ?>"<?= $navActiveAdmin === $cle ? ' class="active" aria-current="page"' : '' ?>><?= gs_icon($icone) ?><span><?= $libelle ?></span></a></li>
    <?php endforeach; ?>
    <li><a href="<?= BASE_URL ?>/includes/logout.php"><?= gs_icon('logout') ?><span>Déconnexion</span></a></li>
  </ul>
  <div class="sidebar-footer">
    <p>© <?= date('Y') ?> - Gestion des Stages</p>
    <p>tel°: +216 39 140 000</p>
    <p>Contact.onetech@onetech-group.com</p>
  </div>
</aside>
