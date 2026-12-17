<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('encadrant');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureEncadrantFiche($pdo, (int)$_SESSION['user_id']); }

$navActive = 'presences';
$message = "";

$dateChoisie = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateChoisie)) {
    $dateChoisie = date('Y-m-d');
}

/* ---------------------------------------------------------
   Marquer/mettre à jour une présence pour la date choisie
   --------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'marquer') {
    $stageId = (int)($_POST['stage_id'] ?? 0);
    $statutP = $_POST['statut'] ?? '';
    $remarque = trim($_POST['remarque'] ?? '');
    $date = $_POST['date'] ?? $dateChoisie;

    if (in_array($statutP, ['Présent', 'Absent', 'Retard', 'Justifié'], true) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
        $stmtChk = $pdo->prepare("SELECT stagiaire_id FROM stages WHERE id = ? AND encadrant_id = ?");
        $stmtChk->execute([$stageId, $moi['id']]);
        $stagiaireId = $stmtChk->fetchColumn();

        if ($stagiaireId) {
            $pdo->prepare("
                INSERT INTO presences (stagiaire_id, stage_id, date_presence, statut, remarque, enregistre_par)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE statut = VALUES(statut), remarque = VALUES(remarque), enregistre_par = VALUES(enregistre_par)
            ")->execute([$stagiaireId, $stageId, $date, $statutP, $remarque ?: null, $_SESSION['user_id']]);
            $message = "<div class='alert alert-success'>Présence enregistrée.</div>";
        }
    }
}

/* ---------------------------------------------------------
   Liste des stagiaires actifs + leur statut pour la date choisie
   --------------------------------------------------------- */
$stmtList = $pdo->prepare("
    SELECT st.id AS stage_id, s.nom, s.prenom,
           p.statut AS statut_jour, p.remarque
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    LEFT JOIN presences p ON p.stage_id = st.id AND p.date_presence = ?
    WHERE st.encadrant_id = ? AND st.statut = 'En_cours'
    ORDER BY s.nom, s.prenom
");
$stmtList->execute([$dateChoisie, $moi['id']]);
$liste = $stmtList->fetchAll();

/* Récap sur les 7 derniers jours (aperçu rapide) */
$stmtRecap = $pdo->prepare("
    SELECT s.nom, s.prenom,
           SUM(p.statut='Présent') AS nb_present,
           SUM(p.statut='Absent') AS nb_absent,
           SUM(p.statut IN ('Retard','Justifié')) AS nb_autre
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    LEFT JOIN presences p ON p.stage_id = st.id AND p.date_presence >= DATE_SUB(CURDATE(), INTERVAL 7 DAY)
    WHERE st.encadrant_id = ? AND st.statut = 'En_cours'
    GROUP BY st.id, s.nom, s.prenom
    ORDER BY s.nom, s.prenom
");
$stmtRecap->execute([$moi['id']]);
$recap7j = $stmtRecap->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Présences</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>

<div class="box box-medium">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <h2 class="m-0"><i class="fa-solid fa-calendar-check text-primary me-2"></i>Présences</h2>
        <form method="GET" class="d-flex gap-2 align-items-center">
            <input type="date" name="date" class="form-control" value="<?= htmlspecialchars($dateChoisie) ?>" max="<?= date('Y-m-d') ?>">
            <button class="btn btn-primary">Voir</button>
        </form>
    </div>

    <?= $message ?>

    <?php if (!$liste): ?>
        <p class="text-muted text-center py-4">Aucun stagiaire actif pour le moment.</p>
    <?php else: ?>
        <table class="table align-middle">
            <thead>
                <tr><th>Stagiaire</th><th>Statut du <?= date('d/m/Y', strtotime($dateChoisie)) ?></th><th>Marquer</th></tr>
            </thead>
            <tbody>
                <?php foreach ($liste as $l): ?>
                    <tr>
                        <td><?= htmlspecialchars($l['nom'].' '.$l['prenom']) ?></td>
                        <td>
                            <?php if ($l['statut_jour']): ?>
                                <span class="status-pill p-<?= htmlspecialchars($l['statut_jour']) ?>"><?= htmlspecialchars($l['statut_jour']) ?></span>
                                <?php if (!empty($l['remarque'])): ?><div class="text-muted small mt-1"><?= htmlspecialchars($l['remarque']) ?></div><?php endif; ?>
                            <?php else: ?>
                                <span class="text-muted">Non marqué</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <div class="d-flex gap-1 flex-wrap">
                                <?php foreach (['Présent'=>'active-present','Retard'=>'active-retard','Absent'=>'active-absent','Justifié'=>'active-retard'] as $st => $cls): ?>
                                    <form method="POST">
<?= csrf_field() ?>
                                        <input type="hidden" name="action" value="marquer">
                                        <input type="hidden" name="stage_id" value="<?= (int)$l['stage_id'] ?>">
                                        <input type="hidden" name="date" value="<?= htmlspecialchars($dateChoisie) ?>">
                                        <input type="hidden" name="statut" value="<?= $st ?>">
                                        <button class="btn-p <?= ($l['statut_jour'] === $st) ? $cls : '' ?>"><?= $st ?></button>
                                    </form>
                                <?php endforeach; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <h5 class="mt-4 mb-3">Aperçu des 7 derniers jours</h5>
    <?php if (!$recap7j): ?>
        <p class="text-muted">—</p>
    <?php else: ?>
        <div class="row g-2">
            <?php foreach ($recap7j as $r): ?>
                <div class="col-md-4">
                    <div class="recap-card">
                        <div class="fw-semibold mb-1"><?= htmlspecialchars($r['nom'].' '.$r['prenom']) ?></div>
                        <span class="text-success">✓ <?= (int)$r['nb_present'] ?></span> ·
                        <span class="text-danger">✕ <?= (int)$r['nb_absent'] ?></span> ·
                        <span class="text-warning">⏱ <?= (int)$r['nb_autre'] ?></span>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>