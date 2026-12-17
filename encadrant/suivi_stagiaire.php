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
    SELECT st.*, s.id AS stagiaire_pk, s.nom, s.prenom, s.email, s.telephone, s.user_id AS stagiaire_user_id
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

$navActive = 'stagiaires';
$message = "";

// Ajout d'une tâche
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'ajouter_tache') {
    $titre = trim($_POST['titre'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $echeance = $_POST['date_echeance'] ?? null;

    if ($titre === '') {
        $message = "<div class='alert alert-danger'>Le titre de la tâche est obligatoire.</div>";
    } elseif (!$stage['stagiaire_user_id']) {
        $message = "<div class='alert alert-warning'>Ce stagiaire n'a pas encore de compte de connexion : la tâche ne peut pas lui être assignée.</div>";
    } else {
        $stmtIns = $pdo->prepare("
            INSERT INTO taches (titre, description, stagiaire_id, stage_id, assignee_a, statut, date_echeance, cree_par, created_at)
            VALUES (?, ?, ?, ?, ?, 'A_faire', ?, ?, NOW())
        ");
        $stmtIns->execute([
            $titre, $description, $stage['stagiaire_pk'], $stage['id'],
            $stage['stagiaire_user_id'], $echeance ?: null, $_SESSION['user_id']
        ]);
        $message = "<div class='alert alert-success'>Tâche ajoutée.</div>";
    }
}

// Le statut (À faire / En cours / Terminée) est mis à jour par le
// stagiaire lui-même depuis son espace — l'encadrant consulte seulement.

$stmtT = $pdo->prepare("SELECT * FROM taches WHERE stage_id = ? ORDER BY FIELD(statut,'A_faire','En_cours','Terminée'), date_echeance IS NULL, date_echeance ASC");
$stmtT->execute([$stage['id']]);
$taches = $stmtT->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Suivi — <?= htmlspecialchars($stage['nom'].' '.$stage['prenom']) ?></title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>
<div class="box box-medium">
    <div class="d-flex justify-content-between mb-3">
        <h2><?= htmlspecialchars($stage['nom'].' '.$stage['prenom']) ?></h2>
        <div>
            <a href="<?= ENCADRANT_URL ?>/evaluer_stagiaire.php?id=<?= (int)$stage['id'] ?>" class="btn btn-warning">Évaluer</a>
            <a href="<?= ENCADRANT_URL ?>/mes_stagiaires.php" class="btn btn-secondary">Retour à la liste</a>
        </div>
    </div>

    <p class="text-muted">
        <?= htmlspecialchars(str_replace('_',' ',$stage['type_stage'])) ?> —
        <?= $stage['date_debut'] ? htmlspecialchars(date('d/m/Y', strtotime($stage['date_debut']))) : '-' ?>
        au <?= $stage['date_fin'] ? htmlspecialchars(date('d/m/Y', strtotime($stage['date_fin']))) : '-' ?>
        — <?= htmlspecialchars($stage['email']) ?>
    </p>

    <?= $message ?>

    <h5 class="mt-4">Assigner une nouvelle tâche</h5>
    <form method="POST" class="row g-2 mb-4">
<?= csrf_field() ?>
        <input type="hidden" name="action" value="ajouter_tache">
        <div class="col-md-5">
            <input type="text" name="titre" class="form-control" placeholder="Titre de la tâche" required>
        </div>
        <div class="col-md-5">
            <input type="text" name="description" class="form-control" placeholder="Description (facultatif)">
        </div>
        <div class="col-md-2">
            <input type="date" name="date_echeance" class="form-control">
        </div>
        <div class="col-12">
            <button class="btn btn-primary">Ajouter la tâche</button>
        </div>
    </form>

    <h5>Tâches assignées</h5>
    <?php if (!$taches): ?>
        <p class="text-muted">Aucune tâche pour ce stagiaire.</p>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($taches as $t): ?>
                <div class="list-group-item d-flex justify-content-between align-items-center">
                    <div>
                        <strong><?= htmlspecialchars($t['titre']) ?></strong>
                        <?php if (!empty($t['description'])): ?><br><small class="text-muted"><?= htmlspecialchars($t['description']) ?></small><?php endif; ?>
                        <?php if (!empty($t['date_echeance'])): ?><br><small class="text-muted">Échéance : <?= htmlspecialchars(date('d/m/Y', strtotime($t['date_echeance']))) ?></small><?php endif; ?>
                    </div>
                    <?php
                        $badgeStatut = ['A_faire' => 'secondary', 'En_cours' => 'primary', 'Terminée' => 'success'];
                        $labelStatut = ['A_faire' => 'À faire', 'En_cours' => 'En cours', 'Terminée' => 'Terminée'];
                    ?>
                    <span class="badge bg-<?= $badgeStatut[$t['statut']] ?? 'secondary' ?>" title="C'est le stagiaire qui met à jour ce statut">
                        <?= $labelStatut[$t['statut']] ?? htmlspecialchars($t['statut']) ?>
                    </span>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>