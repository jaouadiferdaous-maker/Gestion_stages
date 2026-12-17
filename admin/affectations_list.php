<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

$annee = (int)($_GET['annee'] ?? date('Y'));

$stmt = $pdo->prepare("
    SELECT st.id AS stage_id, s.id AS stagiaire_id, s.nom, s.prenom,
           st.encadrant_id, e.nom AS enc_nom, e.prenom AS enc_prenom, st.statut
    FROM stages st
    JOIN stagiaires s ON s.id = st.stagiaire_id
    LEFT JOIN encadrants e ON e.id = st.encadrant_id
    WHERE st.annee = ? AND st.archived = 0 AND s.archived = 0
    ORDER BY s.nom, s.prenom
");
$stmt->execute([$annee]);
$affectations = $stmt->fetchAll();

$years = $pdo->query("SELECT DISTINCT annee FROM stages ORDER BY annee DESC")->fetchAll(PDO::FETCH_COLUMN);
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Affectations encadrants</title>
</head>
<body>
<div class="box box-wide">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <h2>Affectations encadrants</h2>
        <div>
            <a href="<?= ADMIN_URL ?>/affectations_historique.php" class="btn btn-outline-secondary">Historique</a>
            <a href="<?= ADMIN_URL ?>/accueil.php" class="btn btn-secondary">Accueil</a>
        </div>
    </div>

    <form method="GET" class="d-flex gap-2 mb-3">
        <label class="align-self-center">Année :</label>
        <select name="annee" class="form-select" style="max-width:150px;" onchange="this.form.submit()">
            <?php foreach ($years as $y): ?>
                <option value="<?= (int)$y ?>" <?= ((int)$y === $annee) ? 'selected' : '' ?>><?= (int)$y ?></option>
            <?php endforeach; ?>
        </select>
    </form>

    <?php if (!$affectations): ?>
        <p class="text-muted text-center py-4">Aucun stagiaire pour cette année.</p>
    <?php else: ?>
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Stagiaire</th>
                <th>Statut</th>
                <th>Encadrant actuel</th>
                <th>Action</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($affectations as $a): ?>
            <tr>
                <td><?= htmlspecialchars($a['nom'].' '.$a['prenom']) ?></td>
                <td><?= htmlspecialchars($a['statut']) ?></td>
                <td>
                    <?php if ($a['encadrant_id']): ?>
                        <?= htmlspecialchars($a['enc_nom'].' '.$a['enc_prenom']) ?>
                    <?php else: ?>
                        <span class="badge badge-none">Non affecté</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="<?= ADMIN_URL ?>/affectation_modifier.php?stage_id=<?= (int)$a['stage_id'] ?>" class="btn btn-sm btn-primary">
                        <?= $a['encadrant_id'] ? 'Réaffecter' : 'Affecter' ?>
                    </a>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>