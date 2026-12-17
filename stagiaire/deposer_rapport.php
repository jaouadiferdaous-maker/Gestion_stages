<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('stagiaire');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureStagiaireFiche($pdo, (int)$_SESSION['user_id']); }

// Stage concerné : le stage en cours, ou à défaut le plus récent
$stmtS = $pdo->prepare("
    SELECT * FROM stages
    WHERE stagiaire_id = ?
    ORDER BY (statut = 'En_cours') DESC, id DESC
    LIMIT 1
");
$stmtS->execute([$moi['id']]);
$monStage = $stmtS->fetch();

$message = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!$monStage) {
        $message = "<div class='alert alert-danger'>Aucun stage n'est encore enregistré pour votre compte : impossible de déposer un rapport.</div>";
    } elseif (!isset($_FILES['fichier']) || $_FILES['fichier']['error'] !== UPLOAD_ERR_OK) {
        $message = "<div class='alert alert-danger'>Veuillez sélectionner un fichier valide.</div>";
    } else {
        $ext = strtolower(pathinfo($_FILES['fichier']['name'], PATHINFO_EXTENSION));
        $extsAutorisees = ['pdf', 'doc', 'docx'];

        if (!in_array($ext, $extsAutorisees, true)) {
            $message = "<div class='alert alert-danger'>Format non autorisé. Utilisez PDF, DOC ou DOCX.</div>";
        } elseif ($_FILES['fichier']['size'] > 10 * 1024 * 1024) { // 10 Mo max
            $message = "<div class='alert alert-danger'>Fichier trop volumineux (max 10 Mo).</div>";
        } else {
            if (!is_dir(UPLOADS_RAPPORTS)) {
                mkdir(UPLOADS_RAPPORTS, 0755, true);
            }

            $nomFichier = 'stage_' . $monStage['id'] . '_' . time() . '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', pathinfo($_FILES['fichier']['name'], PATHINFO_FILENAME)) . '.' . $ext;
            $cheminComplet = UPLOADS_RAPPORTS . '/' . $nomFichier;

            if (move_uploaded_file($_FILES['fichier']['tmp_name'], $cheminComplet)) {
                // rapports.stage_id est UNIQUE : un seul rapport par stage.
                // On insère au premier dépôt, on remplace ensuite (nouvelle version = même stage).
                try {
                    $stmtIns = $pdo->prepare("
                        INSERT INTO rapports (stage_id, stagiaire_id, fichier, date_depot)
                        VALUES (?, ?, ?, NOW())
                        ON DUPLICATE KEY UPDATE fichier = VALUES(fichier), date_depot = NOW(),
                            statut = 'En_attente', commentaire_encadrant = NULL
                    ");
                    $stmtIns->execute([$monStage['id'], $moi['id'], $nomFichier]);

                    // Si un ancien fichier existait sous un autre nom, on nettoie le disque
                    $message = "<div class='alert alert-success'>Rapport déposé avec succès.</div>";
                } catch (PDOException $e) {
                    error_log("Erreur dépôt rapport : " . $e->getMessage());
                    $message = "<div class='alert alert-danger'>Erreur lors de l'enregistrement du rapport. Contactez le service RH.</div>";
                }
            } else {
                $message = "<div class='alert alert-danger'>Erreur lors de l'envoi du fichier.</div>";
            }
        }
    }
}

// Rapport déjà déposé pour ce stagiaire (un seul, car stage_id est unique dans rapports)
$mesRapports = [];
try {
    $stmtR = $pdo->prepare("SELECT * FROM rapports WHERE stagiaire_id = ? ORDER BY date_depot DESC");
    $stmtR->execute([$moi['id']]);
    $mesRapports = $stmtR->fetchAll();
} catch (PDOException $e) {
    $mesRapports = [];
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Déposer un rapport</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>
<?php $navActive = 'rapport'; include __DIR__ . '/_nav.php'; ?>
<div class="box box-medium">
    <div class="d-flex justify-content-between mb-3">
        <h2>Déposer un rapport</h2>
        <a href="<?= STAGIAIRE_URL ?>/dashboard_stagiaire.php" class="btn btn-secondary">Retour</a>
    </div>

    <?= $message ?>

    <?php if (!$monStage): ?>
        <div class="alert alert-warning">Aucun stage n'est encore enregistré pour votre compte. Le dépôt de rapport sera disponible une fois votre stage créé par le service RH.</div>
    <?php else: ?>
        <p class="text-muted">
            Stage concerné : <strong><?= htmlspecialchars(str_replace('_', ' ', $monStage['type_stage'])) ?> — <?= htmlspecialchars($monStage['annee']) ?></strong><br>
            Le dépôt d'un nouveau fichier remplace automatiquement le précédent.
        </p>

        <form method="POST" enctype="multipart/form-data">
<?= csrf_field() ?>
            <div class="mb-3">
                <label>Fichier (PDF, DOC, DOCX — max 10 Mo)</label>
                <input type="file" name="fichier" class="form-control" accept=".pdf,.doc,.docx" required>
            </div>
            <button type="submit" class="btn btn-primary w-100">Envoyer le rapport</button>
        </form>
    <?php endif; ?>

    <hr>
    <h5>Mon rapport</h5>
    <?php if (!$mesRapports): ?>
        <p class="text-muted">Aucun rapport déposé pour le moment.</p>
    <?php else: ?>
        <ul class="list-group">
            <?php foreach ($mesRapports as $r): ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span><?= htmlspecialchars($r['fichier']) ?></span>
                    <span>
                        <?php if (array_key_exists('statut', $r)): ?>
                            <?php
                                $badge = ['En_attente' => 'secondary', 'Valide' => 'success', 'A_revoir' => 'danger'][$r['statut']] ?? 'secondary';
                            ?>
                            <span class="badge bg-<?= $badge ?> me-2"><?= htmlspecialchars(str_replace('_', ' ', $r['statut'])) ?></span>
                        <?php endif; ?>
                        <small class="text-muted"><?= htmlspecialchars(date('d/m/Y', strtotime($r['date_depot']))) ?></small>
                    </span>
                </li>
                <?php if (array_key_exists('commentaire_encadrant', $r) && !empty($r['commentaire_encadrant'])): ?>
                    <li class="list-group-item bg-light">
                        <small><strong>Commentaire de l'encadrant :</strong> <?= htmlspecialchars($r['commentaire_encadrant']) ?></small>
                    </li>
                <?php endif; ?>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>