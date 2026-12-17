<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$id = (int)($_GET["id"] ?? 0);
$n  = (int)($_GET["n"] ?? 0);

if ($id <= 0) {
  header("Location: " . BASE_URL . "/admin/stages_list.php?msg=invalid_id");
  exit;
}

$encadrants = $pdo->query("
  SELECT id, nom, prenom
  FROM encadrants
  ORDER BY nom, prenom
")->fetchAll(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
  SELECT
    st.*,
    sg.nom AS stag_nom,
    sg.prenom AS stag_prenom,
    rp.fichier AS rapport_file
  FROM stages st
  INNER JOIN stagiaires sg ON sg.id = st.stagiaire_id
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

$err = "";

$UPLOAD_DIR = __DIR__ . "/../uploads/rapports/";
$UPLOAD_URL = BASE_URL . "/uploads/rapports/";

function safeFilename(string $name): string {
  $name = preg_replace('/[^a-zA-Z0-9._-]/', '_', $name);
  return trim($name, '_');
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  $type_stage   = trim($_POST["type_stage"] ?? "");
  $date_debut   = $_POST["date_debut"] ?? "";
  $date_fin     = $_POST["date_fin"] ?? "";
  $statut       = trim($_POST["statut"] ?? "En_cours");
  $encadrant_id = $_POST["encadrant_id"] ?? null;

  $sujet        = trim($_POST["sujet"] ?? "");
  $titre        = trim($_POST["titre"] ?? "");
  $technologies = trim($_POST["technologies"] ?? "");
  $duree        = trim($_POST["duree"] ?? "");
  $niveau       = trim($_POST["niveau"] ?? "");

  $encadrant_id = ($encadrant_id === "" || $encadrant_id === null) ? null : (int)$encadrant_id;

  $validTypes = ["Stage d'Initiation","Stage de Perfectionnement","PFE"];
  if ($type_stage === "" || !in_array($type_stage, $validTypes, true)) {
    $err = "Type de stage invalide.";
  } elseif (!$date_debut || !$date_fin) {
    $err = "Dates obligatoires.";
  } elseif ($date_fin < $date_debut) {
    $err = "La date de fin doit être après la date de début.";
  } elseif (!in_array($statut, ["En_cours","Termine"], true)) {
    $err = "Statut invalide.";
  } elseif ($statut === "En_cours" && $encadrant_id === null) {
    $err = "Si le stage est En_cours, il faut choisir un encadrant.";
  }

  if ($err === "") {
    try {
      $pdo->beginTransaction();
      $upd = $pdo->prepare("
        UPDATE stages
        SET
          type_stage   = ?,
          date_debut   = ?,
          date_fin     = ?,
          statut       = ?,
          encadrant_id = ?,
          sujet        = ?,
          titre        = ?,
          technologies = ?,
          duree        = ?,
          niveau       = ?
        WHERE id = ?
        LIMIT 1
      ");
      $upd->execute([
        $type_stage,
        $date_debut,
        $date_fin,
        $statut,
        $encadrant_id,
        ($sujet === "" ? null : $sujet),
        ($titre === "" ? null : $titre),
        ($technologies === "" ? null : $technologies),
        ($duree === "" ? null : $duree),
        ($niveau === "" ? null : $niveau),
        $id
      ]);

      if (isset($_FILES["rapport"]) && $_FILES["rapport"]["error"] === UPLOAD_ERR_OK) {

        $file = $_FILES["rapport"];
        $maxSize = 10 * 1024 * 1024; // 10MB

        $allowedExtensions = ['pdf','doc','docx','ppt','pptx','jpg','jpeg','png'];

        $allowedMimeTypes = [
            'application/pdf',
            'application/msword',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.ms-powerpoint',
            'application/vnd.openxmlformats-officedocument.presentationml.presentation',
            'image/jpeg',
            'image/png'
        ];

        $ext  = strtolower(pathinfo($file["name"], PATHINFO_EXTENSION));
        $mime = mime_content_type($file["tmp_name"]);

        if ($file["size"] > $maxSize) {
            throw new Exception("Fichier trop volumineux (max 10MB).");
        }
        if (!in_array($ext, $allowedExtensions)) {
            throw new Exception("Extension non autorisée.");
        }
        if (!in_array($mime, $allowedMimeTypes)) {
            throw new Exception("Type de fichier invalide.");
        }

        if (!is_dir($UPLOAD_DIR)) {
            mkdir($UPLOAD_DIR, 0777, true);
        }

        $cleanName = preg_replace('/[^a-zA-Z0-9._-]/', '_', $file["name"]);
        $newName = "stage_" . $id . "_" . time() . "_" . $cleanName;
        $dest = $UPLOAD_DIR . $newName;

        if (!move_uploaded_file($file["tmp_name"], $dest)) {
            throw new Exception("Erreur lors de l'upload du fichier.");
        }

        $old = $pdo->prepare("SELECT fichier FROM rapports WHERE stage_id = ? LIMIT 1");
        $old->execute([$id]);
        $oldFile = (string)$old->fetchColumn();

        if ($oldFile !== "") {

            $oldPath = $UPLOAD_DIR . basename($oldFile);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }

            $pdo->prepare("
                UPDATE rapports
                SET fichier = ?, date_depot = NOW(), stagiaire_id = ?
                WHERE stage_id = ?
            ")->execute([$newName, (int)$stage["stagiaire_id"], $id]);

        } else {

            $pdo->prepare("
                INSERT INTO rapports (stage_id, stagiaire_id, fichier)
                VALUES (?, ?, ?)
            ")->execute([$id, (int)$stage["stagiaire_id"], $newName]);
        }
      }

      // Génération automatique de l'attestation dès que le stage passe
      // à "Termine" (si ce n'est pas déjà fait pour ce stage).
      if ($statut === 'Termine' && ($stage['statut'] ?? null) !== 'Termine') {
          $chkAtt = $pdo->prepare("SELECT id FROM attestations WHERE stage_id = ?");
          $chkAtt->execute([$id]);
          if (!$chkAtt->fetch()) {
              $numero = date('Y') . '-' . str_pad((string)$id, 4, '0', STR_PAD_LEFT);
              $pdo->prepare("
                  INSERT INTO attestations (numero, stage_id, stagiaire_id)
                  VALUES (?, ?, ?)
              ")->execute([$numero, $id, (int)$stage["stagiaire_id"]]);
          }
      }

      $pdo->commit();

      header("Location: " . BASE_URL . "/admin/stage_details.php?id=" . $id . "&n=" . $n . "&msg=updated");
      exit;

    } catch (Exception $e) {
      $pdo->rollBack();
      $err = $e->getMessage() ?: "Erreur lors de la mise à jour.";
    }
  }

  $stage["type_stage"]   = $type_stage;
  $stage["date_debut"]   = $date_debut;
  $stage["date_fin"]     = $date_fin;
  $stage["statut"]       = $statut;
  $stage["encadrant_id"] = $encadrant_id;
  $stage["sujet"]        = $sujet;
  $stage["titre"]        = $titre;
  $stage["technologies"] = $technologies;
  $stage["duree"]        = $duree;
  $stage["niveau"]       = $niveau;
}

$rapportFile = basename((string)($stage["rapport_file"] ?? ""));
$rapportPath = $UPLOAD_DIR . $rapportFile;
$rapportUrl  = $UPLOAD_URL . rawurlencode($rapportFile);
$rapportExists = ($rapportFile !== "" && is_file($rapportPath));

$stagiaireName = trim(($stage["stag_nom"] ?? "") . " " . ($stage["stag_prenom"] ?? ""));
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Modifier le stage</title>
</head>
<body>

<div class="box box-medium">
  <div class="page-header">
    <h2><i class="fas fa-pen text-primary me-2"></i>Modifier le stage</h2>
    <a href="<?= BASE_URL ?>/admin/stage_details.php?id=<?= $id ?>&n=<?= $n ?>" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Retour</a>
  </div>
  <div class="sub">Stagiaire : <strong><?= htmlspecialchars($stagiaireName) ?></strong></div>

  <?php if ($err): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
  <?php endif; ?>

  <form method="POST" enctype="multipart/form-data">
<?= csrf_field() ?>

    <div class="section-title">Affectation</div>

    <label>Encadrant</label>
    <select name="encadrant_id" class="form-select">
      <option value="">-- Aucun --</option>
      <?php foreach ($encadrants as $e): ?>
        <?php
          $eid = (int)$e["id"];
          $selected = ((string)($stage["encadrant_id"] ?? "") !== "" && (int)$stage["encadrant_id"] === $eid) ? "selected" : "";
        ?>
        <option value="<?= $eid ?>" <?= $selected ?>>
          <?= htmlspecialchars($e["nom"] . " " . $e["prenom"]) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <div class="hint"><i class="fas fa-circle-info"></i> Obligatoire si le statut est « En_cours ».</div>

    <div class="section-title">Détails du stage</div>

    <label>Type de stage *</label>
    <select name="type_stage" class="form-select" required>
      <?php
        $opts = ["Stage d'Initiation","Stage de Perfectionnement","PFE"];
        $sel = (string)($stage["type_stage"] ?? "");
        foreach ($opts as $o) {
          $s = ($sel === $o) ? "selected" : "";
          echo "<option value=\"".htmlspecialchars($o)."\" $s>".htmlspecialchars($o)."</option>";
        }
      ?>
    </select>

    <div class="row-2">
      <div>
        <label>Date début *</label>
        <input type="date" name="date_debut" class="form-control" required value="<?= htmlspecialchars((string)($stage["date_debut"] ?? "")) ?>">
      </div>
      <div>
        <label>Date fin *</label>
        <input type="date" name="date_fin" class="form-control" required value="<?= htmlspecialchars((string)($stage["date_fin"] ?? "")) ?>">
      </div>
    </div>

    <label>Statut *</label>
    <select name="statut" class="form-select" required>
      <option value="En_cours" <?= (($stage["statut"] ?? "") === "En_cours") ? "selected" : "" ?>>En cours</option>
      <option value="Termine"  <?= (($stage["statut"] ?? "") === "Termine")  ? "selected" : "" ?>>Terminé</option>
    </select>

    <div class="section-title">Fiche de stage</div>

    <label>Sujet</label>
    <input type="text" name="sujet" class="form-control" value="<?= htmlspecialchars((string)($stage["sujet"] ?? "")) ?>">

    <label>Titre</label>
    <input type="text" name="titre" class="form-control" value="<?= htmlspecialchars((string)($stage["titre"] ?? "")) ?>">

    <div class="row-2">
      <div>
        <label>Technologies</label>
        <input type="text" name="technologies" class="form-control" value="<?= htmlspecialchars((string)($stage["technologies"] ?? "")) ?>">
      </div>
      <div>
        <label>Durée</label>
        <input type="text" name="duree" class="form-control" value="<?= htmlspecialchars((string)($stage["duree"] ?? "")) ?>">
      </div>
    </div>

    <label>Niveau</label>
    <input type="text" name="niveau" class="form-control" value="<?= htmlspecialchars((string)($stage["niveau"] ?? "")) ?>">

    <div class="section-title">Rapport de stage</div>

    <input type="file" name="rapport" class="form-control" accept=".pdf,.doc,.docx,.ppt,.pptx,.jpg,.jpeg,.png">

    <?php if ($rapportExists): ?>
      <div class="rapport-box">
        Rapport actuel : <strong><?= htmlspecialchars($rapportFile) ?></strong><br>
        <a class="btn btn-secondary mt-2" href="<?= htmlspecialchars($rapportUrl) ?>" target="_blank"><i class="fas fa-eye"></i> Ouvrir</a>
        <a class="btn btn-secondary mt-2" href="<?= htmlspecialchars($rapportUrl) ?>" download><i class="fas fa-download"></i> Télécharger</a>
      </div>
    <?php else: ?>
      <div class="hint">Aucun rapport pour ce stage.</div>
    <?php endif; ?>

    <button type="submit" class="btn btn-primary w-100 mt-4"><i class="fas fa-check"></i> Enregistrer</button>
  </form>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>