<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);

$q = trim($_GET["q"] ?? "");
$msg = $_GET["msg"] ?? "";

// Tolère l'absence de la colonne user_id si la migration Phase 1 n'a pas encore été exécutée
try {
    $pdo->query("SELECT user_id FROM encadrants LIMIT 1");
    $hasUserId = true;
} catch (PDOException $e) {
    $hasUserId = false;
}

$joinUser = $hasUserId ? "LEFT JOIN users u ON u.id = e.user_id" : "";
$selUser  = $hasUserId ? ", e.user_id, u.username" : "";

$sql = "
  SELECT e.id, e.nom, e.prenom, e.cin, e.email, e.telephone, e.division $selUser
  FROM encadrants e
  $joinUser
";
$params = [];

if ($q !== "") {
  $like = "%$q%";
  $sql .= " WHERE e.nom LIKE ? OR e.prenom LIKE ? OR e.cin LIKE ?
            OR e.email LIKE ? OR e.telephone LIKE ? OR e.division LIKE ?";
  $params = [$like, $like, $like, $like, $like, $like];
}

$sql .= " ORDER BY e.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$encadrants = $stmt->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Encadrants</title>
</head>
<body>
  <div class="box box-wide">

    <div class="page-header">
      <div>
        <h2><i class="fas fa-chalkboard-teacher text-primary me-2"></i>Gestion des encadrants</h2>
        <p><?= count($encadrants) ?> encadrant(s).</p>
      </div>

      <div class="toolbar">
        <form method="GET" class="d-flex gap-2">
          <input type="text" name="q" placeholder="Recherche (nom, cin, division...)" value="<?= htmlspecialchars($q) ?>">
          <button type="submit" class="btn btn-dark"><i class="fas fa-search"></i></button>
        </form>
        <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/ajouter_enca.php"><i class="fas fa-plus"></i> Ajouter</a>
        <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/accueil.php"><i class="fas fa-home"></i> Accueil</a>
      </div>
    </div>

    <?php if ($msg === "added"): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> Encadrant ajouté avec succès.</div>
    <?php elseif ($msg === "updated"): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> Encadrant modifié avec succès.</div>
    <?php elseif ($msg === "deleted"): ?>
      <div class="alert alert-success"><i class="fas fa-check-circle"></i> Encadrant supprimé avec succès.</div>
    <?php elseif ($msg === "cannot_delete"): ?>
      <div class="alert alert-danger"><i class="fas fa-triangle-exclamation"></i> Impossible de supprimer : cet encadrant a un stage "En_cours" en charge — réaffecte-le d'abord.</div>
    <?php elseif ($msg === "invalid_id" || $msg === "not_found"): ?>
      <div class="alert alert-danger"><i class="fas fa-triangle-exclamation"></i> Encadrant introuvable.</div>
    <?php endif; ?>

    <?php if (!$hasUserId): ?>
      <div class="alert alert-warning">
        La colonne <code>user_id</code> n'existe pas encore sur <code>encadrants</code> — la gestion des comptes de connexion est désactivée tant que la migration correspondante n'a pas été appliquée.
      </div>
    <?php endif; ?>

    <?php if (!$encadrants): ?>
      <div class="empty-state">
        <i class="fas fa-chalkboard-teacher"></i>
        Aucun encadrant.
      </div>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table align-middle">
      <thead>
        <tr>
          <th>Encadrant</th>
          <th>CIN</th>
          <th>Email</th>
          <th>Téléphone</th>
          <th>Division</th>
          <?php if ($hasUserId): ?><th>Compte</th><?php endif; ?>
          <th>Actions</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach($encadrants as $e):
          $initiales = mb_strtoupper(mb_substr($e["prenom"] ?? "?", 0, 1) . mb_substr($e["nom"] ?? "", 0, 1));
        ?>
          <tr>
            <td>
              <div class="nom-cell">
                <div class="avatar"><?= htmlspecialchars($initiales) ?></div>
                <div class="fw-semibold"><?= htmlspecialchars(trim(($e["nom"] ?? "")." ".($e["prenom"] ?? ""))) ?></div>
              </div>
            </td>
            <td><?= htmlspecialchars($e["cin"] ?? "—") ?></td>
            <td><?= htmlspecialchars($e["email"] ?? "—") ?></td>
            <td><?= htmlspecialchars($e["telephone"] ?? "—") ?></td>
            <td><?= htmlspecialchars($e["division"] ?? "—") ?></td>

            <?php if ($hasUserId): ?>
            <td>
              <?php if (!empty($e["user_id"])): ?>
                <span class="username-pill"><i class="fas fa-user"></i> <?= htmlspecialchars($e["username"] ?? '—') ?></span>
              <?php else: ?>
                <span class="no-account">Aucun compte</span>
              <?php endif; ?>
            </td>
            <?php endif; ?>

            <td class="actions">
              <a class="btn btn-primary" href="<?= BASE_URL ?>/admin/encadrant_edit.php?id=<?= (int)$e["id"] ?>" title="Modifier">
                <i class="fas fa-pen"></i>
              </a>

              <?php if ($hasUserId): ?>
                <?php if (!empty($e["user_id"])): ?>
                  <a class="btn btn-warning" href="<?= BASE_URL ?>/admin/creer_compte_encadrant.php?id=<?= (int)$e["id"] ?>" title="Réinitialiser le mot de passe">
                    <i class="fas fa-key"></i>
                  </a>
                <?php else: ?>
                  <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/creer_compte_encadrant.php?id=<?= (int)$e["id"] ?>" title="Créer un compte">
                    <i class="fas fa-user-plus"></i>
                  </a>
                <?php endif; ?>
              <?php endif; ?>

              <a class="btn btn-danger"
                 href="<?= BASE_URL ?>/admin/encadrant_delete.php?id=<?= (int)$e["id"] ?>&csrf=<?= csrf_token() ?>"
                 onclick="return confirm('Supprimer cet encadrant ?');" title="Supprimer">
                 <i class="fas fa-trash"></i>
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