<?php
/**
 * _nav.php — barre latérale partagée de l'espace Stagiaire.
 * À inclure juste après <body>. Attend $moi (fiche stagiaire)
 * et éventuellement $navActive définis par la page.
 */
require_once __DIR__ . '/../includes/icons.php'; // icônes SVG inline (remplace FontAwesome)
$navActive = $navActive ?? '';
$initiales = strtoupper(mb_substr($moi['prenom'] ?? 'S', 0, 1) . mb_substr($moi['nom'] ?? '', 0, 1));
$nbTachesNav = 0;
try {
    $stmtNavT = $pdo->prepare("SELECT COUNT(*) FROM taches WHERE assignee_a = ? AND statut != 'Terminée'");
    $stmtNavT->execute([$_SESSION['user_id']]);
    $nbTachesNav = (int)$stmtNavT->fetchColumn();
} catch (PDOException $e) {
    $nbTachesNav = 0;
}
?>
<aside class="gs-sidebar">
    <div class="gs-brand">
        <span class="logo-badge"><?= gs_icon('graduation') ?></span>
        <span><b>Gestion des Stages</b><small>Espace Stagiaire</small></span>
    </div>
    <nav class="gs-nav" aria-label="Navigation de l'espace">
        <a href="<?= STAGIAIRE_URL ?>/dashboard_stagiaire.php" class="<?= $navActive === 'dashboard' ? 'active' : '' ?>"><?= gs_icon('home') ?> Dashboard</a>
        <a href="<?= STAGIAIRE_URL ?>/suivi_stage.php" class="<?= $navActive === 'suivi' ? 'active' : '' ?>"><?= gs_icon('route') ?> Suivi de mon stage</a>
        <a href="<?= STAGIAIRE_URL ?>/mes_taches.php" class="<?= $navActive === 'taches' ? 'active' : '' ?>">
            <?= gs_icon('list-check') ?> Mes tâches
            <?php if ($nbTachesNav > 0): ?><span class="badge bg-danger rounded-pill"><?= $nbTachesNav ?></span><?php endif; ?>
        </a>
        <a href="<?= STAGIAIRE_URL ?>/deposer_rapport.php" class="<?= $navActive === 'rapport' ? 'active' : '' ?>"><?= gs_icon('upload') ?> Déposer mon rapport</a>
        <a href="<?= STAGIAIRE_URL ?>/mon_evaluation.php" class="<?= $navActive === 'evaluation' ? 'active' : '' ?>"><?= gs_icon('star') ?> Mon évaluation</a>
        <a href="<?= STAGIAIRE_URL ?>/demander_stage.php" class="<?= $navActive === 'demande' ? 'active' : '' ?>"><?= gs_icon('send') ?> Demander un stage</a>
        <a href="<?= STAGIAIRE_URL ?>/attestation.php" class="<?= $navActive === 'attestation' ? 'active' : '' ?>"><?= gs_icon('award') ?> Mon attestation</a>
        <a href="<?= STAGIAIRE_URL ?>/bilan_stage.php" class="<?= $navActive === 'bilan' ? 'active' : '' ?>"><?= gs_icon('file') ?> Bilan de mon stage</a>
    </nav>
    <div class="gs-side-foot">
        <div class="gs-user">
            <span class="gs-avatar"><?= htmlspecialchars($initiales) ?></span>
            <span><b><?= htmlspecialchars($moi['nom'] . ' ' . $moi['prenom']) ?></b><small>Stagiaire</small></span>
        </div>
        <a class="gs-logout" href="<?= BASE_URL ?>/includes/logout.php"><?= gs_icon('logout') ?> Déconnexion</a>
    </div>
</aside>
