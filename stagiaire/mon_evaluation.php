<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('stagiaire');

$stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureStagiaireFiche($pdo, (int)$_SESSION['user_id']); }

// Évaluation liée au stage le plus récent du stagiaire
$stmtE = $pdo->prepare("
    SELECT ev.*, s.type_stage, s.annee, u.username AS evaluateur
    FROM evaluations ev
    INNER JOIN stages s ON s.id = ev.stage_id
    LEFT JOIN users u ON u.id = ev.evalue_par
    WHERE ev.stagiaire_id = ?
    ORDER BY ev.date_evaluation DESC
    LIMIT 1
");
$stmtE->execute([$moi['id']]);
$monEval = $stmtE->fetch();

function noteBar($note) {
    $note = $note !== null ? (float)$note : 0;
    $pct = max(0, min(100, ($note / 20) * 100));
    $couleur = $note >= 14 ? 'success' : ($note >= 10 ? 'warning' : 'danger');
    return "<div class='progress' style='height:22px;'>
                <div class='progress-bar bg-$couleur' style='width:{$pct}%'>" . number_format($note, 2) . " / 20</div>
            </div>";
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Mon évaluation</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>
<?php $navActive = 'evaluation'; include __DIR__ . '/_nav.php'; ?>
<div class="box box-medium">
    <div class="d-flex justify-content-between mb-3">
        <h2>Mon évaluation</h2>
        <a href="<?= STAGIAIRE_URL ?>/dashboard_stagiaire.php" class="btn btn-secondary">Retour</a>
    </div>

    <?php if (!$monEval): ?>
        <div class="alert alert-info">Votre stage n'a pas encore été évalué. Revenez consulter cette page plus tard.</div>
    <?php else: ?>
        <p class="text-muted">
            Stage : <?= htmlspecialchars(str_replace('_', ' ', $monEval['type_stage'])) ?> — <?= htmlspecialchars($monEval['annee']) ?><br>
            Évalué le <?= htmlspecialchars(date('d/m/Y', strtotime($monEval['date_evaluation']))) ?>
            <?php if (!empty($monEval['evaluateur'])): ?> par <?= htmlspecialchars($monEval['evaluateur']) ?><?php endif; ?>
        </p>

        <div class="mb-3">
            <label class="fw-bold">Note technique</label>
            <?= noteBar($monEval['note_technique']) ?>
        </div>
        <div class="mb-3">
            <label class="fw-bold">Comportement</label>
            <?= noteBar($monEval['note_comportement']) ?>
        </div>
        <div class="mb-3">
            <label class="fw-bold">Rapport de stage</label>
            <?= noteBar($monEval['note_rapport']) ?>
        </div>
        <div class="mb-4">
            <label class="fw-bold">Note globale</label>
            <?= noteBar($monEval['note_globale']) ?>
        </div>

        <?php if (!empty($monEval['commentaire'])): ?>
            <div class="card">
                <div class="card-body">
                    <h6 class="card-title">Commentaire</h6>
                    <p class="card-text"><?= nl2br(htmlspecialchars($monEval['commentaire'])) ?></p>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>