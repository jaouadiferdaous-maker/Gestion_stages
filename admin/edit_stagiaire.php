<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
checkRole(['admin', 'rh']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }
require_once "../includes/connexion.php";

$err = "";
$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
  header("Location: " . BASE_URL . "/admin/list_stagi.php");
  exit;
}

/* =========================
   Récupération stagiaire + dernier stage actif
   ========================= */
$stmt = $pdo->prepare("
  SELECT
    s.*,
    st.id AS stage_id,
    st.type_stage,
    st.date_debut,
    st.date_fin,
    st.statut,
    st.encadrant_id
  FROM stagiaires s
  LEFT JOIN stages st
    ON st.stagiaire_id = s.id
   AND st.archived = 0
   AND st.id = (
      SELECT s2.id
      FROM stages s2
      WHERE s2.stagiaire_id = s.id
        AND s2.archived = 0
      ORDER BY s2.date_debut DESC, s2.id DESC
      LIMIT 1
   )
  WHERE s.id = ?
  LIMIT 1
");
$stmt->execute([$id]);
$data = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$data) {
  header("Location: " . BASE_URL . "/admin/list_stagi.php");
  exit;
}

/* encadrants */
$encadrants = $pdo->query("
  SELECT id, nom, prenom
  FROM encadrants
  ORDER BY nom, prenom
")->fetchAll(PDO::FETCH_ASSOC);

if ($_SERVER["REQUEST_METHOD"] === "POST") {

  /* ===== Stagiaire ===== */
  $nom = trim($_POST["nom"] ?? "");
  $prenom = trim($_POST["prenom"] ?? "");

  $cin_input = trim($_POST["cin"] ?? "");
  $cin = ($cin_input === "") ? null : $cin_input;

  $specialite = trim($_POST["specialite"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $telephone = trim($_POST["telephone"] ?? "");
  $etablissement = trim($_POST["etablissement"] ?? "");

  /* ===== Stage ===== */
  $type_stage = $_POST["type_stage"] ?? "";
  $date_debut = $_POST["date_debut"] ?? null;
  $date_fin = $_POST["date_fin"] ?? null;
  $encadrant_id = $_POST["encadrant_id"] ?? null;

  /* ✅ Statut MANUEL */
  $statut = $_POST["statut"] ?? "En_cours";
  $allowed_statuts = ["En_cours", "Termine"]; // valeur ENUM en base (sans accent)

  /* ===== Validations ===== */
  if ($nom === "" || $prenom === "") {
    $err = "Nom et prénom sont obligatoires.";
  } elseif ($cin !== null && !preg_match('/^\d{8}$/', $cin)) {
    $err = "CIN invalide (8 chiffres).";
  } elseif ($telephone !== "" && !preg_match('/^\d{8}$/', $telephone)) {
    $err = "Téléphone invalide.";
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
  }

  /* ===== Unicité ===== */
  if ($err === "" && $cin !== null) {
    $check = $pdo->prepare("SELECT COUNT(*) FROM stagiaires WHERE cin = ? AND id <> ?");
    $check->execute([$cin, $id]);
    if ($check->fetchColumn() > 0) $err = "Ce CIN existe déjà.";
  }

  if ($err === "" && $email !== "") {
    $check = $pdo->prepare("SELECT COUNT(*) FROM stagiaires WHERE email = ? AND id <> ?");
    $check->execute([$email, $id]);
    if ($check->fetchColumn() > 0) $err = "Cet email existe déjà.";
  }

  if ($err === "" && $telephone !== "") {
    $check = $pdo->prepare("SELECT COUNT(*) FROM stagiaires WHERE telephone = ? AND id <> ?");
    $check->execute([$telephone, $id]);
    if ($check->fetchColumn() > 0) $err = "Ce téléphone existe déjà.";
  }

  /* ===== Update ===== */
  if ($err === "") {
    try {
      $pdo->beginTransaction();

      $upd1 = $pdo->prepare("
        UPDATE stagiaires SET
          nom=?, prenom=?, cin=?, specialite=?, email=?,
          telephone=?, etablissement=?
        WHERE id=?
      ");
      $upd1->execute([
        $nom, $prenom, $cin,
        $specialite ?: null,
        $email,
        $telephone ?: null,
        $etablissement,
        $id
      ]);

      if (empty($data["stage_id"])) {
        $ins = $pdo->prepare("
          INSERT INTO stages (stagiaire_id, encadrant_id, type_stage, date_debut, date_fin, statut)
          VALUES (?, ?, ?, ?, ?, ?)
        ");
        $ins->execute([$id, ($encadrant_id === "" ? null : $encadrant_id),
                       $type_stage, $date_debut, $date_fin, $statut]);
      } else {
        $upd2 = $pdo->prepare("
          UPDATE stages SET
            type_stage=?, date_debut=?, date_fin=?,
            encadrant_id=?, statut=?
          WHERE id=?
        ");
        $upd2->execute([
          $type_stage,
          $date_debut,
          $date_fin,
          ($encadrant_id === "" ? null : $encadrant_id),
          $statut,
          $data["stage_id"]
        ]);
      }

      $pdo->commit();
      header("Location: " . BASE_URL . "/admin/list_stagi.php?msg=updated");
      exit;

    } catch (PDOException $e) {
      $pdo->rollBack();
      $err = "Erreur lors de la mise à jour.";
    }
  }

  /* Recharger valeurs */
  $data = array_merge($data, $_POST);
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="UTF-8">
<title>Modifier Stagiaire</title>
</head>
<body>

<div class="form-container">
<h2>Modifier Stagiaire</h2>

<?php if ($err): ?><div class="msg"><?= htmlspecialchars($err) ?></div><?php endif; ?>

<form method="POST">
<?= csrf_field() ?>
<label>Nom *</label>
<input name="nom" required value="<?= htmlspecialchars($data["nom"] ?? "") ?>">

<label>Prénom *</label>
<input name="prenom" required value="<?= htmlspecialchars($data["prenom"] ?? "") ?>">

<label>CIN</label>
<input name="cin" value="<?= htmlspecialchars($data["cin"] ?? "") ?>">

<label>Spécialité</label>
<input name="specialite" value="<?= htmlspecialchars($data["specialite"] ?? "") ?>">

<label>Email</label>
<input name="email" value="<?= htmlspecialchars($data["email"] ?? "") ?>">

<label>Téléphone</label>
<input name="telephone" value="<?= htmlspecialchars($data["telephone"] ?? "") ?>">

<label>Etablissement *</label>
<input name="etablissement" required value="<?= htmlspecialchars($data["etablissement"] ?? "") ?>">

<hr>

<label>Type de stage *</label>
<select name="type_stage" required>
<?php foreach (["Stage d'Initiation","Stage de Perfectionnement","PFE"] as $t): ?>
<option value="<?= htmlspecialchars($t) ?>" <?= ($data["type_stage"] ?? "") === $t ? "selected" : "" ?>><?= htmlspecialchars($t) ?></option>
<?php endforeach; ?>
</select>

<label>Date début *</label>
<input type="date" name="date_debut" required value="<?= htmlspecialchars($data["date_debut"] ?? "") ?>">

<label>Date fin *</label>
<input type="date" name="date_fin" required value="<?= htmlspecialchars($data["date_fin"] ?? "") ?>">

<label>Encadrant</label>
<select name="encadrant_id">
<option value="">-- Aucun --</option>
<?php foreach ($encadrants as $e): ?>
<option value="<?= (int)$e["id"] ?>" <?= ($data["encadrant_id"] ?? "") == $e["id"] ? "selected" : "" ?>>
<?= htmlspecialchars($e["nom"]." ".$e["prenom"]) ?>
</option>
<?php endforeach; ?>
</select>

<label>Statut *</label>
<select name="statut" required>
<option value="En_cours" <?= ($data["statut"] ?? "") === "En_cours" ? "selected" : "" ?>>En cours</option>
<option value="Termine" <?= ($data["statut"] ?? "") === "Termine" ? "selected" : "" ?>>Terminé</option>
</select>

<button type="submit">Enregistrer</button>
</form>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
