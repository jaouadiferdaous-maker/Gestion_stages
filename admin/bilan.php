<?php
/** Bilan automatique de fin de stage (consultation + impression, admin/RH). */
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

$stageId = (int)($_GET['stage_id'] ?? 0);
if ($stageId <= 0) { header('Location: ' . ADMIN_URL . '/bilans_list.php'); exit; }

$stmt = $pdo->prepare("
    SELECT st.*, s.nom, s.prenom, s.email, s.specialite, s.etablissement,
           e.nom AS enc_nom, e.prenom AS enc_prenom, e.division
    FROM stages st
    JOIN stagiaires s ON s.id = st.stagiaire_id
    LEFT JOIN encadrants e ON e.id = st.encadrant_id
    WHERE st.id = ?
");
$stmt->execute([$stageId]);
$stage = $stmt->fetch();
if (!$stage) { header('Location: ' . ADMIN_URL . '/bilans_list.php'); exit; }

$stagiaireId = (int)$stage['stagiaire_id'];

$stmt = $pdo->prepare("SELECT statut, COUNT(*) AS n FROM taches WHERE stage_id = ? GROUP BY statut");
$stmt->execute([$stageId]);
$taches = ['A_faire' => 0, 'En_cours' => 0, 'Terminée' => 0];
foreach ($stmt->fetchAll() as $r) { $taches[$r['statut']] = (int)$r['n']; }
$tachesTotal = array_sum($taches);

$stmt = $pdo->prepare("SELECT statut, COUNT(*) AS n FROM presences WHERE stage_id = ? GROUP BY statut");
$stmt->execute([$stageId]);
$presences = ['Présent' => 0, 'Absent' => 0, 'Retard' => 0, 'Justifié' => 0];
foreach ($stmt->fetchAll() as $r) { $presences[$r['statut']] = (int)$r['n']; }
$presTotal = array_sum($presences);
$tauxPresence = $presTotal > 0 ? round((($presences['Présent'] + $presences['Retard'] + $presences['Justifié']) / $presTotal) * 100) : null;

$stmt = $pdo->prepare("SELECT * FROM rapports WHERE stage_id = ? ORDER BY date_depot DESC LIMIT 1");
$stmt->execute([$stageId]);
$rapport = $stmt->fetch() ?: null;

$stmt = $pdo->prepare("SELECT * FROM evaluations WHERE stage_id = ? LIMIT 1");
$stmt->execute([$stageId]);
$eval = $stmt->fetch() ?: null;

$termine = ($stage['statut'] === 'Termine');
function e_($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function d_($v): string { return $v ? date('d/m/Y', strtotime($v)) : '—'; }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Bilan de fin de stage — <?= e_($stage['nom'] . ' ' . $stage['prenom']) ?></title>
</head>
<body>
<?php $navActiveAdmin = 'bilans'; require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main-wrapper">
  <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>
  <main class="main-content">
    <div class="header no-print"><div>
      <h2>Bilan de fin de stage</h2>
      <p>Généré automatiquement le <?= date('d/m/Y') ?><?= $termine ? '' : ' — stage encore en cours, bilan provisoire' ?></p>
    </div>
    <div class="actions">
      <a class="btn" href="<?= ADMIN_URL ?>/bilans_list.php">Retour aux bilans</a>
      <a class="btn" href="<?= ADMIN_URL ?>/attestation.php">Attestation</a>
      <button class="btn btn-primary" type="button" onclick="window.print()">Imprimer le bilan</button>
    </div></div>

    <div class="panel">
      <h3>Stagiaire et stage</h3>
      <table class="simple">
        <tr><td>Stagiaire</td><td><strong><?= e_($stage['nom'] . ' ' . $stage['prenom']) ?></strong> — <?= e_($stage['specialite'] ?: '—') ?>, <?= e_($stage['etablissement'] ?: '—') ?></td></tr>
        <tr><td>Type de stage</td><td><?= e_($stage['type_stage']) ?><?= !empty($stage['sujet']) ? ' — ' . e_($stage['sujet']) : '' ?></td></tr>
        <tr><td>Période</td><td>Du <?= d_($stage['date_debut']) ?> au <?= d_($stage['date_fin']) ?></td></tr>
        <tr><td>Encadrant</td><td><?= $stage['enc_nom'] ? e_($stage['enc_nom'] . ' ' . $stage['enc_prenom']) . (!empty($stage['division']) ? ' (' . e_($stage['division']) . ')' : '') : 'Non affecté' ?></td></tr>
        <tr><td>Statut</td><td><?= $termine ? 'Terminé' : 'En cours' ?></td></tr>
      </table>
    </div>

    <div class="panel">
      <h3>Tâches réalisées</h3>
      <p><strong><?= $taches['Terminée'] ?> / <?= $tachesTotal ?></strong> tâche(s) terminée(s)
        (<?= $taches['En_cours'] ?> en cours, <?= $taches['A_faire'] ?> à faire).</p>
    </div>

    <div class="panel">
      <h3>Présences</h3>
      <?php if ($presTotal === 0): ?><p class="text-muted">Aucune présence enregistrée.</p>
      <?php else: ?>
      <p>Présent : <strong><?= $presences['Présent'] ?></strong> · Retard : <strong><?= $presences['Retard'] ?></strong>
        · Justifié : <strong><?= $presences['Justifié'] ?></strong> · Absent : <strong><?= $presences['Absent'] ?></strong>
        — taux de présence : <strong><?= $tauxPresence ?>%</strong></p>
      <?php endif; ?>
    </div>

    <div class="panel">
      <h3>Rapport de stage</h3>
      <?php if ($rapport): ?>
        <p>Déposé le <?= d_($rapport['date_depot']) ?> : <strong><?= e_(basename($rapport['fichier'])) ?></strong>
        <?= !empty($rapport['statut']) ? ' — statut : ' . e_($rapport['statut']) : '' ?></p>
        <?php if (!empty($rapport['commentaire_encadrant'])): ?><p>Commentaire de l'encadrant : <?= e_($rapport['commentaire_encadrant']) ?></p><?php endif; ?>
      <?php else: ?><p class="text-muted">Aucun rapport déposé.</p><?php endif; ?>
    </div>

    <div class="panel">
      <h3>Évaluation de l'encadrant</h3>
      <?php if ($eval): ?>
      <table class="simple">
        <tr><td>Note technique</td><td><?= $eval['note_technique'] !== null ? e_(number_format((float)$eval['note_technique'], 2)) . '/20' : '—' ?></td></tr>
        <tr><td>Note comportement</td><td><?= $eval['note_comportement'] !== null ? e_(number_format((float)$eval['note_comportement'], 2)) . '/20' : '—' ?></td></tr>
        <tr><td>Note rapport</td><td><?= $eval['note_rapport'] !== null ? e_(number_format((float)$eval['note_rapport'], 2)) . '/20' : '—' ?></td></tr>
        <tr><td><strong>Note globale</strong></td><td><strong><?= $eval['note_globale'] !== null ? e_(number_format((float)$eval['note_globale'], 2)) . '/20' : '—' ?></strong></td></tr>
      </table>
      <?php if (!empty($eval['commentaire'])): ?><p style="margin-top:10px">Commentaire : <?= e_($eval['commentaire']) ?></p><?php endif; ?>
      <?php else: ?><p class="text-muted">Pas encore évalué par l'encadrant.</p><?php endif; ?>
    </div>
  </main>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
