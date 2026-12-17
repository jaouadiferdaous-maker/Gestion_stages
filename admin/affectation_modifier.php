<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stageId = (int)($_GET['stage_id'] ?? $_POST['stage_id'] ?? 0);
if ($stageId <= 0) {
    header('Location: ' . ADMIN_URL . '/affectations_list.php');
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
    header('Location: ' . ADMIN_URL . '/affectations_list.php');
    exit;
}

$encadrants = $pdo->query("SELECT id, nom, prenom FROM encadrants ORDER BY nom")->fetchAll();
$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nouvelEncadrant = (int)($_POST['encadrant_id'] ?? 0) ?: null;
    $ancienEncadrant = $stage['encadrant_id'];

    try {
        $pdo->beginTransaction();

        $pdo->prepare("UPDATE stages SET encadrant_id = ? WHERE id = ?")
            ->execute([$nouvelEncadrant, $stageId]);

        $pdo->prepare("
            INSERT INTO affectations (stage_id, stagiaire_id, ancien_encadrant_id, nouvel_encadrant_id, affecte_par)
            VALUES (?, ?, ?, ?, ?)
        ")->execute([$stageId, $stage['stagiaire_id'], $ancienEncadrant, $nouvelEncadrant, $_SESSION['user_id']]);

        $pdo->commit();
        header('Location: ' . ADMIN_URL . '/affectations_list.php?annee=' . $stage['annee']);
        exit;

    } catch (PDOException $e) {
        $pdo->rollBack();
        $message = "<div class='alert alert-danger'>Erreur : " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Affecter un encadrant</title>
</head>
<body>
<div class="box box-narrow">
    <h2>Affecter un encadrant</h2>
    <p class="text-muted">Stagiaire : <strong><?= htmlspecialchars($stage['nom'].' '.$stage['prenom']) ?></strong></p>

    <?= $message ?>

    <form method="POST">
<?= csrf_field() ?>
        <input type="hidden" name="stage_id" value="<?= (int)$stageId ?>">

        <div class="mb-3">
            <label>Encadrant</label>
            <select name="encadrant_id" class="form-select">
                <option value="">-- Aucun --</option>
                <?php foreach ($encadrants as $e): ?>
                    <option value="<?= (int)$e['id'] ?>" <?= ((int)$stage['encadrant_id'] === (int)$e['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($e['nom'].' '.$e['prenom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <button type="submit" class="btn btn-primary w-100">Enregistrer</button>
    </form>

    <a href="<?= ADMIN_URL ?>/affectations_list.php" class="btn btn-secondary w-100 mt-2">Annuler</a>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>