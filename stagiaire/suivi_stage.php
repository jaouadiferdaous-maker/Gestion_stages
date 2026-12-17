<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('stagiaire');

$stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

$stmt2 = $pdo->prepare("
    SELECT st.*, e.nom AS enc_nom, e.prenom AS enc_prenom, e.email AS enc_email
    FROM stages st
    LEFT JOIN encadrants e ON e.id = st.encadrant_id
    WHERE st.stagiaire_id = ?
    ORDER BY st.id DESC
");
$stmt2->execute([$moi['id']]);
$mesStages = $stmt2->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Suivi de mon stage</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>
<?php $navActive = 'suivi'; include __DIR__ . '/_nav.php'; ?>
<div class="box box-medium">
    <div class="d-flex justify-content-between mb-3">
        <h2>Suivi de mon stage</h2>
        <a href="<?= STAGIAIRE_URL ?>/dashboard_stagiaire.php" class="btn btn-secondary">Retour</a>
    </div>

    <?php if (!$mesStages): ?>
        <p class="text-muted">Aucun stage enregistré pour le moment.</p>
    <?php else: ?>
        <?php foreach ($mesStages as $s): ?>
        <div class="card mb-3">
            <div class="card-body">
                <h5><?= htmlspecialchars(str_replace('_',' ',$s['type_stage'])) ?> — <?= htmlspecialchars($s['annee']) ?></h5>
                <p><strong>Statut :</strong> <?= htmlspecialchars($s['statut']) ?></p>
                <p><strong>Période :</strong>
                    <?= $s['date_debut'] ? htmlspecialchars(date('d/m/Y', strtotime($s['date_debut']))) : '-' ?>
                    →
                    <?= $s['date_fin'] ? htmlspecialchars(date('d/m/Y', strtotime($s['date_fin']))) : '-' ?>
                </p>
                <p><strong>Encadrant :</strong> <?= htmlspecialchars(trim(($s['enc_nom'] ?? '').' '.($s['enc_prenom'] ?? '')) ?: '-') ?></p>
                <?php if (!empty($s['enc_email'])): ?>
                    <p><strong>Contact encadrant :</strong> <?= htmlspecialchars($s['enc_email']) ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>