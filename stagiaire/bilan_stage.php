<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('stagiaire');

$stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureStagiaireFiche($pdo, (int)$_SESSION['user_id']); }

$stmtS = $pdo->prepare("
    SELECT st.*, e.nom AS enc_nom, e.prenom AS enc_prenom
    FROM stages st
    LEFT JOIN encadrants e ON e.id = st.encadrant_id
    WHERE st.stagiaire_id = ?
    ORDER BY st.id DESC LIMIT 1
");
$stmtS->execute([$moi['id']]);
$monStage = $stmtS->fetch();

$monEval = null;
$mesTaches = [];
$monRapport = null;

if ($monStage) {
    $stmtE = $pdo->prepare("SELECT * FROM evaluations WHERE stage_id = ? LIMIT 1");
    $stmtE->execute([$monStage['id']]);
    $monEval = $stmtE->fetch();

    $stmtT = $pdo->prepare("SELECT * FROM taches WHERE stage_id = ? ORDER BY statut, date_echeance");
    $stmtT->execute([$monStage['id']]);
    $mesTaches = $stmtT->fetchAll();

    $stmtR = $pdo->prepare("SELECT * FROM rapports WHERE stage_id = ? LIMIT 1");
    $stmtR->execute([$monStage['id']]);
    $monRapport = $stmtR->fetch();
}

$nbTachesTerminees = count(array_filter($mesTaches, fn($t) => $t['statut'] === 'Terminée'));
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Bilan de mon stage</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>
<?php $navActive = 'bilan'; include __DIR__ . '/_nav.php'; ?>
<div class="box box-medium">
    <div class="d-flex justify-content-between mb-3 no-print">
        <h2>Bilan de mon stage</h2>
        <div>
            <a href="<?= STAGIAIRE_URL ?>/dashboard_stagiaire.php" class="btn btn-secondary">Retour</a>
            <?php if ($monStage): ?>
                <button onclick="window.print()" class="btn btn-primary">Imprimer</button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!$monStage): ?>
        <div class="alert alert-info no-print">Aucun stage n'est encore enregistré pour votre compte.</div>
    <?php else: ?>
        <h3 class="text-center">EleoneTech — Bilan de stage</h3>
        <p class="text-center text-muted">
            <?= htmlspecialchars($moi['nom'] . ' ' . $moi['prenom']) ?> —
            <?= htmlspecialchars(str_replace('_', ' ', $monStage['type_stage'])) ?> (<?= htmlspecialchars($monStage['annee']) ?>)
        </p>

        <h5>Informations générales</h5>
        <table class="table table-sm">
            <tr><th style="width:220px;">Période</th>
                <td>
                    <?= $monStage['date_debut'] ? htmlspecialchars(date('d/m/Y', strtotime($monStage['date_debut']))) : '-' ?>
                    au
                    <?= $monStage['date_fin'] ? htmlspecialchars(date('d/m/Y', strtotime($monStage['date_fin']))) : '-' ?>
                </td></tr>
            <tr><th>Statut</th><td><?= htmlspecialchars($monStage['statut']) ?></td></tr>
            <tr><th>Sujet</th><td><?= htmlspecialchars($monStage['sujet'] ?? $monStage['titre'] ?? '-') ?></td></tr>
            <tr><th>Technologies</th><td><?= htmlspecialchars($monStage['technologies'] ?? '-') ?></td></tr>
            <tr><th>Encadrant</th><td><?= htmlspecialchars(trim(($monStage['enc_nom'] ?? '') . ' ' . ($monStage['enc_prenom'] ?? '')) ?: '-') ?></td></tr>
        </table>

        <h5>Tâches réalisées (<?= $nbTachesTerminees ?> / <?= count($mesTaches) ?> terminées)</h5>
        <?php if (!$mesTaches): ?>
            <p class="text-muted">Aucune tâche enregistrée pour ce stage.</p>
        <?php else: ?>
            <ul class="list-group mb-3">
                <?php foreach ($mesTaches as $t): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <span><?= htmlspecialchars($t['titre']) ?></span>
                        <span class="badge bg-<?= $t['statut'] === 'Terminée' ? 'success' : 'secondary' ?>"><?= htmlspecialchars($t['statut']) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>

        <h5>Rapport de stage</h5>
        <p><?= $monRapport ? "Déposé le " . htmlspecialchars(date('d/m/Y', strtotime($monRapport['date_depot']))) : "Aucun rapport déposé." ?></p>

        <h5>Évaluation</h5>
        <?php if (!$monEval): ?>
            <p class="text-muted">Pas encore évalué.</p>
        <?php else: ?>
            <table class="table table-sm">
                <tr><th>Note technique</th><td><?= htmlspecialchars($monEval['note_technique'] ?? '-') ?> / 20</td></tr>
                <tr><th>Comportement</th><td><?= htmlspecialchars($monEval['note_comportement'] ?? '-') ?> / 20</td></tr>
                <tr><th>Rapport</th><td><?= htmlspecialchars($monEval['note_rapport'] ?? '-') ?> / 20</td></tr>
                <tr><th>Note globale</th><td><strong><?= htmlspecialchars($monEval['note_globale'] ?? '-') ?> / 20</strong></td></tr>
            </table>
            <?php if (!empty($monEval['commentaire'])): ?>
                <p><em>« <?= nl2br(htmlspecialchars($monEval['commentaire'])) ?> »</em></p>
            <?php endif; ?>
        <?php endif; ?>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>