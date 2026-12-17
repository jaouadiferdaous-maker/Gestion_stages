<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

$id = (int)($_GET['id'] ?? 0);
$stmt = $pdo->prepare("SELECT * FROM demandes WHERE id = ?");
$stmt->execute([$id]);
$d = $stmt->fetch();

if (!$d) {
    header('Location: ' . ADMIN_URL . '/demande_list.php');
    exit;
}
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Détails de la demande</title>
</head>
<body>
<div class="container" style="max-width:700px;">
<div class="card shadow">
<div class="card-header d-flex justify-content-between">
    <span>Demande de <?= htmlspecialchars($d['nom'].' '.$d['prenom']) ?></span>
    <a href="<?= ADMIN_URL ?>/demande_list.php" class="btn btn-sm btn-secondary">Retour</a>
</div>
<div class="card-body">
    <table class="table">
        <tr><th>Email</th><td><?= htmlspecialchars($d['email']) ?></td></tr>
        <tr><th>Téléphone</th><td><?= htmlspecialchars($d['telephone'] ?: '-') ?></td></tr>
        <tr><th>Établissement</th><td><?= htmlspecialchars($d['etablissement'] ?: '-') ?></td></tr>
        <tr><th>Spécialité</th><td><?= htmlspecialchars($d['specialite'] ?: '-') ?></td></tr>
        <tr><th>Type de stage</th><td><?= htmlspecialchars(str_replace('_',' ',$d['type_stage'])) ?></td></tr>
        <tr><th>Période souhaitée</th><td>
            <?= $d['date_debut_souhaitee'] ? htmlspecialchars(date('d/m/Y', strtotime($d['date_debut_souhaitee']))) : '-' ?>
            →
            <?= $d['date_fin_souhaitee'] ? htmlspecialchars(date('d/m/Y', strtotime($d['date_fin_souhaitee']))) : '-' ?>
        </td></tr>
        <tr><th>Message</th><td><?= nl2br(htmlspecialchars($d['message'] ?: '-')) ?></td></tr>
        <tr><th>Statut</th><td><?= htmlspecialchars($d['statut']) ?></td></tr>
        <tr><th>Reçue le</th><td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($d['date_demande']))) ?></td></tr>
    </table>

    <?php if (!empty($d['stagiaire_id'])): ?>
        <div class="alert alert-info">
            Demande faite par un stagiaire déjà inscrit (compte existant) — pas besoin de créer une fiche.
            <?php if ($d['statut'] === 'Acceptée'): ?>
                Un encadrant doit maintenant le prendre en charge via « Choisir un stagiaire » pour créer son stage.
                <a href="<?= ADMIN_URL ?>/details_stagiaire.php?id=<?= (int)$d['stagiaire_id'] ?>">Voir sa fiche</a>
            <?php endif; ?>
        </div>
    <?php elseif ($d['statut'] === 'Acceptée'): ?>
        <a href="<?= ADMIN_URL ?>/ajouter.php?from_demande=<?= (int)$d['id'] ?>" class="btn btn-primary">
            Créer la fiche stagiaire à partir de cette demande
        </a>
    <?php endif; ?>
</div>
</div>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>