<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);
// Réservé aux encadrants : l'administration ne crée ni tâches ni présences.
header('Location: ' . ADMIN_URL . '/accueil.php');
exit;
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$date = $_GET['date'] ?? date('Y-m-d');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}

$message = "";

// Enregistrement du pointage
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $dateForm = $_POST['date_presence'] ?? $date;
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$dateForm)) {
        $dateForm = $date;
    }
    $statuts = $_POST['statut'] ?? []; // [stage_id => statut]
    $remarques = $_POST['remarque'] ?? []; // [stage_id => remarque]

    $stmt = $pdo->prepare("
        INSERT INTO presences (stagiaire_id, stage_id, date_presence, statut, remarque, enregistre_par)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE statut = VALUES(statut), remarque = VALUES(remarque), enregistre_par = VALUES(enregistre_par)
    ");

    foreach ($statuts as $stageId => $statutVal) {
        $stageId = (int)$stageId;

        // Récupérer le stagiaire_id lié à ce stage
        $s = $pdo->prepare("SELECT stagiaire_id FROM stages WHERE id = ?");
        $s->execute([$stageId]);
        $stagiaireId = (int)$s->fetchColumn();

        if ($stagiaireId <= 0) continue;
        if (!in_array($statutVal, ['Présent', 'Absent', 'Retard', 'Justifié'], true)) continue;

        $rem = trim($remarques[$stageId] ?? '');
        $stmt->execute([$stagiaireId, $stageId, $dateForm, $statutVal, $rem ?: null, $_SESSION['user_id']]);
    }

    $message = "<div class='alert alert-success'>Présences enregistrées pour le " . htmlspecialchars(date('d/m/Y', strtotime($dateForm))) . ".</div>";
    $date = $dateForm;
}

// Liste des stagiaires en cours (stages actifs, non archivés) à la date choisie
$stmt = $pdo->prepare("
    SELECT st.id AS stage_id, s.id AS stagiaire_id, s.nom, s.prenom,
           p.statut AS statut_actuel, p.remarque AS remarque_actuelle
    FROM stages st
    JOIN stagiaires s ON s.id = st.stagiaire_id
    LEFT JOIN presences p ON p.stage_id = st.id AND p.date_presence = ?
    WHERE st.statut = 'En_cours'
      AND st.archived = 0
      AND s.archived = 0
    ORDER BY s.nom, s.prenom
");
$stmt->execute([$date]);
$stagiaires = $stmt->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Pointage des présences</title>
</head>
<body>
<div class="box box-wide">

    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3">
        <h2>Pointage des présences</h2>
        <a href="<?= ADMIN_URL ?>/accueil.php" class="btn btn-secondary">Accueil</a>
    </div>

    <?= $message ?>

    <form method="GET" class="d-flex gap-2 align-items-center mb-3">
        <label>Date :</label>
        <input type="date" name="date" value="<?= htmlspecialchars($date) ?>" class="form-control" style="max-width:200px;" onchange="this.form.submit()">
        <a href="<?= ADMIN_URL ?>/presences_list.php" class="btn btn-outline-primary ms-auto">Voir l'historique</a>
    </form>

    <?php if (!$stagiaires): ?>
        <p class="text-muted text-center py-4">Aucun stagiaire en cours à cette date.</p>
    <?php else: ?>
    <form method="POST">
<?= csrf_field() ?>
        <input type="hidden" name="date_presence" value="<?= htmlspecialchars($date) ?>">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Stagiaire</th>
                    <th>Statut</th>
                    <th>Remarque</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($stagiaires as $s): ?>
                <tr>
                    <td><?= htmlspecialchars($s['nom'] . ' ' . $s['prenom']) ?></td>
                    <td>
                        <select name="statut[<?= (int)$s['stage_id'] ?>]" class="form-select statut-select">
                            <?php
                            $courant = $s['statut_actuel'] ?? 'Présent';
                            foreach (['Présent','Absent','Retard','Justifié'] as $opt):
                            ?>
                                <option value="<?= $opt ?>" <?= ($courant === $opt) ? 'selected' : '' ?>><?= $opt ?></option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                    <td>
                        <input type="text" name="remarque[<?= (int)$s['stage_id'] ?>]"
                               class="form-control" placeholder="Optionnel"
                               value="<?= htmlspecialchars($s['remarque_actuelle'] ?? '') ?>">
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
        <button type="submit" class="btn btn-primary">Enregistrer les présences</button>
    </form>
    <?php endif; ?>

</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>