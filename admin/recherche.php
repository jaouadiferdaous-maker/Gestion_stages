<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

$q = trim($_GET['q'] ?? '');
$stagiaires = [];
$stages = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $pdo->prepare("SELECT id, nom, prenom, email, specialite FROM stagiaires
        WHERE archived = 0 AND (nom LIKE ? OR prenom LIKE ? OR email LIKE ? OR cin LIKE ? OR specialite LIKE ?)
        ORDER BY nom, prenom LIMIT 30");
    $stmt->execute([$like, $like, $like, $like, $like]);
    $stagiaires = $stmt->fetchAll();

    $stmt = $pdo->prepare("SELECT st.id, st.type_stage, st.sujet, st.titre, st.statut, st.date_debut, st.date_fin,
            s.nom, s.prenom, e.nom AS enc_nom, e.prenom AS enc_prenom
        FROM stages st
        JOIN stagiaires s ON s.id = st.stagiaire_id
        LEFT JOIN encadrants e ON e.id = st.encadrant_id
        WHERE st.archived = 0 AND (st.sujet LIKE ? OR st.titre LIKE ? OR st.type_stage LIKE ? OR s.nom LIKE ? OR s.prenom LIKE ?)
        ORDER BY st.date_debut DESC LIMIT 30");
    $stmt->execute([$like, $like, $like, $like, $like]);
    $stages = $stmt->fetchAll();
}
function e_($v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
?>
<!DOCTYPE html>
<html lang="fr">
<head>
  <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Recherche — Gestion des Stages</title>
</head>
<body>
<?php $navActiveAdmin = ''; require __DIR__ . '/../includes/admin_sidebar.php'; ?>
<div class="main-wrapper">
  <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>
  <main class="main-content">
    <div class="header"><div>
      <h2>Recherche</h2>
      <p><?= $q === '' ? 'Tapez un nom, une spécialité ou un sujet dans la barre du haut.' : 'Résultats pour « ' . e_($q) . ' »' ?></p>
    </div></div>

    <?php if ($q !== ''): ?>
    <div class="panel">
      <h3>Stagiaires (<?= count($stagiaires) ?>)</h3>
      <?php if (!$stagiaires): ?><p class="text-muted">Aucun stagiaire trouvé.</p><?php else: ?>
      <table class="simple"><thead><tr><th>Stagiaire</th><th>Spécialité</th><th>E-mail</th><th>Action</th></tr></thead><tbody>
      <?php foreach ($stagiaires as $s): ?>
        <tr><td><strong><?= e_($s['nom'] . ' ' . $s['prenom']) ?></strong></td>
        <td><?= e_($s['specialite'] ?: '—') ?></td><td><?= e_($s['email']) ?></td>
        <td><a class="btn" href="<?= ADMIN_URL ?>/details_stagiaire.php?id=<?= (int)$s['id'] ?>">Voir la fiche</a></td></tr>
      <?php endforeach; ?>
      </tbody></table><?php endif; ?>
    </div>

    <div class="panel">
      <h3>Stages (<?= count($stages) ?>)</h3>
      <?php if (!$stages): ?><p class="text-muted">Aucun stage trouvé.</p><?php else: ?>
      <table class="simple"><thead><tr><th>Stagiaire</th><th>Stage</th><th>Encadrant</th><th>Période</th><th>Statut</th><th>Action</th></tr></thead><tbody>
      <?php foreach ($stages as $st): ?>
        <tr><td><strong><?= e_($st['nom'] . ' ' . $st['prenom']) ?></strong></td>
        <td><?= e_($st['titre'] ?: ($st['sujet'] ?: $st['type_stage'])) ?></td>
        <td><?= $st['enc_nom'] ? e_($st['enc_nom'] . ' ' . $st['enc_prenom']) : 'Non affecté' ?></td>
        <td><?= e_(date('d/m/Y', strtotime($st['date_debut']))) ?> → <?= e_(date('d/m/Y', strtotime($st['date_fin']))) ?></td>
        <td><?= $st['statut'] === 'Termine' ? 'Terminé' : 'En cours' ?></td>
        <td><a class="btn" href="<?= ADMIN_URL ?>/bilan.php?stage_id=<?= (int)$st['id'] ?>">Bilan</a></td></tr>
      <?php endforeach; ?>
      </tbody></table><?php endif; ?>
    </div>
    <?php endif; ?>
  </main>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
