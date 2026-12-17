<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('stagiaire');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureStagiaireFiche($pdo, (int)$_SESSION['user_id']); }

$message = "";

/* ---------------------------------------------------------
   Le stagiaire indique lui-même où il en est sur une tâche
   (sécurité : la tâche doit lui être assignée)
   --------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'maj_statut') {
    $tacheId       = (int)($_POST['tache_id'] ?? 0);
    $nouveauStatut = $_POST['statut'] ?? '';

    if (in_array($nouveauStatut, ['A_faire', 'En_cours', 'Terminée'], true)) {
        $pdo->prepare("UPDATE taches SET statut = ? WHERE id = ? AND assignee_a = ?")
            ->execute([$nouveauStatut, $tacheId, $_SESSION['user_id']]);
        $message = "<div class='alert alert-success'>Statut mis à jour — ton encadrant le verra.</div>";
    }
}

// Tâches assignées à ce stagiaire (assignee_a référence le compte utilisateur, pas la fiche stagiaire)
$stmtT = $pdo->prepare("
    SELECT t.*, u.username AS assigne_par
    FROM taches t
    LEFT JOIN users u ON u.id = t.cree_par
    WHERE t.assignee_a = ?
    ORDER BY
        FIELD(t.statut, 'A_faire', 'En_cours', 'Terminée'),
        t.date_echeance IS NULL, t.date_echeance ASC
");
$stmtT->execute([$_SESSION['user_id']]);
$mesTaches = $stmtT->fetchAll();

$badgeStatut = ['A_faire' => 'secondary', 'En_cours' => 'primary', 'Terminée' => 'success'];
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Mes tâches</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>
<?php $navActive = 'taches'; include __DIR__ . '/_nav.php'; ?>
<div class="box box-medium">
    <div class="d-flex justify-content-between mb-3">
        <h2>Mes tâches</h2>
        <a href="<?= STAGIAIRE_URL ?>/dashboard_stagiaire.php" class="btn btn-secondary">Retour</a>
    </div>

    <?php if (!$mesTaches): ?>
        <p class="text-muted">Aucune tâche ne vous a été assignée pour le moment.</p>
    <?php else: ?>
        <?= $message ?>
        <div class="list-group">
            <?php foreach ($mesTaches as $t): ?>
                <div class="list-group-item">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <h6 class="mb-1 <?= $t['statut'] === 'Terminée' ? 'tache-terminee' : '' ?>">
                                <?= htmlspecialchars($t['titre']) ?>
                            </h6>
                            <span class="badge bg-<?= $badgeStatut[$t['statut']] ?? 'secondary' ?>"><?= htmlspecialchars($t['statut']) ?></span>
                        </div>
                        <form method="POST" class="d-flex align-items-center gap-2">
<?= csrf_field() ?>
                            <input type="hidden" name="action" value="maj_statut">
                            <input type="hidden" name="tache_id" value="<?= (int)$t['id'] ?>">
                            <select name="statut" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="A_faire" <?= $t['statut']==='A_faire'?'selected':'' ?>>Pas commencé</option>
                                <option value="En_cours" <?= $t['statut']==='En_cours'?'selected':'' ?>>En cours</option>
                                <option value="Terminée" <?= $t['statut']==='Terminée'?'selected':'' ?>>Fait</option>
                            </select>
                        </form>
                    </div>
                    <?php if (!empty($t['description'])): ?>
                        <p class="mb-1 text-muted small"><?= nl2br(htmlspecialchars($t['description'])) ?></p>
                    <?php endif; ?>
                    <small class="text-muted">
                        <?php if (!empty($t['date_echeance'])): ?>
                            Échéance : <?= htmlspecialchars(date('d/m/Y', strtotime($t['date_echeance']))) ?>
                        <?php endif; ?>
                        <?php if (!empty($t['assigne_par'])): ?>
                            — Assignée par <?= htmlspecialchars($t['assigne_par']) ?>
                        <?php endif; ?>
                    </small>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>