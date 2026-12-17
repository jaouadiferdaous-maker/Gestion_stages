<?php
/**
 * _nav.php — barre de navigation partagée de l'espace Encadrant.
 * À inclure juste après <body> dans chaque page du dossier /encadrant.
 * Attend $moi (fiche encadrant) et $navActive déjà définis par la page.
 *
 * Rubriques (fixées par la demande) : Dashboard, Mes stagiaires, Tâches,
 * Rapports, Présences, Évaluations, Notifications, Mon profil.
 * "Choisir un stagiaire" n'est volontairement PAS dans la nav principale :
 * c'est un outil de secours accessible depuis "Mes stagiaires", pas une
 * rubrique de premier plan (l'affectation normale reste faite par le RH).
 */
require_once __DIR__ . '/../includes/icons.php'; // icônes SVG inline (remplace FontAwesome)

$navNotifCount = 0;
try {
    $stmtNotif = $pdo->prepare("
        SELECT
          (SELECT COUNT(*) FROM rapports r
             INNER JOIN stages st ON st.id = r.stage_id
             WHERE st.encadrant_id = ? AND r.statut = 'En_attente')
        + (SELECT COUNT(*) FROM taches
             WHERE cree_par = ? AND statut != 'Terminée'
               AND date_echeance IS NOT NULL AND date_echeance < CURDATE())
        + (SELECT COUNT(*) FROM stages st2
             WHERE st2.encadrant_id = ? AND st2.statut = 'Termine'
               AND NOT EXISTS (SELECT 1 FROM evaluations e WHERE e.stage_id = st2.id))
        AS total
    ");
    $stmtNotif->execute([$moi['id'], $_SESSION['user_id'], $moi['id']]);
    $navNotifCount = (int)$stmtNotif->fetchColumn();
} catch (PDOException $e) {
    $navNotifCount = 0;
}
?>
<?php $initiales = strtoupper(mb_substr($moi['prenom'] ?? 'E',0,1).mb_substr($moi['nom'] ?? '',0,1)); ?>
<aside class="gs-sidebar">
    <div class="gs-brand">
        <span class="logo-badge"><?= gs_icon('graduation') ?></span>
        <span><b>Gestion des Stages</b><small>Espace Encadrant</small></span>
    </div>
    <nav class="gs-nav" aria-label="Navigation de l'espace">
        <a href="<?= ENCADRANT_URL ?>/dashboard_encadrant.php" class="<?= $navActive === 'dashboard' ? 'active' : '' ?>"><?= gs_icon('home') ?> Dashboard</a>
        <a href="<?= ENCADRANT_URL ?>/mes_stagiaires.php" class="<?= $navActive === 'stagiaires' ? 'active' : '' ?>"><?= gs_icon('users') ?> Mes stagiaires</a>
        <a href="<?= ENCADRANT_URL ?>/mes_taches.php" class="<?= $navActive === 'taches' ? 'active' : '' ?>"><?= gs_icon('list-check') ?> Tâches</a>
        <a href="<?= ENCADRANT_URL ?>/validation_rapport.php" class="<?= $navActive === 'rapports' ? 'active' : '' ?>"><?= gs_icon('file') ?> Rapports</a>
        <a href="<?= ENCADRANT_URL ?>/presences.php" class="<?= $navActive === 'presences' ? 'active' : '' ?>"><?= gs_icon('calendar-check') ?> Présences</a>
        <a href="<?= ENCADRANT_URL ?>/evaluations.php" class="<?= $navActive === 'evaluations' ? 'active' : '' ?>"><?= gs_icon('star') ?> Évaluations</a>
        <a href="<?= ENCADRANT_URL ?>/notifications.php" class="<?= $navActive === 'notifications' ? 'active' : '' ?>">
            <?= gs_icon('bell') ?> Notifications
            <?php if ($navNotifCount > 0): ?><span class="badge bg-danger rounded-pill"><?= $navNotifCount ?></span><?php endif; ?>
        </a>
        <a href="<?= ENCADRANT_URL ?>/profil_encadrant.php" class="<?= $navActive === 'profil' ? 'active' : '' ?>"><?= gs_icon('user') ?> Mon profil</a>
    </nav>
    <div class="gs-side-foot">
        <div class="gs-user">
            <span class="gs-avatar"><?= htmlspecialchars($initiales) ?></span>
            <span><b><?= htmlspecialchars($moi['nom'].' '.$moi['prenom']) ?></b><small>Encadrant</small></span>
        </div>
        <a class="gs-logout" href="<?= BASE_URL ?>/includes/logout.php"><?= gs_icon('logout') ?> Déconnexion</a>
    </div>
</aside>
