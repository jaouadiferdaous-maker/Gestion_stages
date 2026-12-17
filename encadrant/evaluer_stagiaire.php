<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('encadrant');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();
if (!$moi) { $moi = ensureEncadrantFiche($pdo, (int)$_SESSION['user_id']); }

$stageId = (int)($_GET['id'] ?? 0);

// Sécurité : le stage doit appartenir à cet encadrant
$stmtS = $pdo->prepare("
    SELECT st.*, s.id AS stagiaire_pk, s.nom, s.prenom
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    WHERE st.id = ? AND st.encadrant_id = ?
");
$stmtS->execute([$stageId, $moi['id']]);
$stage = $stmtS->fetch();

if (!$stage) {
    header('Location: ' . ENCADRANT_URL . '/mes_stagiaires.php');
    exit;
}

$navActive = 'evaluations';
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $noteTech = (float)($_POST['note_technique'] ?? 0);
    $noteComp = (float)($_POST['note_comportement'] ?? 0);
    $noteRap = (float)($_POST['note_rapport'] ?? 0);
    $noteGlobale = (float)($_POST['note_globale'] ?? 0);
    $commentaire = trim($_POST['commentaire'] ?? '');

    $valide = true;
    foreach ([$noteTech, $noteComp, $noteRap, $noteGlobale] as $n) {
        if ($n < 0 || $n > 20) { $valide = false; }
    }

    if (!$valide) {
        $message = "<div class='alert alert-danger'>Toutes les notes doivent être comprises entre 0 et 20.</div>";
    } else {
        // evaluations.stage_id est UNIQUE : on crée ou on met à jour
        $stmtIns = $pdo->prepare("
            INSERT INTO evaluations (stage_id, stagiaire_id, note_technique, note_comportement, note_rapport, note_globale, commentaire, evalue_par, date_evaluation)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE
                note_technique = VALUES(note_technique),
                note_comportement = VALUES(note_comportement),
                note_rapport = VALUES(note_rapport),
                note_globale = VALUES(note_globale),
                commentaire = VALUES(commentaire),
                evalue_par = VALUES(evalue_par),
                date_evaluation = NOW()
        ");
        $stmtIns->execute([
            $stage['id'], $stage['stagiaire_pk'],
            $noteTech, $noteComp, $noteRap, $noteGlobale,
            $commentaire, $_SESSION['user_id']
        ]);
        $message = "<div class='alert alert-success'>Évaluation enregistrée.</div>";
    }
}

$stmtE = $pdo->prepare("SELECT * FROM evaluations WHERE stage_id = ?");
$stmtE->execute([$stage['id']]);
$evalExistante = $stmtE->fetch();
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Évaluer — <?= htmlspecialchars($stage['nom'].' '.$stage['prenom']) ?></title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>
<div class="box box-narrow">
    <div class="d-flex justify-content-between mb-3">
        <h2>Évaluer <?= htmlspecialchars($stage['nom'].' '.$stage['prenom']) ?></h2>
        <a href="<?= ENCADRANT_URL ?>/suivi_stagiaire.php?id=<?= (int)$stage['id'] ?>" class="btn btn-secondary">Retour au suivi</a>
    </div>

    <?= $message ?>

    <?php if ($evalExistante): ?>
        <div class="alert alert-info">Une évaluation existe déjà pour ce stage. L'enregistrer à nouveau la remplacera.</div>
    <?php endif; ?>

    <form method="POST">
<?= csrf_field() ?>
        <div class="mb-3">
            <label>Note technique (/20)</label>
            <input type="number" step="0.25" min="0" max="20" name="note_technique" class="form-control"
                   value="<?= htmlspecialchars($evalExistante['note_technique'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label>Comportement (/20)</label>
            <input type="number" step="0.25" min="0" max="20" name="note_comportement" class="form-control"
                   value="<?= htmlspecialchars($evalExistante['note_comportement'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label>Rapport de stage (/20)</label>
            <input type="number" step="0.25" min="0" max="20" name="note_rapport" class="form-control"
                   value="<?= htmlspecialchars($evalExistante['note_rapport'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label>Note globale (/20)</label>
            <input type="number" step="0.25" min="0" max="20" name="note_globale" class="form-control"
                   value="<?= htmlspecialchars($evalExistante['note_globale'] ?? '') ?>" required>
        </div>
        <div class="mb-3">
            <label>Commentaire</label>
            <textarea name="commentaire" class="form-control" rows="4"><?= htmlspecialchars($evalExistante['commentaire'] ?? '') ?></textarea>
        </div>
        <button class="btn btn-primary w-100"><?= $evalExistante ? 'Mettre à jour l\'évaluation' : 'Enregistrer l\'évaluation' ?></button>
    </form>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>