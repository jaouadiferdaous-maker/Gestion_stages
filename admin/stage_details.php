<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);

$id  = (int)($_GET["id"] ?? 0);
$num = (int)($_GET["n"] ?? 0);

if ($id <= 0) {
  header("Location: " . BASE_URL . "/admin/stages_list.php");
  exit;
}

$stmt = $pdo->prepare("
  SELECT
    st.id AS stage_id,
    st.type_stage,
    st.date_debut,
    st.date_fin,
    st.statut,
    st.archived,

    st.sujet,
    st.technologies,
    st.duree,
    st.niveau,

    rp.fichier AS rapport,
    rp.date_depot AS rapport_date,

    sg.id AS stagiaire_id,
    sg.nom AS stag_nom,
    sg.prenom AS stag_prenom,
    sg.cin AS stag_cin,

    e.nom AS enc_nom,
    e.prenom AS enc_prenom
  FROM stages st
  INNER JOIN stagiaires sg ON sg.id = st.stagiaire_id
  LEFT JOIN encadrants e ON e.id = st.encadrant_id
  LEFT JOIN rapports rp ON rp.stage_id = st.id
  WHERE st.id = ?
  LIMIT 1
");
$stmt->execute([$id]);
$stage = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$stage) {
  header("Location: " . BASE_URL . "/admin/stages_list.php?msg=not_found");
  exit;
}

$stagiaire = trim(($stage["stag_nom"] ?? "") . " " . ($stage["stag_prenom"] ?? ""));
$encadrant = trim(($stage["enc_nom"] ?? "") . " " . ($stage["enc_prenom"] ?? ""));

$UPLOAD_DIR = __DIR__ . "/../uploads/rapports/";
$UPLOAD_URL = BASE_URL . "/uploads/rapports/";

$rapportFile   = basename((string)($stage["rapport"] ?? ""));
$rapportFsPath = $UPLOAD_DIR . $rapportFile;
$rapportUrl    = $UPLOAD_URL . rawurlencode($rapportFile);

$rapportExists = ($rapportFile !== "" && is_file($rapportFsPath));
$stCls = $stage["statut"] === "En_cours" ? "st-en_cours" : "st-termine";
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Détails du stage</title>
</head>
<body>

<div class="box box-medium">
  <div class="page-header">
    <div>
      <h2>
        <i class="fas fa-briefcase text-primary me-2"></i>Détails du stage
        <span class="type-pill"><?= $num > 0 ? 'N°'.$num : '#'.(int)$stage["stage_id"] ?></span>
      </h2>
      <div class="sub">
        Stagiaire : <strong><?= htmlspecialchars($stagiaire) ?></strong>
        <?php if (!empty($stage["stag_cin"])): ?>
          (CIN : <?= htmlspecialchars($stage["stag_cin"]) ?>)
        <?php endif; ?>
      </div>
    </div>

    <div class="d-flex gap-2 flex-wrap">
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/stages_list.php"><i class="fas fa-arrow-left"></i> Retour</a>
      <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/stage_edit.php?id=<?= (int)$stage["stage_id"] ?>&n=<?= $num ?>"><i class="fas fa-pen"></i> Modifier</a>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/details_stagiaire.php?id=<?= (int)$stage["stagiaire_id"] ?>"><i class="fas fa-id-card"></i> Fiche stagiaire</a>
    </div>
  </div>

  <div class="grid">

    <div class="card">
      <h3><i class="fas fa-info-circle"></i> Informations Stage</h3>
      <dl class="kv">
        <dt>Type</dt><dd><span class="type-pill"><?= htmlspecialchars($stage["type_stage"] ?? "—") ?></span></dd>
        <dt>Encadrant</dt>
        <dd><?= $encadrant !== "" ? htmlspecialchars($encadrant) : '<span class="empty">Aucun</span>' ?></dd>
        <dt>Période</dt>
        <dd>
          <?= $stage["date_debut"] ? htmlspecialchars(date('d/m/Y', strtotime($stage["date_debut"]))) : '—' ?>
          →
          <?= $stage["date_fin"] ? htmlspecialchars(date('d/m/Y', strtotime($stage["date_fin"]))) : '—' ?>
        </dd>
        <dt>Statut</dt>
        <dd><span class="status-pill <?= $stCls ?>"><?= htmlspecialchars(str_replace('_',' ',$stage["statut"] ?? "—")) ?></span></dd>
        <dt>Archivé</dt>
        <dd><?= ((int)($stage["archived"] ?? 0) === 1) ? "Oui" : "Non" ?></dd>
      </dl>
    </div>

    <div class="card">
      <h3><i class="fas fa-file-lines"></i> Fiche de stage</h3>
      <dl class="kv">
        <dt>Sujet</dt><dd><?= htmlspecialchars($stage["sujet"] ?? "—") ?: '<span class="empty">—</span>' ?></dd>
        <dt>Technologies</dt><dd><?= htmlspecialchars($stage["technologies"] ?? "") ?: '<span class="empty">—</span>' ?></dd>
        <dt>Durée</dt><dd><?= htmlspecialchars($stage["duree"] ?? "") ?: '<span class="empty">—</span>' ?></dd>
        <dt>Niveau</dt><dd><?= htmlspecialchars($stage["niveau"] ?? "") ?: '<span class="empty">—</span>' ?></dd>
      </dl>

      <hr>

      <div class="fw-semibold mb-1">Rapport</div>
      <?php if ($rapportExists): ?>
        <div class="rapport-box">
          <i class="fas fa-file-pdf text-danger"></i> <?= htmlspecialchars($rapportFile) ?>
          <?php if (!empty($stage["rapport_date"])): ?>
            <div class="text-muted">Déposé le <?= htmlspecialchars($stage["rapport_date"]) ?></div>
          <?php endif; ?>
          <div class="mt-2 d-flex gap-2">
            <a class="btn btn-secondary btn-sm" href="<?= htmlspecialchars($rapportUrl) ?>" target="_blank"><i class="fas fa-eye"></i></a>
            <a class="btn btn-secondary btn-sm" href="<?= htmlspecialchars($rapportUrl) ?>" download><i class="fas fa-download"></i></a>
          </div>
        </div>
      <?php elseif ($rapportFile !== ""): ?>
        <div class="warn-box"><i class="fas fa-triangle-exclamation"></i> Rapport enregistré en base mais fichier introuvable sur le serveur (<?= htmlspecialchars($rapportFile) ?>).</div>
      <?php else: ?>
        <span class="empty">Aucun rapport déposé.</span>
      <?php endif; ?>
    </div>

  </div>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>