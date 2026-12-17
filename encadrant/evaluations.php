<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('encadrant');

$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureEncadrantFiche($pdo, (int)$_SESSION['user_id']); }

$navActive = 'evaluations';

/* Tous les stages de cet encadrant (en cours ou terminés), avec l'évaluation si elle existe */
$stmt2 = $pdo->prepare("
    SELECT
        st.id AS stage_id, st.statut AS statut_stage, st.date_fin,
        s.nom, s.prenom,
        e.note_globale, e.date_evaluation
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    LEFT JOIN evaluations e ON e.stage_id = st.id
    WHERE st.encadrant_id = ?
    ORDER BY (st.statut = 'Termine' AND e.id IS NULL) DESC, st.date_fin DESC
");
$stmt2->execute([$moi['id']]);
$stages = $stmt2->fetchAll();

$aFaire = array_filter($stages, fn($s) => $s['statut_stage'] === 'Termine' && $s['note_globale'] === null);
$faites = array_filter($stages, fn($s) => $s['note_globale'] !== null);
$enCours = array_filter($stages, fn($s) => $s['statut_stage'] === 'En_cours');
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Évaluations</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>

<div class="box box-medium">
    <h2 class="mb-3"><i class="fa-solid fa-star-half-stroke text-primary me-2"></i>Évaluations</h2>

    <div class="section-title">À faire (<?= count($aFaire) ?>)</div>
    <?php if (!$aFaire): ?>
        <p class="text-muted">Aucune évaluation en attente.</p>
    <?php else: foreach ($aFaire as $s): ?>
        <div class="eval-row">
            <div>
                <?= htmlspecialchars($s['nom'].' '.$s['prenom']) ?>
                <div class="text-muted small">Stage terminé le <?= date('d/m/Y', strtotime($s['date_fin'])) ?></div>
            </div>
            <a href="<?= ENCADRANT_URL ?>/evaluer_stagiaire.php?id=<?= (int)$s['stage_id'] ?>" class="btn btn-warning btn-sm">Évaluer</a>
        </div>
    <?php endforeach; endif; ?>

    <div class="section-title">Stages en cours (<?= count($enCours) ?>)</div>
    <?php if (!$enCours): ?>
        <p class="text-muted">Aucun stage en cours.</p>
    <?php else: foreach ($enCours as $s): ?>
        <div class="eval-row">
            <div><?= htmlspecialchars($s['nom'].' '.$s['prenom']) ?><div class="text-muted small">Fin prévue le <?= date('d/m/Y', strtotime($s['date_fin'])) ?></div></div>
            <span class="text-muted small">Évaluable à la fin du stage</span>
        </div>
    <?php endforeach; endif; ?>

    <div class="section-title">Déjà évaluées (<?= count($faites) ?>)</div>
    <?php if (!$faites): ?>
        <p class="text-muted">Aucune évaluation faite pour le moment.</p>
    <?php else: foreach ($faites as $s): ?>
        <div class="eval-row">
            <div>
                <?= htmlspecialchars($s['nom'].' '.$s['prenom']) ?>
                <div class="text-muted small">Évaluée le <?= date('d/m/Y', strtotime($s['date_evaluation'])) ?></div>
            </div>
            <div class="d-flex align-items-center gap-2">
                <span class="note-badge"><?= number_format((float)$s['note_globale'], 2) ?>/20</span>
                <a href="<?= ENCADRANT_URL ?>/evaluer_stagiaire.php?id=<?= (int)$s['stage_id'] ?>" class="btn btn-secondary btn-sm">Modifier</a>
            </div>
        </div>
    <?php endforeach; endif; ?>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>