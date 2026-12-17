<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('stagiaire');

// Récupère la fiche stagiaire liée à ce compte
$stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureStagiaireFiche($pdo, (int)$_SESSION['user_id']); }

// Son stage le plus récent
$stmt2 = $pdo->prepare("
    SELECT st.*, e.nom AS enc_nom, e.prenom AS enc_prenom
    FROM stages st
    LEFT JOIN encadrants e ON e.id = st.encadrant_id
    WHERE st.stagiaire_id = ?
    ORDER BY st.id DESC LIMIT 1
");
$stmt2->execute([$moi['id']]);
$monStage = $stmt2->fetch();

// Nombre de rapports déposés
try {
    $stmtR = $pdo->prepare("SELECT COUNT(*) FROM rapports WHERE stagiaire_id = ?");
    $stmtR->execute([$moi['id']]);
    $nbRapports = (int)$stmtR->fetchColumn();
} catch (PDOException $e) {
    $nbRapports = 0;
}

// Tâches en attente
$nbTachesAFaire = 0;
try {
    $stmtTa = $pdo->prepare("SELECT COUNT(*) FROM taches WHERE assignee_a = ? AND statut != 'Terminée'");
    $stmtTa->execute([$_SESSION['user_id']]);
    $nbTachesAFaire = (int)$stmtTa->fetchColumn();
} catch (PDOException $e) {
    $nbTachesAFaire = 0;
}

// Évaluation disponible ?
$aUneEvaluation = false;
try {
    $stmtEv = $pdo->prepare("SELECT COUNT(*) FROM evaluations WHERE stagiaire_id = ?");
    $stmtEv->execute([$moi['id']]);
    $aUneEvaluation = ((int)$stmtEv->fetchColumn()) > 0;
} catch (PDOException $e) {
    $aUneEvaluation = false;
}

// Attestation disponible ?
$aUneAttestation = false;
try {
    $stmtAt = $pdo->prepare("SELECT COUNT(*) FROM attestations WHERE stagiaire_id = ?");
    $stmtAt->execute([$moi['id']]);
    $aUneAttestation = ((int)$stmtAt->fetchColumn()) > 0;
} catch (PDOException $e) {
    $aUneAttestation = false;
}

// Progression du stage (dates) + prochaines tâches + présences
$progressionStage = null; $joursRestants = null;
if ($monStage && !empty($monStage['date_debut']) && !empty($monStage['date_fin'])) {
    $debut = strtotime($monStage['date_debut']); $fin = strtotime($monStage['date_fin']); $now = time();
    if ($fin > $debut) {
        $progressionStage = max(0, min(100, (int)round(($now - $debut) / ($fin - $debut) * 100)));
    }
    $joursRestants = (int)ceil(($fin - $now) / 86400);
}
$prochainesTaches = [];
try {
    $stmtPT = $pdo->prepare("SELECT titre, statut, date_echeance FROM taches WHERE assignee_a = ? AND statut != 'Terminée' ORDER BY date_echeance IS NULL, date_echeance ASC LIMIT 5");
    $stmtPT->execute([$_SESSION['user_id']]);
    $prochainesTaches = $stmtPT->fetchAll();
} catch (PDOException $e) {}
$nbPresences = 0; $nbAbsences = 0;
try {
    $stmtPr = $pdo->prepare("SELECT SUM(statut='Présent') AS p, SUM(statut='Absent') AS a FROM presences WHERE stagiaire_id = ?");
    $stmtPr->execute([$moi['id']]);
    $rowPr = $stmtPr->fetch();
    $nbPresences = (int)($rowPr['p'] ?? 0); $nbAbsences = (int)($rowPr['a'] ?? 0);
} catch (PDOException $e) {}
$navActive = 'dashboard';
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mon espace stagiaire</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>
<?php include __DIR__ . '/_nav.php'; ?>

<div class="gs-main">
    <div class="gs-hero">
        <div>
            <h2>Bonjour, <?= htmlspecialchars($moi['prenom'] ?? 'Stagiaire') ?> 👋</h2>
            <p>Voici un aperçu de votre stage<?= $monStage ? ' — ' . htmlspecialchars(str_replace('_',' ',$monStage['type_stage'] ?? '')) : '' ?>.</p>
        </div>
        <span class="hero-date"><i class="fa-regular fa-calendar me-1"></i> <?= date('d/m/Y') ?></span>
    </div>

    <?php if (!$monStage): ?>
        <div class="alert alert-primary d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span><i class="fa-solid fa-circle-info me-1"></i> Vous n'avez pas encore de stage.</span>
            <a href="<?= STAGIAIRE_URL ?>/demander_stage.php" class="btn btn-primary btn-sm">Demander un stage</a>
        </div>
    <?php elseif ($monStage['statut'] === 'Termine'): ?>
        <div class="alert alert-success d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span><i class="fa-solid fa-circle-check me-1"></i> Votre stage est terminé — retrouvez votre attestation ci-dessous.</span>
            <a href="<?= STAGIAIRE_URL ?>/demander_stage.php" class="btn btn-outline-success btn-sm">Demander un nouveau stage</a>
        </div>
    <?php endif; ?>

    <div class="row g-3">
        <div class="col-6 col-lg-3">
            <div class="stat-pro">
                <span class="ic ic-blue"><i class="fa-solid fa-briefcase"></i></span>
                <span>
                    <?php if ($monStage): ?>
                        <span class="badge <?= $monStage['statut'] === 'En_cours' ? 'bg-success' : 'bg-secondary' ?>"><?= $monStage['statut'] === 'En_cours' ? 'En cours' : 'Terminé' ?></span>
                    <?php else: ?><span class="badge bg-warning">Sans stage</span><?php endif; ?>
                    <div class="lbl">Statut du stage</div>
                </span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-pro">
                <span class="ic ic-purple"><i class="fa-solid fa-user-tie"></i></span>
                <span><span class="num"><?= htmlspecialchars(trim(($monStage['enc_nom'] ?? '').' '.($monStage['enc_prenom'] ?? '')) ?: '—') ?></span>
                <div class="lbl">Mon encadrant</div></span>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <a href="<?= STAGIAIRE_URL ?>/mes_taches.php" class="stat-pro">
                <span class="ic ic-amber"><i class="fa-solid fa-list-check"></i></span>
                <span><span class="num"><?= $nbTachesAFaire ?></span><div class="lbl">Tâches à faire</div></span>
            </a>
        </div>
        <div class="col-6 col-lg-3">
            <a href="<?= STAGIAIRE_URL ?>/deposer_rapport.php" class="stat-pro">
                <span class="ic ic-teal"><i class="fa-solid fa-file-lines"></i></span>
                <span><span class="num"><?= $nbRapports ?></span><div class="lbl">Rapport(s) déposé(s)</div></span>
            </a>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-lg-6">
            <div class="panel">
                <h6><i class="fa-solid fa-chart-line text-primary"></i> Progression de mon stage
                    <a href="<?= STAGIAIRE_URL ?>/suivi_stage.php" class="voir-tout">Suivi détaillé</a>
                </h6>
                <?php if ($monStage && $progressionStage !== null): ?>
                    <div class="prog-row">
                        <div class="top">
                            <span><?= date('d/m/Y', strtotime($monStage['date_debut'])) ?> → <?= date('d/m/Y', strtotime($monStage['date_fin'])) ?></span>
                            <span class="fw-bold"><?= $progressionStage ?>%</span>
                        </div>
                        <div class="progress"><div class="progress-bar" style="width:<?= $progressionStage ?>%"></div></div>
                    </div>
                    <p class="text-muted small mb-2">
                        <?php if ($joursRestants !== null && $joursRestants >= 0): ?>
                            <i class="fa-regular fa-hourglass-half me-1"></i> Encore <strong><?= $joursRestants ?> jour(s)</strong> avant la fin du stage.
                        <?php else: ?>
                            <i class="fa-solid fa-flag-checkered me-1"></i> Période de stage terminée.
                        <?php endif; ?>
                    </p>
                    <div class="d-flex gap-2 flex-wrap">
                        <span class="badge bg-success"><i class="fa-solid fa-check me-1"></i><?= $nbPresences ?> présence(s)</span>
                        <span class="badge bg-danger"><i class="fa-solid fa-xmark me-1"></i><?= $nbAbsences ?> absence(s)</span>
                        <?php if (!empty($monStage['sujet'])): ?><span class="badge bg-info"><?= htmlspecialchars($monStage['sujet']) ?></span><?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-mini">Aucun stage en cours pour le moment.</div>
                <?php endif; ?>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="panel">
                <h6><i class="fa-solid fa-list-check text-warning"></i> Mes prochaines tâches
                    <a href="<?= STAGIAIRE_URL ?>/mes_taches.php" class="voir-tout">Tout voir</a>
                </h6>
                <?php if (!$prochainesTaches): ?>
                    <div class="empty-mini">Aucune tâche en attente. 🎉</div>
                <?php else: foreach ($prochainesTaches as $t):
                    $enRetard = !empty($t['date_echeance']) && $t['date_echeance'] < date('Y-m-d');
                ?>
                    <div class="mini-item">
                        <i class="fa-solid <?= $t['statut'] === 'En_cours' ? 'fa-play text-primary' : 'fa-clock text-secondary' ?>"></i>
                        <div>
                            <?= htmlspecialchars($t['titre']) ?>
                            <span class="badge <?= $t['statut'] === 'En_cours' ? 'bg-primary' : 'bg-secondary' ?> ms-1"><?= $t['statut'] === 'En_cours' ? 'En cours' : 'À faire' ?></span>
                            <?php if (!empty($t['date_echeance'])): ?>
                                <div class="date <?= $enRetard ? 'retard' : '' ?>">Échéance : <?= date('d/m/Y', strtotime($t['date_echeance'])) ?><?= $enRetard ? ' — en retard' : '' ?></div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <h5 class="mt-4 mb-3 fw-bold">Mon suivi</h5>
    <div class="row g-3">
        <div class="col-6 col-md-3">
            <a href="<?= STAGIAIRE_URL ?>/suivi_stage.php" class="quick-link">
                <i class="fa-solid fa-route"></i><div>Suivi de mon stage</div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= STAGIAIRE_URL ?>/mes_taches.php" class="quick-link">
                <?php if ($nbTachesAFaire > 0): ?><span class="badge bg-danger rounded-pill badge-dot"><?= $nbTachesAFaire ?></span><?php endif; ?>
                <i class="fa-solid fa-list-check"></i><div>Mes tâches</div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= STAGIAIRE_URL ?>/deposer_rapport.php" class="quick-link">
                <i class="fa-solid fa-file-arrow-up"></i><div>Déposer mon rapport</div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= STAGIAIRE_URL ?>/mon_evaluation.php" class="quick-link">
                <i class="fa-solid fa-star"></i><div>Mon évaluation</div>
                <?php if (!$aUneEvaluation): ?><small class="text-muted">Pas encore disponible</small><?php endif; ?>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= STAGIAIRE_URL ?>/demander_stage.php" class="quick-link">
                <i class="fa-solid fa-paper-plane"></i><div>Demander un stage</div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= STAGIAIRE_URL ?>/attestation.php" class="quick-link">
                <i class="fa-solid fa-certificate"></i><div>Mon attestation</div>
                <?php if (!$aUneAttestation): ?><small class="text-muted">Pas encore disponible</small><?php endif; ?>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= STAGIAIRE_URL ?>/bilan_stage.php" class="quick-link">
                <i class="fa-solid fa-file-lines"></i><div>Bilan de mon stage</div>
            </a>
        </div>
    </div>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
