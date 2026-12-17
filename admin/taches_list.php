<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);
// Réservé aux encadrants : l'administration ne crée ni tâches ni présences.
header('Location: ' . ADMIN_URL . '/accueil.php');
exit;

$filtre = $_GET['statut'] ?? 'Toutes';
$valid = ['A_faire', 'En_cours', 'Terminée', 'Toutes'];
if (!in_array($filtre, $valid, true)) $filtre = 'Toutes';

$sql = "
    SELECT t.*, s.nom AS stagiaire_nom, s.prenom AS stagiaire_prenom
    FROM taches t
    LEFT JOIN stagiaires s ON s.id = t.stagiaire_id
";
$params = [];

if ($filtre !== 'Toutes') {
    $sql .= " WHERE t.statut = ?";
    $params[] = $filtre;
}

$sql .= " ORDER BY
    CASE t.priorite WHEN 'Haute' THEN 1 WHEN 'Normale' THEN 2 ELSE 3 END,
    t.date_echeance IS NULL, t.date_echeance ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$taches = $stmt->fetchAll();

$aujourdhui = date('Y-m-d');
$countAFaire = (int)$pdo->query("SELECT COUNT(*) FROM taches WHERE statut != 'Terminée'")->fetchColumn();
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Tâches</title>
</head>
<body>
<div class="box box-wide">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <h2>Tâches <?php if($countAFaire>0): ?><span class="badge bg-primary"><?= $countAFaire ?> à faire</span><?php endif; ?></h2>
        <div>
            <a href="<?= ADMIN_URL ?>/tache_form.php" class="btn btn-primary">+ Nouvelle tâche</a>
            <a href="<?= ADMIN_URL ?>/accueil.php" class="btn btn-secondary">Accueil</a>
        </div>
    </div>

    <div class="btn-group mb-3">
        <a href="?statut=Toutes" class="btn btn-outline-primary <?= $filtre==='Toutes'?'active':'' ?>">Toutes</a>
        <a href="?statut=A_faire" class="btn btn-outline-primary <?= $filtre==='A_faire'?'active':'' ?>">À faire</a>
        <a href="?statut=En_cours" class="btn btn-outline-primary <?= $filtre==='En_cours'?'active':'' ?>">En cours</a>
        <a href="?statut=Terminée" class="btn btn-outline-primary <?= $filtre==='Terminée'?'active':'' ?>">Terminées</a>
    </div>

    <?php if (!$taches): ?>
        <p class="text-muted text-center py-4">Aucune tâche trouvée.</p>
    <?php else: ?>
    <table class="table table-hover">
        <thead>
            <tr>
                <th>Titre</th>
                <th>Stagiaire</th>
                <th>Priorité</th>
                <th>Échéance</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($taches as $t): ?>
            <tr>
                <td><?= htmlspecialchars($t['titre']) ?></td>
                <td><?= $t['stagiaire_nom'] ? htmlspecialchars($t['stagiaire_nom'].' '.$t['stagiaire_prenom']) : '<span class="text-muted">-</span>' ?></td>
                <td>
                    <?php $prioCls = ['Haute'=>'prio-haute','Normale'=>'prio-normale','Basse'=>'prio-basse'][$t['priorite']]; ?>
                    <span class="<?= $prioCls ?>"><?= htmlspecialchars($t['priorite']) ?></span>
                </td>
                <td>
                    <?php if ($t['date_echeance']): ?>
                        <?php $enRetard = ($t['date_echeance'] < $aujourdhui && $t['statut'] !== 'Terminée'); ?>
                        <span class="<?= $enRetard ? 'echeance-retard' : '' ?>">
                            <?= htmlspecialchars(date('d/m/Y', strtotime($t['date_echeance']))) ?>
                            <?= $enRetard ? ' ⚠️' : '' ?>
                        </span>
                    <?php else: ?>
                        <span class="text-muted">-</span>
                    <?php endif; ?>
                </td>
                <td>
                    <?php
                    $map = ['A_faire'=>'st-afaire','En_cours'=>'st-encours','Terminée'=>'st-terminee'];
                    $label = ['A_faire'=>'À faire','En_cours'=>'En cours','Terminée'=>'Terminée'];
                    ?>
                    <span class="status-pill <?= $map[$t['statut']] ?>"><?= $label[$t['statut']] ?></span>
                </td>
                <td>
                    <?php if ($t['statut'] !== 'Terminée'): ?>
                        <a href="<?= ADMIN_URL ?>/tache_statut.php?id=<?= (int)$t['id'] ?>&statut=Terminée&csrf=<?= csrf_token() ?>" class="btn btn-sm btn-success">Terminer</a>
                    <?php endif; ?>
                    <a href="<?= ADMIN_URL ?>/tache_form.php?id=<?= (int)$t['id'] ?>" class="btn btn-sm btn-outline-primary">Modifier</a>
                    <a href="<?= ADMIN_URL ?>/tache_delete.php?id=<?= (int)$t['id'] ?>&csrf=<?= csrf_token() ?>" class="btn btn-sm btn-danger"
                       onclick="return confirm('Supprimer cette tâche ?');">Supprimer</a>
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