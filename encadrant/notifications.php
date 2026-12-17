<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('encadrant');

$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureEncadrantFiche($pdo, (int)$_SESSION['user_id']); }

$navActive = 'notifications';

$notifications = [];

/* Rapports en attente */
try {
    $stmtN1 = $pdo->prepare("
        SELECT r.date_depot AS quand, s.nom, s.prenom, r.stage_id
        FROM rapports r
        INNER JOIN stages st ON st.id = r.stage_id
        INNER JOIN stagiaires s ON s.id = r.stagiaire_id
        WHERE st.encadrant_id = ? AND r.statut = 'En_attente'
        ORDER BY r.date_depot DESC
    ");
    $stmtN1->execute([$moi['id']]);
    foreach ($stmtN1->fetchAll() as $r) {
        $notifications[] = [
            'quand' => $r['quand'], 'icone' => 'fa-file-lines', 'couleur' => 'primary',
            'titre' => 'Rapport à valider',
            'texte' => htmlspecialchars($r['nom'].' '.$r['prenom']).' a déposé un rapport de stage.',
            'lien' => ENCADRANT_URL . '/validation_rapport.php',
        ];
    }
} catch (PDOException $e) {}

/* Tâches en retard */
$stmtN2 = $pdo->prepare("
    SELECT t.date_echeance AS quand, t.titre, s.nom, s.prenom
    FROM taches t
    LEFT JOIN stagiaires s ON s.id = t.stagiaire_id
    WHERE t.cree_par = ? AND t.statut != 'Terminée'
      AND t.date_echeance IS NOT NULL AND t.date_echeance < CURDATE()
    ORDER BY t.date_echeance ASC
");
$stmtN2->execute([$_SESSION['user_id']]);
foreach ($stmtN2->fetchAll() as $t) {
    $notifications[] = [
        'quand' => $t['quand'], 'icone' => 'fa-triangle-exclamation', 'couleur' => 'danger',
        'titre' => 'Tâche en retard',
        'texte' => '« '.htmlspecialchars($t['titre']).' » — '.htmlspecialchars(trim(($t['nom'] ?? '').' '.($t['prenom'] ?? ''))).' (échéance dépassée)',
        'lien' => ENCADRANT_URL . '/mes_taches.php',
    ];
}

/* Tâches nouvellement créées (dernières 72h, pour info) */
$stmtN4 = $pdo->prepare("
    SELECT t.created_at AS quand, t.titre, s.nom, s.prenom
    FROM taches t
    LEFT JOIN stagiaires s ON s.id = t.stagiaire_id
    WHERE t.cree_par = ? AND t.created_at >= DATE_SUB(NOW(), INTERVAL 3 DAY)
    ORDER BY t.created_at DESC
");
$stmtN4->execute([$_SESSION['user_id']]);
foreach ($stmtN4->fetchAll() as $t) {
    $notifications[] = [
        'quand' => $t['quand'], 'icone' => 'fa-list-check', 'couleur' => 'secondary',
        'titre' => 'Nouvelle tâche assignée',
        'texte' => '« '.htmlspecialchars($t['titre']).' » a été assignée à '.htmlspecialchars(trim(($t['nom'] ?? '').' '.($t['prenom'] ?? ''))),
        'lien' => ENCADRANT_URL . '/mes_taches.php',
    ];
}

/* Évaluations à faire */
$stmtN3 = $pdo->prepare("
    SELECT st.date_fin AS quand, s.nom, s.prenom, st.id AS stage_id
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    WHERE st.encadrant_id = ? AND st.statut = 'Termine'
      AND NOT EXISTS (SELECT 1 FROM evaluations e WHERE e.stage_id = st.id)
    ORDER BY st.date_fin DESC
");
$stmtN3->execute([$moi['id']]);
foreach ($stmtN3->fetchAll() as $e) {
    $notifications[] = [
        'quand' => $e['quand'], 'icone' => 'fa-star-half-stroke', 'couleur' => 'warning',
        'titre' => 'Évaluation à faire',
        'texte' => htmlspecialchars($e['nom'].' '.$e['prenom']).' a terminé son stage — évaluation en attente.',
        'lien' => ENCADRANT_URL . '/evaluer_stagiaire.php?id='.(int)$e['stage_id'],
    ];
}

usort($notifications, fn($a, $b) => strcmp((string)$b['quand'], (string)$a['quand']));
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Notifications</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>

<div class="box box-medium">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="m-0"><i class="fa-solid fa-bell text-primary me-2"></i>Notifications</h2>
        <span class="text-muted"><?= count($notifications) ?> notification(s)</span>
    </div>

    <?php if (!$notifications): ?>
        <div class="empty">
            <i class="fa-solid fa-circle-check"></i>
            Rien de spécial à signaler pour le moment.
        </div>
    <?php else: foreach ($notifications as $n): ?>
        <a href="<?= $n['lien'] ?>" class="notif-item text-decoration-none text-dark">
            <i class="fa-solid <?= $n['icone'] ?> text-<?= $n['couleur'] ?>"></i>
            <div>
                <div class="titre"><?= $n['titre'] ?></div>
                <div class="texte"><?= $n['texte'] ?></div>
                <div class="date"><?= $n['quand'] ? date('d/m/Y H:i', strtotime($n['quand'])) : '' ?></div>
            </div>
        </a>
    <?php endforeach; endif; ?>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>