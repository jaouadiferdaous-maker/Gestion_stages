<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
checkRole(['admin', 'rh']);
require_once "../includes/connexion.php";

$q = trim($_GET["q"] ?? "");
$sql = "
  SELECT
    r.id AS rapport_id,
    r.fichier,
    r.date_depot,

    st.id AS stage_id,
    st.type_stage,
    st.date_debut,
    st.date_fin,
    st.statut
  FROM rapports r
  INNER JOIN stages st ON st.id = r.stage_id
";

$params = [];

if ($q !== "") {
  $sql .= " WHERE (
    st.type_stage LIKE ?
    OR st.statut LIKE ?
    OR r.fichier LIKE ?
  )";
  $like = "%$q%";
  $params = [$like, $like, $like];
}

$sql .= " ORDER BY r.date_depot DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

function safeFile($name) { return basename((string)$name); }

$totalRapports = count($rows);
$manquants = 0;
foreach ($rows as $rr) {
    $f = safeFile($rr["fichier"] ?? "");
    if ($f === "" || !is_file(__DIR__ . "/../uploads/rapports/" . $f)) {
        $manquants++;
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dépôt des rapports</title>
</head>
<body>

<div class="box box-wide">
  <div class="page-header">
    <div>
      <h2><i class="fas fa-folder-open text-primary me-2"></i>Dépôt des rapports</h2>
      <p>Rapports de stage déposés par les stagiaires, tous stages confondus.</p>
    </div>

    <div class="toolbar">
      <form method="GET" class="d-flex gap-2">
        <input type="text" name="q" placeholder="Recherche (stage, fichier...)" value="<?= htmlspecialchars($q) ?>">
        <button type="submit" class="btn btn-dark"><i class="fas fa-search"></i></button>
      </form>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/accueil.php"><i class="fas fa-home"></i> Accueil</a>
    </div>
  </div>

  <div class="stat-strip">
    <div class="stat-chip"><i class="fas fa-file-lines"></i> <b><?= $totalRapports ?></b> rapport(s)</div>
    <?php if ($manquants > 0): ?>
      <div class="stat-chip warn"><i class="fas fa-triangle-exclamation"></i> <b><?= $manquants ?></b> fichier(s) introuvable(s) sur le disque</div>
    <?php endif; ?>
  </div>

  <?php if (!$rows): ?>
    <div class="empty-state">
      <i class="fas fa-folder-open"></i>
      Aucun rapport trouvé.
    </div>
  <?php else: ?>
  <div class="table-responsive">
  <table class="table align-middle">
    <thead>
      <tr>
        <th style="width:50px;">N°</th>
        <th>Stage</th>
        <th>Période</th>
        <th>Statut</th>
        <th>Rapport</th>
        <th>Actions</th>
      </tr>
    </thead>

    <tbody>
      <?php $i = 1; foreach ($rows as $r): ?>
        <?php
          $file = safeFile($r["fichier"] ?? "");
          $fsPath = __DIR__ . "/../uploads/rapports/" . $file;
          $urlPath = BASE_URL . "/uploads/rapports/" . rawurlencode($file);
          $exists = ($file !== "" && is_file($fsPath));
          $stCls = $r['statut'] === 'En_cours' ? 'st-en_cours' : 'st-termine';
        ?>
        <tr>
          <td><span class="badge-num"><?= $i++ ?></span></td>

          <td>
            <div class="stage-id">#<?= (int)$r["stage_id"] ?></div>
            <div class="stage-type"><?= htmlspecialchars($r["type_stage"] ?? "—") ?></div>
          </td>

          <td>
            <div><strong>Début :</strong> <?= htmlspecialchars($r["date_debut"] ?? "—") ?></div>
            <div><strong>Fin :</strong> <?= htmlspecialchars($r["date_fin"] ?? "—") ?></div>
          </td>

          <td>
            <span class="status-pill <?= $stCls ?>"><?= htmlspecialchars(str_replace('_', ' ', $r["statut"] ?? "—")) ?></span>
          </td>

          <td>
            <?php if ($exists): ?>
              <i class="fas fa-file-pdf text-danger"></i>
              <span class="fileName" title="<?= htmlspecialchars($file) ?>"><?= htmlspecialchars($file) ?></span>
            <?php else: ?>
              <span class="missing-tag"><i class="fas fa-triangle-exclamation"></i> Fichier introuvable</span>
            <?php endif; ?>

            <?php if (!empty($r["date_depot"])): ?>
              <div class="muted">Déposé le <?= htmlspecialchars($r["date_depot"]) ?></div>
            <?php endif; ?>
          </td>

          <td>
            <div class="actions">
              <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/stage_details.php?id=<?= (int)$r["stage_id"] ?>">Détails</a>

              <?php if ($exists): ?>
                <a class="btn btn-secondary" href="<?= htmlspecialchars($urlPath) ?>" target="_blank"><i class="fas fa-eye"></i></a>
                <a class="btn btn-secondary" href="<?= htmlspecialchars($urlPath) ?>" download><i class="fas fa-download"></i></a>
                <a class="btn btn-danger"
                   href="<?= BASE_URL ?>/admin/stage_delete_rapport.php?id=<?= (int)$r["stage_id"] ?>&csrf=<?= csrf_token() ?>"
                   onclick="return confirm('Supprimer ce rapport ?');">
                   <i class="fas fa-trash"></i>
                </a>
              <?php else: ?>
                <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/stage_edit.php?id=<?= (int)$r["stage_id"] ?>">Re-uploader</a>
              <?php endif; ?>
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