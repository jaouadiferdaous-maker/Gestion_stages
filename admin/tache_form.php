<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);
// Réservé aux encadrants : l'administration ne crée ni tâches ni présences.
header('Location: ' . ADMIN_URL . '/accueil.php');
exit;
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$id = (int)($_GET['id'] ?? 0);
$tache = null;

if ($id > 0) {
    $stmt = $pdo->prepare("SELECT * FROM taches WHERE id = ?");
    $stmt->execute([$id]);
    $tache = $stmt->fetch();
    if (!$tache) {
        header('Location: ' . ADMIN_URL . '/taches_list.php');
        exit;
    }
}

$stagiaires = $pdo->query("
    SELECT id, nom, prenom FROM stagiaires WHERE archived = 0 ORDER BY nom
")->fetchAll();

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $titre         = trim($_POST['titre'] ?? '');
    $description   = trim($_POST['description'] ?? '');
    $stagiaire_id  = (int)($_POST['stagiaire_id'] ?? 0) ?: null;
    $priorite      = $_POST['priorite'] ?? 'Normale';
    $statut        = $_POST['statut'] ?? 'A_faire';
    $date_echeance = $_POST['date_echeance'] ?? null;

    if (empty($titre)) {
        $message = "<div class='alert alert-danger'>Le titre est obligatoire.</div>";
    } else {
        // Récupère le stage actif du stagiaire choisi (si applicable)
        $stage_id = null;
        if ($stagiaire_id) {
            $s = $pdo->prepare("SELECT id FROM stages WHERE stagiaire_id = ? ORDER BY id DESC LIMIT 1");
            $s->execute([$stagiaire_id]);
            $stage_id = $s->fetchColumn() ?: null;
        }

        if ($tache) {
            $stmt = $pdo->prepare("
                UPDATE taches
                SET titre=?, description=?, stagiaire_id=?, stage_id=?, priorite=?, statut=?, date_echeance=?
                WHERE id=?
            ");
            $stmt->execute([$titre, $description ?: null, $stagiaire_id, $stage_id, $priorite, $statut, $date_echeance ?: null, $id]);
        } else {
            $stmt = $pdo->prepare("
                INSERT INTO taches (titre, description, stagiaire_id, stage_id, priorite, statut, date_echeance, cree_par)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?)
            ");
            $stmt->execute([$titre, $description ?: null, $stagiaire_id, $stage_id, $priorite, $statut, $date_echeance ?: null, $_SESSION['user_id']]);
        }

        header('Location: ' . ADMIN_URL . '/taches_list.php');
        exit;
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title><?= $tache ? 'Modifier' : 'Nouvelle' ?> tâche</title>
</head>
<body>
<div class="box box-narrow">
    <h2><?= $tache ? 'Modifier la tâche' : 'Nouvelle tâche' ?></h2>

    <?= $message ?>

    <form method="POST">
<?= csrf_field() ?>
        <div class="mb-3">
            <label>Titre *</label>
            <input type="text" name="titre" class="form-control" required
                   value="<?= htmlspecialchars($tache['titre'] ?? '') ?>">
        </div>

        <div class="mb-3">
            <label>Description</label>
            <textarea name="description" class="form-control" rows="3"><?= htmlspecialchars($tache['description'] ?? '') ?></textarea>
        </div>

        <div class="mb-3">
            <label>Stagiaire concerné (optionnel)</label>
            <select name="stagiaire_id" class="form-select">
                <option value="">-- Tâche générale --</option>
                <?php foreach ($stagiaires as $s): ?>
                    <option value="<?= (int)$s['id'] ?>" <?= ((int)($tache['stagiaire_id'] ?? 0) === (int)$s['id']) ? 'selected' : '' ?>>
                        <?= htmlspecialchars($s['nom'].' '.$s['prenom']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="row">
            <div class="col-md-4 mb-3">
                <label>Priorité</label>
                <select name="priorite" class="form-select">
                    <?php foreach (['Basse','Normale','Haute'] as $p): ?>
                        <option value="<?= $p ?>" <?= (($tache['priorite'] ?? 'Normale') === $p) ? 'selected' : '' ?>><?= $p ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 mb-3">
                <label>Statut</label>
                <select name="statut" class="form-select">
                    <option value="A_faire" <?= (($tache['statut'] ?? '') === 'A_faire') ? 'selected' : '' ?>>À faire</option>
                    <option value="En_cours" <?= (($tache['statut'] ?? '') === 'En_cours') ? 'selected' : '' ?>>En cours</option>
                    <option value="Terminée" <?= (($tache['statut'] ?? '') === 'Terminée') ? 'selected' : '' ?>>Terminée</option>
                </select>
            </div>
            <div class="col-md-4 mb-3">
                <label>Échéance</label>
                <input type="date" name="date_echeance" class="form-control"
                       value="<?= htmlspecialchars($tache['date_echeance'] ?? '') ?>">
            </div>
        </div>

        <button type="submit" class="btn btn-primary w-100"><?= $tache ? 'Enregistrer' : 'Créer la tâche' ?></button>
    </form>

    <a href="<?= ADMIN_URL ?>/taches_list.php" class="btn btn-secondary w-100 mt-2">Retour</a>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>