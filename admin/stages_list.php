<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);

$q = trim($_GET["q"] ?? "");

$sql = "
  SELECT
    st.id AS stage_id,
    st.type_stage,
    st.date_debut,
    st.date_fin,
    st.statut,
    st.archived,

    sg.id AS stagiaire_id,
    sg.nom AS stag_nom,
    sg.prenom AS stag_prenom,

    e.id AS encadrant_id,
    e.nom AS enc_nom,
    e.prenom AS enc_prenom
  FROM stages st
  INNER JOIN stagiaires sg ON sg.id = st.stagiaire_id
  LEFT JOIN encadrants e ON e.id = st.encadrant_id
  WHERE st.archived = 0
";

$params = [];

if ($q !== "") {
  $sql .= " AND (
    sg.nom LIKE ? OR sg.prenom LIKE ?
    OR st.type_stage LIKE ?
    OR st.statut LIKE ?
    OR CONCAT(IFNULL(e.nom,''),' ',IFNULL(e.prenom,'')) LIKE ?
  )";
  $like = "%$q%";
  $params = [$like,$like,$like,$like,$like];
}

$sql .= " ORDER BY st.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stages = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Compteurs pour les chips
$countEnCours = 0;
$countTermine = 0;
$countSansEncadrant = 0;
foreach ($stages as $st) {
    if ($st['statut'] === 'En_cours') $countEnCours++;
    if ($st['statut'] === 'Termine') $countTermine++;
    if (empty($st['encadrant_id'])) $countSansEncadrant++;
}

$typeLabels = [
    "Stage d'Initiation"        => "Initiation",
    "Stage de Perfectionnement" => "Perfectionnement",
    "PFE"                       => "PFE",
];
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Liste des stages</title>
</head>
<body>

<div class="box box-wide">

  <div class="page-header">
    <div>
      <h2><i class="fas fa-briefcase text-primary me-2"></i>Liste des stages</h2>
      <p>Tous les stages actifs (non archivés).</p>
    </div>

    <div class="toolbar">
      <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" placeholder="Recherche (stagiaire, encadrant, statut...)" value="<?= htmlspecialchars($q) ?>">
        <button type="submit" class="btn btn-dark"><i class="fas fa-search"></i></button>
      </form>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/stage_add.php"><i class="fas fa-plus"></i> Ajouter stage</a>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/archive.php"><i class="fas fa-box-archive"></i> Archives</a>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/accueil.php"><i class="fas fa-home"></i> Accueil</a>
    </div>
  </div>

  <div class="stat-strip">
    <div class="stat-chip"><i class="fas fa-briefcase"></i> <b><?= count($stages) ?></b> stage(s)</div>
    <div class="stat-chip blue"><i class="fas fa-hourglass-half"></i> <b><?= $countEnCours ?></b> en cours</div>
    <div class="stat-chip green"><i class="fas fa-circle-check"></i> <b><?= $countTermine ?></b> terminé(s)</div>
    <?php if ($countSansEncadrant > 0): ?>
      <div class="stat-chip warn"><i class="fas fa-triangle-exclamation"></i> <b><?= $countSansEncadrant ?></b> sans encadrant</div>
    <?php endif; ?>
  </div>

  <?php if (!$stages): ?>
    <div class="empty-state">
      <i class="fas fa-briefcase"></i>
      Aucun stage trouvé.
    </div>
  <?php else: ?>
  <div class="table-responsive">
  <table class="table align-middle">
    <thead>
      <tr>
        <th style="width:50px;">N°</th>
        <th>Stagiaire</th>
        <th>Type</th>
        <th>Encadrant</th>
        <th>Période</th>
        <th>Statut</th>
        <th>Actions</th>
      </tr>
    </thead>
    <tbody>
      <?php $i = 1; foreach ($stages as $st):
        $n = $i++;
        $nomComplet = trim(($st["stag_nom"] ?? "")." ".($st["stag_prenom"] ?? ""));
        $initiales = mb_strtoupper(mb_substr($st["stag_prenom"] ?? "?", 0, 1) . mb_substr($st["stag_nom"] ?? "", 0, 1));
        $enc = trim(($st["enc_nom"] ?? "")." ".($st["enc_prenom"] ?? ""));
        $stCls = $st["statut"] === "En_cours" ? "st-en_cours" : "st-termine";
        $typeLabel = $typeLabels[$st["type_stage"] ?? ""] ?? ($st["type_stage"] ?? "—");
      ?>
        <tr>
          <td><span class="type-pill"><?= $n ?></span></td>

          <td>
            <div class="nom-cell">
              <div class="avatar"><?= htmlspecialchars($initiales) ?></div>
              <div class="fw-semibold"><?= htmlspecialchars($nomComplet) ?></div>
            </div>
          </td>

          <td><span class="type-pill"><?= htmlspecialchars($typeLabel) ?></span></td>

          <td>
            <?php if ($enc !== ""): ?>
              <span class="enc-name"><?= htmlspecialchars($enc) ?></span>
            <?php else: ?>
              <span class="enc-missing"><i class="fas fa-triangle-exclamation"></i> Aucun</span>
            <?php endif; ?>
          </td>

          <td>
            <?= $st["date_debut"] ? htmlspecialchars(date('d/m/Y', strtotime($st["date_debut"]))) : '—' ?>
            →
            <?= $st["date_fin"] ? htmlspecialchars(date('d/m/Y', strtotime($st["date_fin"]))) : '—' ?>
          </td>

          <td>
            <span class="status-pill <?= $stCls ?>"><?= htmlspecialchars(str_replace('_', ' ', $st["statut"] ?? "—")) ?></span>
          </td>

          <td>
            <div class="actions">
              <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/stage_details.php?id=<?= (int)$st["stage_id"] ?>&n=<?= $n ?>">
                <i class="fas fa-eye"></i>
              </a>
              <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/stage_edit.php?id=<?= (int)$st["stage_id"] ?>&n=<?= $n ?>">
                <i class="fas fa-pen"></i>
              </a>
              <a class="btn btn-secondary"
                 href="<?= BASE_URL ?>/admin/stage_archive.php?id=<?= (int)$st["stage_id"] ?>&to=1&show=active&csrf=<?= csrf_token() ?>"
                 onclick="return confirm('Archiver ce stage ?');">
                <i class="fas fa-box-archive"></i>
              </a>
              <a class="btn btn-danger"
                 href="<?= BASE_URL ?>/admin/stage_delete.php?id=<?= (int)$st["stage_id"] ?>&csrf=<?= csrf_token() ?>"
                 onclick="return confirm('Supprimer définitivement ce stage ?');">
                <i class="fas fa-trash"></i>
              </a>
            </div>
          </td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>
  </div>
  <?php endif; ?>

</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>