<?php
/** Barre du haut admin partagée : recherche réelle, demandes en attente, menu profil. */
require_once __DIR__ . '/icons.php';
$gsDemandesAttente = 0;
try {
    $gsDemandesAttente = (int)$pdo->query("SELECT COUNT(*) FROM demandes WHERE statut = 'En_attente'")->fetchColumn();
} catch (Throwable $e) { $gsDemandesAttente = 0; }
$gsUsername = $_SESSION['username'] ?? '';
?>
<nav class="navbar admin-topbar">
  <div class="navbar-left">
    <img src="<?= ASSETS_URL ?>/img/logo.jpeg" alt="Eleonetech">
    <span>Gestion des Stages</span>
  </div>
  <form class="search-box" method="GET" action="<?= ADMIN_URL ?>/recherche.php" role="search">
    <label class="visually-hidden" for="gs-recherche">Rechercher un stagiaire ou un stage</label>
    <input id="gs-recherche" type="search" name="q" placeholder="Rechercher un stagiaire, un stage..." value="<?= htmlspecialchars($_GET['q'] ?? '') ?>">
    <button type="submit" aria-label="Lancer la recherche"><?= gs_icon('search') ?></button>
  </form>
  <div class="navbar-right">
    <a class="nav-icon" href="<?= ADMIN_URL ?>/demande_list.php" title="Demandes de stage en attente" aria-label="Demandes de stage en attente">
      <?= gs_icon('bell') ?>
      <?php if ($gsDemandesAttente > 0): ?><span class="dot" aria-hidden="true"></span><span class="nav-badge"><?= $gsDemandesAttente ?></span><?php endif; ?>
    </a>
    <details class="profile-menu">
      <summary class="user-chip" aria-label="Menu du compte">
        <span class="avatar"><?= strtoupper(substr($gsUsername ?: 'U', 0, 1)) ?></span>
        <span><?= htmlspecialchars($gsUsername) ?></span>
      </summary>
      <div class="profile-dropdown">
        <a href="<?= ADMIN_URL ?>/parametres.php"><?= gs_icon('settings') ?> Paramètres</a>
        <a href="<?= ADMIN_URL ?>/parametres.php#mot-de-passe"><?= gs_icon('shield-check') ?> Changer le mot de passe</a>
        <a href="<?= BASE_URL ?>/includes/logout.php"><?= gs_icon('logout') ?> Déconnexion</a>
      </div>
    </details>
  </div>
</nav>
