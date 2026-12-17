<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

$annee = (int)($_GET['annee'] ?? date('Y'));
$years = $pdo->query("SELECT DISTINCT annee FROM stages ORDER BY annee DESC")->fetchAll(PDO::FETCH_COLUMN);

$stmt = $pdo->prepare("
    SELECT st.id AS stage_id, st.type_stage, st.statut, st.date_debut, st.date_fin,
           s.nom, s.prenom, e.nom AS enc_nom, e.prenom AS enc_prenom,
           ev.note_globale
    FROM stages st
    JOIN stagiaires s ON s.id = st.stagiaire_id
    LEFT JOIN encadrants e ON e.id = st.encadrant_id
    LEFT JOIN evaluations ev ON ev.stage_id = st.id
    WHERE st.annee = ? AND st.archived = 0
    ORDER BY (st.statut = 'Termine') DESC, s.nom, s.prenom
");
$stmt->execute([$annee]);
$liste = $stmt->fetchAll();
function e_($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bilans de fin de stage — Gestion des Stages</title>
</head>
<body>
<?php $navActiveAdmin = 'bilans'; require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main-wrapper">
  <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>
  <main class="main-content">
    <div class="header"><div>
      <h2>Bilans de fin de stage</h2>
      <p>Le bilan est généré automatiquement à partir des tâches, présences, rapport et évaluation. Il est complet quand le stage est terminé.</p>
    </div></div>

    <form method="GET" class="filters">
      <label>Année :</label>
      <select name="annee" onchange="this.form.submit()">
        <?php foreach ($years as $y): ?>
          <option value="<?= (int)$y ?>" <?= ((int)$y === $annee) ? 'selected' : '' ?>><?= (int)$y ?></option>
        <?php endforeach; ?>
      </select>
    </form>

    <div class="panel">
      <?php if (!$liste): ?><p class="text-muted">Aucun stage pour cette année.</p><?php else: ?>
      <table class="simple">
        <thead><tr><th>Stagiaire</th><th>Stage</th><th>Encadrant</th><th>Période</th><th>Statut</th><th>Note</th><th>Action</th></tr></thead>
        <tbody>
        <?php foreach ($liste as $l): ?>
          <tr>
            <td><strong><?= e_($l['nom'] . ' ' . $l['prenom']) ?></strong></td>
            <td><?= e_($l['type_stage']) ?></td>
            <td><?= $l['enc_nom'] ? e_($l['enc_nom'] . ' ' . $l['enc_prenom']) : 'Non affecté' ?></td>
            <td><?= e_(date('d/m/Y', strtotime($l['date_debut']))) ?> → <?= e_(date('d/m/Y', strtotime($l['date_fin']))) ?></td>
            <td><span class="status-pill <?= $l['statut'] === 'Termine' ? 'status-termine' : 'status-en_cours' ?>"><?= $l['statut'] === 'Termine' ? 'Terminé' : 'En cours' ?></span></td>
            <td><?= $l['note_globale'] !== null ? e_(number_format((float)$l['note_globale'], 2)) . '/20' : '—' ?></td>
            <td><a class="btn btn-primary" href="<?= ADMIN_URL ?>/bilan.php?stage_id=<?= (int)$l['stage_id'] ?>">Voir le bilan</a></td>
          </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
      <?php endif; ?>
    </div>
  </main>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
