<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);
// Consultation uniquement pour l'administration : la saisie est réservée aux encadrants.
header('Location: ' . ADMIN_URL . '/evaluations_list.php');
exit;
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stageId = (int)($_GET['stage_id'] ?? $_POST['stage_id'] ?? 0);
if ($stageId <= 0) {
    header('Location: ' . ADMIN_URL . '/evaluations_list.php');
    exit;
}

$stmt = $pdo->prepare("
    SELECT st.*, s.nom, s.prenom
    FROM stages st
    JOIN stagiaires s ON s.id = st.stagiaire_id
    WHERE st.id = ?
");
$stmt->execute([$stageId]);
$stage = $stmt->fetch();

if (!$stage) {
    header('Location: ' . ADMIN_URL . '/evaluations_list.php');
    exit;
}

$stmt2 = $pdo->prepare("SELECT * FROM evaluations WHERE stage_id = ?");
$stmt2->execute([$stageId]);
$eval = $stmt2->fetch();

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $noteTech = is_numeric($_POST['note_technique'] ?? null) ? (float)$_POST['note_technique'] : null;
    $noteComp = is_numeric($_POST['note_comportement'] ?? null) ? (float)$_POST['note_comportement'] : null;
    $noteRap  = is_numeric($_POST['note_rapport'] ?? null) ? (float)$_POST['note_rapport'] : null;
    foreach ([$noteTech, $noteComp, $noteRap] as $n) {
        if ($n !== null && ($n < 0 || $n > 20)) {
            $message = "<div class='alert alert-danger'>Les notes doivent être comprises entre 0 et 20.</div>";
            break;
        }
    }
    $commentaire = trim($_POST['commentaire'] ?? '');

    // Moyenne automatique des 3 notes disponibles
    $notesValides = array_filter([$noteTech, $noteComp, $noteRap], fn($v) => $v !== null);
    $noteGlobale = $notesValides ? round(array_sum($notesValides) / count($notesValides), 2) : null;

    if ($message !== "") {
        // notes hors limites : réafficher sans enregistrer
    } elseif ($eval) {
        $stmt3 = $pdo->prepare("
            UPDATE evaluations
            SET note_technique=?, note_comportement=?, note_rapport=?, note_globale=?, commentaire=?, evalue_par=?, date_evaluation=NOW()
            WHERE stage_id=?
        ");
        $stmt3->execute([$noteTech, $noteComp, $noteRap, $noteGlobale, $commentaire ?: null, $_SESSION['user_id'], $stageId]);
    } else {
        $stmt3 = $pdo->prepare("
            INSERT INTO evaluations (stage_id, stagiaire_id, note_technique, note_comportement, note_rapport, note_globale, commentaire, evalue_par)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt3->execute([$stageId, $stage['stagiaire_id'], $noteTech, $noteComp, $noteRap, $noteGlobale, $commentaire ?: null, $_SESSION['user_id']]);
    }

    if ($message === "") {
        header('Location: ' . ADMIN_URL . '/evaluations_list.php?annee=' . $stage['annee']);
        exit;
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Évaluer un stagiaire</title>
</head>
<body>
<div class="box box-narrow">
    <h2>Évaluer : <?= htmlspecialchars($stage['nom'].' '.$stage['prenom']) ?></h2>

    <?= $message ?>

    <form method="POST">
<?= csrf_field() ?>
        <input type="hidden" name="stage_id" value="<?= (int)$stageId ?>">

        <div class="mb-3">
            <label>Note technique (/20)</label>
            <input type="number" step="0.25" min="0" max="20" name="note_technique" class="form-control"
                   value="<?= htmlspecialchars($eval['note_technique'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label>Note comportement (/20)</label>
            <input type="number" step="0.25" min="0" max="20" name="note_comportement" class="form-control"
                   value="<?= htmlspecialchars($eval['note_comportement'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label>Note rapport (/20)</label>
            <input type="number" step="0.25" min="0" max="20" name="note_rapport" class="form-control"
                   value="<?= htmlspecialchars($eval['note_rapport'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label>Commentaire</label>
            <textarea name="commentaire" class="form-control" rows="3"><?= htmlspecialchars($eval['commentaire'] ?? '') ?></textarea>
        </div>

        <?php if ($eval && $eval['note_globale'] !== null): ?>
            <p class="text-muted">Note globale actuelle : <strong><?= $eval['note_globale'] ?>/20</strong> (moyenne auto des 3 notes)</p>
        <?php endif; ?>

        <button type="submit" class="btn btn-primary w-100">Enregistrer l'évaluation</button>
    </form>

    <a href="<?= ADMIN_URL ?>/evaluations_list.php" class="btn btn-secondary w-100 mt-2">Retour</a>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>