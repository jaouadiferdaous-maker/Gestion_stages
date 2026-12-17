<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$err = "";
$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
  header("Location: " . BASE_URL . "/admin/encadrants.php?msg=invalid_id");
  exit;
}

$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE id = ? LIMIT 1");
$stmt->execute([$id]);
$e = $stmt->fetch();

if (!$e) {
  header("Location: " . BASE_URL . "/admin/encadrants.php?msg=not_found");
  exit;
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $cin = trim($_POST["cin"] ?? "");
  $nom = trim($_POST["nom"] ?? "");
  $prenom = trim($_POST["prenom"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $telephone = trim($_POST["telephone"] ?? "");
  $division = trim($_POST["division"] ?? "");

  if ($nom === "" || $prenom === "") {
    $err = "Nom et prénom sont obligatoires.";
  } elseif ($cin !== "" && !preg_match('/^\d{8}$/', $cin)) {
    $err = "CIN invalide (8 chiffres).";
  } elseif ($telephone !== "" && !preg_match('/^\d{8}$/', $telephone)) {
    $err = "Téléphone invalide (8 chiffres).";
  } elseif ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $err = "Email invalide.";
  } else {

    if ($cin !== "") {
      $check = $pdo->prepare("SELECT COUNT(*) FROM encadrants WHERE cin = ? AND id <> ?");
      $check->execute([$cin, $id]);
      if ((int)$check->fetchColumn() > 0) {
        $err = "Ce CIN est déjà utilisé par un autre encadrant.";
      }
    }

    if ($err === "" && $email !== "") {
      $check = $pdo->prepare("SELECT COUNT(*) FROM encadrants WHERE email = ? AND id <> ?");
      $check->execute([$email, $id]);
      if ((int)$check->fetchColumn() > 0) {
        $err = "Cet email est déjà utilisé par un autre encadrant.";
      }
    }

    if ($err === "") {
      try {
        $upd = $pdo->prepare("
          UPDATE encadrants
          SET cin = ?, nom = ?, prenom = ?, email = ?, telephone = ?, division = ?
          WHERE id = ?
        ");
        $upd->execute([
          ($cin === "" ? null : $cin),
          $nom,
          $prenom,
          ($email === "" ? null : $email),
          ($telephone === "" ? null : $telephone),
          ($division === "" ? null : $division),
          $id
        ]);

        header("Location: " . BASE_URL . "/admin/encadrants.php?msg=updated");
        exit;

      } catch (PDOException $ex) {
        if ($ex->getCode() === "23000") {
          $err = "Doublon détecté (CIN ou Email).";
        } else {
          $err = "Erreur lors de la modification. Réessayez.";
        }
      }
    }
  }

  $e = array_merge($e, compact("cin","nom","prenom","email","telephone","division"));
}
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Modifier un encadrant</title>
</head>
<body>
  <div class="box box-narrow">
    <div class="page-header">
      <h2><i class="fas fa-pen text-primary me-2"></i>Modifier l'encadrant</h2>
      <a href="<?= BASE_URL ?>/admin/encadrants.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <?php if ($err): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <form method="POST">
<?= csrf_field() ?>
      <label>Nom *</label>
      <input type="text" name="nom" class="form-control" required value="<?= htmlspecialchars($e["nom"] ?? "") ?>">

      <label>Prénom *</label>
      <input type="text" name="prenom" class="form-control" required value="<?= htmlspecialchars($e["prenom"] ?? "") ?>">

      <label>CIN</label>
      <input type="text" name="cin" class="form-control" value="<?= htmlspecialchars($e["cin"] ?? "") ?>">

      <label>Email</label>
      <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($e["email"] ?? "") ?>">

      <label>Téléphone</label>
      <input type="text" name="telephone" class="form-control" value="<?= htmlspecialchars($e["telephone"] ?? "") ?>">

      <label>Division</label>
      <input type="text" name="division" class="form-control" value="<?= htmlspecialchars($e["division"] ?? "") ?>">

      <button type="submit" class="btn btn-primary w-100 mt-4"><i class="fas fa-check"></i> Enregistrer</button>
    </form>
  </div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>