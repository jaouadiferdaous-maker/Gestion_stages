<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

$stmt = $pdo->query("
    SELECT a.*, s.nom, s.prenom,
           ea.nom AS ancien_nom, ea.prenom AS ancien_prenom,
           en.nom AS nouveau_nom, en.prenom AS nouveau_prenom
    FROM affectations a
    JOIN stagiaires s ON s.id = a.stagiaire_id
    LEFT JOIN encadrants ea ON ea.id = a.ancien_encadrant_id
    LEFT JOIN encadrants en ON en.id = a.nouvel_encadrant_id
    ORDER BY a.date_affectation DESC
    LIMIT 100
");
$historique = $stmt->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Historique des affectations</title>
</head>
<body>
<div class="box box-wide">
    <div class="d-flex justify-content-between mb-3">
        <h2>Historique des affectations</h2>
        <a href="<?= ADMIN_URL ?>/affectations_list.php" class="btn btn-secondary">Retour</a>
    </div>

    <?php if (!$historique): ?>
        <p class="text-muted text-center py-4">Aucun historique disponible.</p>
    <?php else: ?>
    <table class="table table-hover">
        <thead><tr><th>Date</th><th>Stagiaire</th><th>Ancien encadrant</th><th>Nouvel encadrant</th></tr></thead>
        <tbody>
        <?php foreach ($historique as $h): ?>
            <tr>
                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($h['date_affectation']))) ?></td>
                <td><?= htmlspecialchars($h['nom'].' '.$h['prenom']) ?></td>
                <td><?= $h['ancien_nom'] ? htmlspecialchars($h['ancien_nom'].' '.$h['ancien_prenom']) : '<span class="text-muted">Aucun</span>' ?></td>
                <td><?= $h['nouveau_nom'] ? htmlspecialchars($h['nouveau_nom'].' '.$h['nouveau_prenom']) : '<span class="text-muted">Aucun</span>' ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>