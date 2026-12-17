<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);
// Réservé aux encadrants : l'administration ne crée ni tâches ni présences.
header('Location: ' . ADMIN_URL . '/accueil.php');
exit;

$dateDebut = $_GET['date_debut'] ?? date('Y-m-01');
$dateFin   = $_GET['date_fin'] ?? date('Y-m-d');
$stagiaireFiltre = trim($_GET['stagiaire'] ?? '');

$sql = "
    SELECT p.*, s.nom, s.prenom
    FROM presences p
    JOIN stagiaires s ON s.id = p.stagiaire_id
    WHERE p.date_presence BETWEEN ? AND ?
";
$params = [$dateDebut, $dateFin];

if ($stagiaireFiltre !== '') {
    $sql .= " AND (s.nom LIKE ? OR s.prenom LIKE ?)";
    $like = "%$stagiaireFiltre%";
    $params[] = $like;
    $params[] = $like;
}

$sql .= " ORDER BY p.date_presence DESC, s.nom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$presences = $stmt->fetchAll();

// Stats rapides sur la période
$totalAbsences = 0;
$totalRetards = 0;
foreach ($presences as $p) {
    if ($p['statut'] === 'Absent') $totalAbsences++;
    if ($p['statut'] === 'Retard') $totalRetards++;
}
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Historique des présences</title>
</head>
<body>
<div class="box box-wide">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <h2>Historique des présences</h2>
        <div>
            <a href="<?= ADMIN_URL ?>/presences_marquer.php" class="btn btn-primary">+ Pointer aujourd'hui</a>
            <a href="<?= ADMIN_URL ?>/accueil.php" class="btn btn-secondary">Accueil</a>
        </div>
    </div>

    <div class="mb-3 d-flex gap-3">
        <div class="stat-mini"><strong><?= count($presences) ?></strong> enregistrements</div>
        <div class="stat-mini text-danger"><strong><?= $totalAbsences ?></strong> absences</div>
        <div class="stat-mini text-warning"><strong><?= $totalRetards ?></strong> retards</div>
    </div>

    <form method="GET" class="row g-2 mb-3 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Du</label>
            <input type="date" name="date_debut" value="<?= htmlspecialchars($dateDebut) ?>" class="form-control">
        </div>
        <div class="col-md-3">
            <label class="form-label">Au</label>
            <input type="date" name="date_fin" value="<?= htmlspecialchars($dateFin) ?>" class="form-control">
        </div>
        <div class="col-md-4">
            <label class="form-label">Stagiaire</label>
            <input type="text" name="stagiaire" value="<?= htmlspecialchars($stagiaireFiltre) ?>" class="form-control" placeholder="Nom ou prénom">
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-primary w-100">Filtrer</button>
        </div>
    </form>

    <?php if (!$presences): ?>
        <p class="text-muted text-center py-4">Aucune donnée de présence pour cette période.</p>
    <?php else: ?>
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Date</th>
                <th>Stagiaire</th>
                <th>Statut</th>
                <th>Remarque</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($presences as $p): ?>
            <tr>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($p['date_presence']))) ?></td>
                <td><?= htmlspecialchars($p['nom'] . ' ' . $p['prenom']) ?></td>
                <td>
                    <?php
                    $map = ['Présent'=>'st-present','Absent'=>'st-absent','Retard'=>'st-retard','Justifié'=>'st-justifie'];
                    $cls = $map[$p['statut']] ?? '';
                    ?>
                    <span class="status-pill <?= $cls ?>"><?= htmlspecialchars($p['statut']) ?></span>
                </td>
                <td><?= htmlspecialchars($p['remarque'] ?: '-') ?></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    <?php endif; ?>

</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>