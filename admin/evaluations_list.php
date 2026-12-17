<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

$annee = (int)($_GET['annee'] ?? date('Y'));

$stmt = $pdo->prepare("
    SELECT st.id AS stage_id, s.nom, s.prenom, ev.note_globale, ev.date_evaluation
    FROM stages st
    JOIN stagiaires s ON s.id = st.stagiaire_id
    LEFT JOIN evaluations ev ON ev.stage_id = st.id
    WHERE st.annee = ? AND st.archived = 0 AND s.archived = 0
    ORDER BY s.nom, s.prenom
");
$stmt->execute([$annee]);
$liste = $stmt->fetchAll();

$years = $pdo->query("SELECT DISTINCT annee FROM stages ORDER BY annee DESC")->fetchAll(PDO::FETCH_COLUMN);

// Moyenne générale
$notes = array_filter(array_column($liste, 'note_globale'));
$moyenne = $notes ? round(array_sum($notes) / count($notes), 2) : null;
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Évaluations</title>
</head>
<body>
<div class="box box-wide">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <h2>Évaluations des stagiaires</h2>
        <p class="text-muted">Consultation uniquement — les évaluations sont saisies par les encadrants.</p>
        <a href="<?= ADMIN_URL ?>/accueil.php" class="btn btn-secondary">Accueil</a>
    </div>

    <form method="GET" class="d-flex gap-2 mb-3">
        <label class="align-self-center">Année :</label>
        <select name="annee" class="form-select" style="max-width:150px;" onchange="this.form.submit()">
            <?php foreach ($years as $y): ?>
                <option value="<?= (int)$y ?>" <?= ((int)$y === $annee) ? 'selected' : '' ?>><?= (int)$y ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if (!$liste): ?>
        <p class="text-muted text-center py-4">Aucun stagiaire pour cette année.</p>
    <?php else: ?>
    <table class="table table-hover">
        <thead><tr><th>Stagiaire</th><th>Note globale</th><th>Date</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($liste as $l): ?>
            <tr>
                <td><?= htmlspecialchars($l['nom'].' '.$l['prenom']) ?></td>
                <td>
                    <?php if ($l['note_globale'] !== null): ?>
                        <?php
                        $n = (float)$l['note_globale'];
                        $cls = $n >= 14 ? 'note-bonne' : ($n >= 10 ? 'note-moyenne' : 'note-faible');
                        ?>
                        <span class="note-badge <?= $cls ?>"><?= number_format($n, 2) ?>/20</span>
                    <?php else: ?>
                        <span class="text-muted">Non évalué</span>
                    <?php endif; ?>
                </td>
                <td><?= $l['date_evaluation'] ? htmlspecialchars(date('d/m/Y', strtotime($l['date_evaluation']))) : '-' ?></td>
                <td>
                    <a href="<?= ADMIN_URL ?>/bilan.php?stage_id=<?= (int)$l['stage_id'] ?>" class="btn btn-sm btn-primary">Voir le bilan</a>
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