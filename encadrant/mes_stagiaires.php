<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('encadrant');

$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureEncadrantFiche($pdo, (int)$_SESSION['user_id']); }

$navActive = 'stagiaires';

/*
 * Le stage le plus récent, PARMI CEUX QUE J'AI ENCADRÉS, pour chaque
 * stagiaire. La sous-requête filtre aussi sur encadrant_id : sans ce
 * filtre, un stagiaire ayant eu un stage plus récent avec un autre
 * encadrant disparaissait entièrement de cette liste.
 */
$stmt2 = $pdo->prepare("
    SELECT st.*, s.nom, s.prenom, s.email AS stag_email, s.telephone AS stag_tel
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    WHERE st.encadrant_id = ?
      AND st.id = (
          SELECT s2.id FROM stages s2
          WHERE s2.stagiaire_id = st.stagiaire_id
            AND s2.encadrant_id = st.encadrant_id
          ORDER BY s2.date_debut DESC, s2.id DESC LIMIT 1
      )
    ORDER BY (st.statut = 'En_cours') DESC, st.date_debut DESC
");
$stmt2->execute([$moi['id']]);
$mesStagiaires = $stmt2->fetchAll();

/* Progression composite (tâches + rapport + présences + évaluation) par stage */
function calculerProgression(PDO $pdo, int $stageId): int
{
    $t = $pdo->prepare("SELECT COUNT(*) AS total, SUM(statut='Terminée') AS faites FROM taches WHERE stage_id = ?");
    $t->execute([$stageId]);
    $tr = $t->fetch();
    $pctTaches = ((int)$tr['total'] > 0) ? round(((int)$tr['faites'] / (int)$tr['total']) * 100) : 0;

    $r = $pdo->prepare("SELECT COUNT(*) FROM rapports WHERE stage_id = ?");
    $r->execute([$stageId]);
    $pctRapport = ((int)$r->fetchColumn() > 0) ? 100 : 0;

    $p = $pdo->prepare("SELECT COUNT(*) AS total, SUM(statut='Présent') AS presents FROM presences WHERE stage_id = ?");
    $p->execute([$stageId]);
    $pr = $p->fetch();
    $pctPresence = ((int)$pr['total'] > 0) ? round(((int)$pr['presents'] / (int)$pr['total']) * 100) : 0;

    $e = $pdo->prepare("SELECT COUNT(*) FROM evaluations WHERE stage_id = ?");
    $e->execute([$stageId]);
    $pctEval = ((int)$e->fetchColumn() > 0) ? 100 : 0;

    return (int)round(($pctTaches + $pctRapport + $pctPresence + $pctEval) / 4);
}

foreach ($mesStagiaires as &$s) {
    $s['progression'] = calculerProgression($pdo, (int)$s['id']);
}
unset($s);
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Mes stagiaires</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>

<div class="box box-wide">
    <div class="d-flex justify-content-between mb-3">
        <h2>Mes stagiaires</h2>
        <a href="<?= ENCADRANT_URL ?>/choisir_stagiaire.php" class="btn btn-primary">+ Choisir un stagiaire</a>
    </div>

    <?php if (!$mesStagiaires): ?>
        <p class="text-muted">Aucun stagiaire ne vous est affecté pour le moment.</p>
    <?php else: ?>
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Nom</th>
                    <th>Contact</th>
                    <th>Type de stage</th>
                    <th>Période</th>
                    <th>Statut</th>
                    <th>Progression</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($mesStagiaires as $s): ?>
                    <tr>
                        <td><?= htmlspecialchars($s['nom'].' '.$s['prenom']) ?></td>
                        <td class="contact-links">
                            <?php if (!empty($s['stag_email'])): ?>
                                <a href="mailto:<?= htmlspecialchars($s['stag_email']) ?>" title="<?= htmlspecialchars($s['stag_email']) ?>"><i class="fa-solid fa-envelope"></i></a>
                            <?php endif; ?>
                            <?php if (!empty($s['stag_tel'])): ?>
                                <a href="tel:<?= htmlspecialchars($s['stag_tel']) ?>" title="<?= htmlspecialchars($s['stag_tel']) ?>"><i class="fa-solid fa-phone"></i></a>
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars(str_replace('_',' ',$s['type_stage'])) ?></td>
                        <td>
                            <?= $s['date_debut'] ? htmlspecialchars(date('d/m/Y', strtotime($s['date_debut']))) : '-' ?>
                            au
                            <?= $s['date_fin'] ? htmlspecialchars(date('d/m/Y', strtotime($s['date_fin']))) : '-' ?>
                        </td>
                        <td>
                            <span class="badge bg-<?= $s['statut'] === 'En_cours' ? 'primary' : 'success' ?>">
                                <?= htmlspecialchars($s['statut']) ?>
                            </span>
                        </td>
                        <td>
                            <div class="progress mb-1"><div class="progress-bar" style="width:<?= $s['progression'] ?>%"></div></div>
                            <span class="prog-pct"><?= $s['progression'] ?>%</span>
                        </td>
                        <td>
                            <a class="btn btn-sm btn-primary" href="<?= ENCADRANT_URL ?>/suivi_stagiaire.php?id=<?= (int)$s['id'] ?>">Suivi</a>
                            <a class="btn btn-sm btn-warning" href="<?= ENCADRANT_URL ?>/evaluer_stagiaire.php?id=<?= (int)$s['id'] ?>">Évaluer</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>