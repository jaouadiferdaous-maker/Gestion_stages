<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$err = "";

$stagiaires = $pdo->query("
  SELECT id, nom, prenom
  FROM stagiaires
  WHERE archived = 0
  ORDER BY nom, prenom
")->fetchAll(PDO::FETCH_ASSOC);

$encadrants = $pdo->query("
  SELECT id, nom, prenom
  FROM encadrants
  ORDER BY nom, prenom
")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  $stagiaire_id = $_POST["stagiaire_id"] ?? null;
  $type_stage   = $_POST["type_stage"] ?? "";
  $date_debut   = $_POST["date_debut"] ?? null;
  $date_fin     = $_POST["date_fin"] ?? null;
  $statut       = $_POST["statut"] ?? "En_cours";
  $encadrant_id = $_POST["encadrant_id"] ?? null;

  $sujet        = trim($_POST["sujet"] ?? "");
  $titre        = trim($_POST["titre"] ?? "");
  $technologies = trim($_POST["technologies"] ?? "");
  $duree        = trim($_POST["duree"] ?? "");
  $niveau       = trim($_POST["niveau"] ?? "");

  if (!$stagiaire_id) {
    $err = "Stagiaire obligatoire.";
  } elseif ($type_stage === "" || !$date_debut || !$date_fin) {
    $err = "Type de stage et dates sont obligatoires.";
  } elseif ($date_fin < $date_debut) {
    $err = "La date de fin doit être après la date de début.";
  } elseif (!in_array($statut, ["En_cours","Termine"], true)) {
    $err = "Statut invalide.";
  } elseif ($statut === "En_cours" && ($encadrant_id === null || $encadrant_id === "")) {
    $err = "Un stage En_cours doit avoir un encadrant.";
  }

  if ($err === "") {
    try {
      $stmt = $pdo->prepare("
        INSERT INTO stages
        (stagiaire_id, encadrant_id, type_stage, date_debut, date_fin, statut, sujet, titre, technologies, duree, niveau)
        VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)
      ");
      $stmt->execute([
        $stagiaire_id,
        ($encadrant_id === "" ? null : $encadrant_id),
        $type_stage,
        $date_debut,
        $date_fin,
        $statut,
        $sujet ?: null,
        $titre ?: null,
        $technologies ?: null,
        $duree ?: null,
        $niveau ?: null
      ]);

      header("Location: " . BASE_URL . "/admin/stages_list.php?msg=added");
      exit;

    } catch (PDOException $e) {
      if ($e->getCode() === "45000" || $e->getCode() === "23000") {
        $err = $e->getMessage();
      } else {
        $err = "Erreur lors de l'ajout du stage.";
      }
    }
  }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Ajouter un stage</title>
</head>
<body>

<div class="box box-medium">
  <div class="page-header">
    <h2><i class="fas fa-plus-circle text-primary me-2"></i>Ajouter un stage</h2>
    <a href="<?= BASE_URL ?>/admin/stages_list.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Retour</a>
  </div>

  <?php if ($err): ?>
    <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
  <?php endif; ?>

  <form method="POST">
<?= csrf_field() ?>

    <div class="section-title">Affectation</div>

    <label>Stagiaire *</label>
    <select name="stagiaire_id" class="form-select" required>
      <option value="">-- Choisir --</option>
      <?php foreach ($stagiaires as $s): ?>
        <option value="<?= (int)$s["id"] ?>" <?= (($_POST["stagiaire_id"] ?? "") == $s["id"] ? "selected" : "") ?>>
          <?= htmlspecialchars($s["nom"] . " " . $s["prenom"]) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <label>Encadrant</label>
    <select name="encadrant_id" class="form-select">
      <option value="">-- Aucun --</option>
      <?php foreach ($encadrants as $e): ?>
        <option value="<?= (int)$e["id"] ?>" <?= (($_POST["encadrant_id"] ?? "") == $e["id"] ? "selected" : "") ?>>
          <?= htmlspecialchars($e["nom"] . " " . $e["prenom"]) ?>
        </option>
      <?php endforeach; ?>
    </select>
    <div class="hint"><i class="fas fa-circle-info"></i> Obligatoire si le statut est « En_cours ».</div>

    <div class="section-title">Détails du stage</div>

    <label>Type de stage *</label>
    <select name="type_stage" class="form-select" required>
      <?php foreach (["Stage d'Initiation","Stage de Perfectionnement","PFE"] as $t): ?>
        <option value="<?= htmlspecialchars($t) ?>" <?= (($_POST["type_stage"] ?? "") === $t ? "selected" : "") ?>>
          <?= htmlspecialchars($t) ?>
        </option>
      <?php endforeach; ?>
    </select>

    <div class="row-2">
      <div>
        <label>Date début *</label>
        <input type="date" name="date_debut" class="form-control" required value="<?= htmlspecialchars($_POST["date_debut"] ?? "") ?>">
      </div>
      <div>
        <label>Date fin *</label>
        <input type="date" name="date_fin" class="form-control" required value="<?= htmlspecialchars($_POST["date_fin"] ?? "") ?>">
      </div>
    </div>

    <label>Statut *</label>
    <select name="statut" class="form-select" required>
      <option value="En_cours" <?= (($_POST["statut"] ?? "") === "En_cours") ? "selected" : "" ?>>En cours</option>
      <option value="Termine" <?= (($_POST["statut"] ?? "") === "Termine") ? "selected" : "" ?>>Terminé</option>
    </select>

    <div class="section-title">Fiche de stage (facultatif)</div>

    <label>Sujet</label>
    <input type="text" name="sujet" class="form-control" value="<?= htmlspecialchars($_POST["sujet"] ?? "") ?>">

    <label>Titre</label>
    <input type="text" name="titre" class="form-control" value="<?= htmlspecialchars($_POST["titre"] ?? "") ?>">

    <div class="row-2">
      <div>
        <label>Technologies</label>
        <input type="text" name="technologies" class="form-control" value="<?= htmlspecialchars($_POST["technologies"] ?? "") ?>">
      </div>
      <div>
        <label>Durée</label>
        <input type="text" name="duree" class="form-control" value="<?= htmlspecialchars($_POST["duree"] ?? "") ?>">
      </div>
    </div>

    <label>Niveau</label>
    <input type="text" name="niveau" class="form-control" value="<?= htmlspecialchars($_POST["niveau"] ?? "") ?>">

    <button type="submit" class="btn btn-primary w-100 mt-4"><i class="fas fa-check"></i> Ajouter le stage</button>
  </form>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>