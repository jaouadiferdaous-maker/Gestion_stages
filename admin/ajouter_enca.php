<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$err = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
  $cin = trim($_POST["cin"] ?? "");
  $nom = trim($_POST["nom"] ?? "");
  $prenom = trim($_POST["prenom"] ?? "");
  $email = trim($_POST["email"] ?? "");
  $telephone = trim($_POST["telephone"] ?? "");
  $division = trim($_POST["division"] ?? "");
  // validations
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
      $check = $pdo->prepare("SELECT COUNT(*) FROM encadrants WHERE cin = ?");
      $check->execute([$cin]);
      if ((int)$check->fetchColumn() > 0) {
        $err = "Ce CIN existe déjà !";
      }
    }

    if ($err === "" && $email !== "") {
      $check = $pdo->prepare("SELECT COUNT(*) FROM encadrants WHERE email = ?");
      $check->execute([$email]);
      if ((int)$check->fetchColumn() > 0) {
        $err = "Cet email existe déjà !";
      }
    }

    if ($err === "") {
      try {
        $stmt = $pdo->prepare("
          INSERT INTO encadrants (cin, nom, prenom, email, telephone, division)
          VALUES (?, ?, ?, ?, ?, ?)
        ");

        $stmt->execute([
          ($cin === "" ? null : $cin),
          $nom,
          $prenom,
          ($email === "" ? null : $email),
          ($telephone === "" ? null : $telephone),
          ($division === "" ? null : $division)
        ]);

        header("Location: " . BASE_URL . "/admin/encadrants.php?msg=added");
        exit;

      } catch (PDOException $e) {
        if ($e->getCode() === "23000") {
          $err = "Doublon détecté (CIN ou Email). Vérifiez les champs.";
        } else {
          $err = "Erreur lors de l'ajout. Vérifiez les champs et réessayez.";
        }
      }
    }
  }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Ajouter un encadrant</title>
</head>
<body>
  <div class="box box-medium">
    <div class="page-header">
      <h2><i class="fas fa-user-plus text-primary me-2"></i>Ajouter un encadrant</h2>
      <a href="<?= BASE_URL ?>/admin/encadrants.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Retour</a>
    </div>

    <?php if ($err): ?>
      <div class="alert alert-danger"><?= htmlspecialchars($err) ?></div>
    <?php endif; ?>

    <form method="POST" action="<?= BASE_URL ?>/admin/ajouter_enca.php">
<?= csrf_field() ?>
      <div class="row-2">
        <div>
          <label>Nom *</label>
          <input type="text" name="nom" class="form-control" required value="<?= htmlspecialchars($_POST["nom"] ?? "") ?>">
        </div>
        <div>
          <label>Prénom *</label>
          <input type="text" name="prenom" class="form-control" required value="<?= htmlspecialchars($_POST["prenom"] ?? "") ?>">
        </div>
      </div>

      <div class="row-2">
        <div>
          <label>CIN</label>
          <input type="text" name="cin" class="form-control" placeholder="8 chiffres (optionnel)" value="<?= htmlspecialchars($_POST["cin"] ?? "") ?>">
        </div>
        <div>
          <label>Division</label>
          <input type="text" name="division" class="form-control" placeholder="ex: IT" value="<?= htmlspecialchars($_POST["division"] ?? "") ?>">
        </div>
      </div>

      <div class="row-2">
        <div>
          <label>Email</label>
          <input type="email" name="email" class="form-control" placeholder="ex: x@mail.com" value="<?= htmlspecialchars($_POST["email"] ?? "") ?>">
        </div>
        <div>
          <label>Téléphone</label>
          <input type="text" name="telephone" class="form-control" placeholder="8 chiffres" value="<?= htmlspecialchars($_POST["telephone"] ?? "") ?>">
        </div>
      </div>

      <button type="submit" class="btn btn-primary w-100 mt-4"><i class="fas fa-check"></i> Enregistrer</button>
    </form>
  </div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>