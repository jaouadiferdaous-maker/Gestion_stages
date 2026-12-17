<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);

$q = trim($_GET["q"] ?? "");

$sql = "
  SELECT
    st.id,
    st.type_stage,
    st.date_debut,
    st.date_fin,
    st.statut,
    st.archived,
    sg.nom AS stag_nom,
    sg.prenom AS stag_prenom,
    e.nom AS enc_nom,
    e.prenom AS enc_prenom
  FROM stages st
  INNER JOIN stagiaires sg ON sg.id = st.stagiaire_id
  LEFT JOIN encadrants e ON e.id = st.encadrant_id
  WHERE st.archived = 1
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
  $params = [$like, $like, $like, $like, $like];
}

$sql .= " ORDER BY st.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stages = $stmt->fetchAll();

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
  <title>Archives des stages</title>
</head>
<body>
  <div class="box box-wide">

    <div class="page-header">
      <div>
        <h2><i class="fas fa-box-archive text-secondary me-2"></i>Archives des stages</h2>
        <p><?= count($stages) ?> stage(s) archivé(s).</p>
      </div>

      <div class="toolbar">
        <form method="GET" class="d-flex gap-2">
          <input type="text" name="q" placeholder="Rechercher (stagiaire, encadrant, statut...)" value="<?= htmlspecialchars($q) ?>">
          <button type="submit" class="btn btn-dark"><i class="fas fa-search"></i></button>
        </form>
        <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/stages_list.php"><i class="fas fa-arrow-left"></i> Stages</a>
        <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/accueil.php"><i class="fas fa-home"></i> Accueil</a>
      </div>
    </div>

    <?php if (!$stages): ?>
      <div class="empty-state">
        <i class="fas fa-box-open"></i>
        Aucun stage archivé.
      </div>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Stagiaire</th>
          <th>Type</th>
          <th>Encadrant</th>
          <th>Période</th>
          <th>Statut</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($stages as $st):
          $nomComplet = trim(($st["stag_nom"] ?? "")." ".($st["stag_prenom"] ?? ""));
          $initiales = mb_strtoupper(mb_substr($st["stag_prenom"] ?? "?", 0, 1) . mb_substr($st["stag_nom"] ?? "", 0, 1));
          $enc = trim(($st["enc_nom"] ?? "")." ".($st["enc_prenom"] ?? ""));
          $typeLabel = $typeLabels[$st["type_stage"] ?? ""] ?? ($st["type_stage"] ?? "—");
        ?>
          <tr>
            <td>
              <div class="nom-cell">
                <div class="avatar"><?= htmlspecialchars($initiales) ?></div>
                <div class="fw-semibold"><?= htmlspecialchars($nomComplet) ?></div>
              </div>
            </td>
            <td><span class="type-pill"><?= htmlspecialchars($typeLabel) ?></span></td>
            <td><?= $enc !== "" ? htmlspecialchars($enc) : '<span class="text-muted">Aucun</span>' ?></td>
            <td>
              <?= $st["date_debut"] ? htmlspecialchars(date('d/m/Y', strtotime($st["date_debut"]))) : '—' ?>
              →
              <?= $st["date_fin"] ? htmlspecialchars(date('d/m/Y', strtotime($st["date_fin"]))) : '—' ?>
            </td>
            <td><span class="status-pill"><?= htmlspecialchars(str_replace('_',' ',$st["statut"] ?? "")) ?></span></td>
            <td>
              <a class="btn btn-primary btn-sm"
                 href="<?= BASE_URL ?>/admin/stage_archive.php?id=<?= (int)$st["id"] ?>&to=0&show=archived&csrf=<?= csrf_token() ?>"
                 onclick="return confirm('Désarchiver ce stage ?');">
                 <i class="fas fa-box-open"></i> Désarchiver
              </a>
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