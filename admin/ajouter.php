<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
checkRole(['admin', 'rh']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }
require_once "../includes/connexion.php";

$err = "";

// Pré-remplissage depuis une demande acceptée (admin/demande_details.php)
$prefill = [];
$fromDemande = (int)($_GET['from_demande'] ?? 0);
if ($fromDemande > 0 && $_SERVER["REQUEST_METHOD"] !== "POST") {
  $stmtD = $pdo->prepare("SELECT * FROM demandes WHERE id = ? AND statut = 'Acceptée'");
  $stmtD->execute([$fromDemande]);
  if ($d = $stmtD->fetch()) {
    $prefill = [
      'nom' => $d['nom'], 'prenom' => $d['prenom'], 'specialite' => $d['specialite'],
      'email' => $d['email'], 'telephone' => $d['telephone'],
      'etablissement' => $d['etablissement'],
      'date_debut' => $d['date_debut_souhaitee'], 'date_fin' => $d['date_fin_souhaitee'],
    ];
  }
}
$val = fn($k) => htmlspecialchars($_POST[$k] ?? $prefill[$k] ?? "");

// encadrants
$encadrants = $pdo->query("
  SELECT id, nom, prenom
  FROM encadrants
  ORDER BY nom, prenom
")->fetchAll();

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  // stagiaire
  $nom = trim($_POST["nom"] ?? "");
  $prenom = trim($_POST["prenom"] ?? "");
  $cin_input = trim($_POST["cin"] ?? "");
  $cin = ($cin_input === "") ? null : $cin_input;
  $specialite = trim($_POST["specialite"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $telephone = trim($_POST["telephone"] ?? "");
  $etablissement = trim($_POST["etablissement"] ?? "");

  // stage
  $type_stage = $_POST["type_stage"] ?? "";
  $date_debut = $_POST["date_debut"] ?? null;
  $date_fin = $_POST["date_fin"] ?? null;
  $encadrant_id = $_POST["encadrant_id"] ?? null;

  // ✅ statut (manual)
  $statut = $_POST["statut"] ?? "En_cours";
  $allowed_statuts = ["En_cours", "Termine"]; // valeur ENUM en base (sans accent)

  /* VALIDATION */
  if ($nom === "" || $prenom === "") {
    $err = "Nom et prénom sont obligatoires.";
  } elseif ($cin !== null && !preg_match('/^\d{8}$/', $cin)) {
    $err = "CIN invalide (8 chiffres).";
  } elseif ($telephone !== "" && !preg_match('/^\d{8}$/', $telephone)) {
    $err = "Téléphone invalide (8 chiffres).";
  } elseif ($email === "" || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $err = "Email invalide.";
  } elseif ($etablissement === "") {
    $err = "Etablissement obligatoire.";
  } elseif (!in_array($type_stage, ["Stage d'Initiation", "Stage de Perfectionnement", "PFE"], true) || !$date_debut || !$date_fin) {
    $err = "Informations du stage obligatoires.";
  } elseif ($date_fin < $date_debut) {
    $err = "La date de fin doit être après la date de début.";
  } elseif (!in_array($statut, $allowed_statuts, true)) {
    $err = "Statut invalide.";
  } else {
    if ($cin !== null) {
      $check = $pdo->prepare("SELECT COUNT(*) FROM stagiaires WHERE cin = ?");
      $check->execute([$cin]);
      if ($check->fetchColumn() > 0) {
        $err = "Ce CIN existe déjà.";
      }
    }
    if ($err === "") {
      $check = $pdo->prepare("SELECT COUNT(*) FROM stagiaires WHERE email = ? OR (? <> '' AND telephone = ?)");
      $check->execute([$email, $telephone, $telephone]);
      if ($check->fetchColumn() > 0) {
        $err = "Cet e-mail ou ce téléphone existe déjà.";
      }
    }
  }

  if ($err === "") {
    try {
      $pdo->beginTransaction();

      // stagiaire
      $stmt = $pdo->prepare("
        INSERT INTO stagiaires
        (nom, prenom, cin, specialite, email, telephone, etablissement)
        VALUES (?, ?, ?, ?, ?, ?, ?)
      ");
      $stmt->execute([
        $nom,
        $prenom,
        $cin,
        $specialite ?: null,
        $email,
        $telephone ?: null,
        $etablissement
      ]);

      $stagiaire_id = $pdo->lastInsertId();

      // stage + ✅ statut
      $stmt2 = $pdo->prepare("
        INSERT INTO stages
        (stagiaire_id, encadrant_id, type_stage, date_debut, date_fin, statut)
        VALUES (?, ?, ?, ?, ?, ?)
      ");
      $stmt2->execute([
        $stagiaire_id,
        $encadrant_id ?: null,
        $type_stage,
        $date_debut,
        $date_fin,
        $statut
      ]);

      $pdo->commit();
      header("Location: list_stagi.php?msg=added");
      exit;

    } catch (PDOException $e) {
      $pdo->rollBack();
      $err = $e->getMessage();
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
  <title>Ajouter Stagiaire</title>
</head>
<body>

<div class="form-container">
  <h2>Ajouter Stagiaire</h2>

  <?php if ($err): ?>
    <div class="error-box"><?= htmlspecialchars($err) ?></div>
  <?php endif; ?>

  <form method="POST">
<?= csrf_field() ?>

    <div class="form-group">
      <label>Nom *</label>
      <input type="text" name="nom" required value="<?= $val("nom") ?>">
    </div>

    <div class="form-group">
      <label>Prénom *</label>
      <input type="text" name="prenom" required value="<?= $val("prenom") ?>">
    </div>

    <div class="form-group">
      <label>CIN</label>
      <input type="text" name="cin" placeholder="8 chiffres (optionnel)" value="<?= $val("cin") ?>">
    </div>

    <div class="form-group">
      <label>Spécialité</label>
      <input type="text" name="specialite" value="<?= $val("specialite") ?>">
    </div>

    <div class="form-group">
      <label>Email *</label>
      <input type="email" name="email" required value="<?= $val("email") ?>">
    </div>

    <div class="form-group">
      <label>Téléphone</label>
      <input type="text" name="telephone" placeholder="8 chiffres" value="<?= $val("telephone") ?>">
    </div>

    <div class="form-group">
      <label>Etablissement *</label>
      <input type="text" name="etablissement" required value="<?= $val("etablissement") ?>">
    </div>

    <hr>

    <div class="form-group">
      <label>Type de stage *</label>
      <select name="type_stage" required>
        <option value="">-- Choisir --</option>
        <?php
          $opts = ["Stage d'Initiation","Stage de Perfectionnement","PFE"];
          $sel = $_POST["type_stage"] ?? "";
          foreach ($opts as $o) {
            $s = ($sel === $o) ? "selected" : "";
            echo "<option value=\"" . htmlspecialchars($o) . "\" $s>" . htmlspecialchars($o) . "</option>";
          }
        ?>
      </select>
    </div>

    <div class="form-group">
      <label>Date début *</label>
      <input type="date" name="date_debut" required value="<?= $val("date_debut") ?>">
    </div>

    <div class="form-group">
      <label>Date fin *</label>
      <input type="date" name="date_fin" required value="<?= $val("date_fin") ?>">
    </div>

    <div class="form-group">
      <label>Encadrant</label>
      <select name="encadrant_id">
        <option value="">-- Sans encadrant --</option>
        <?php foreach ($encadrants as $e): ?>
          <option value="<?= htmlspecialchars($e['id']) ?>" <?= (($_POST["encadrant_id"] ?? "") == $e['id']) ? "selected" : "" ?>>
            <?= htmlspecialchars($e['nom'] . " " . $e['prenom']) ?>
          </option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="form-group">
      <label>Statut *</label>
      <?php $stat_sel = $_POST["statut"] ?? "En_cours"; ?>
      <select name="statut" required>
        <option value="En_cours" <?= ($stat_sel === "En_cours") ? "selected" : "" ?>>En cours</option>
        <option value="Termine" <?= ($stat_sel === "Termine") ? "selected" : "" ?>>Terminé</option>
      </select>
    </div>

    <button type="submit">Ajouter</button>
    <a href="<?= BASE_URL ?>/admin/list_stagi.php">← Retour à la liste</a>
  </form>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
