<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('encadrant');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();
if (!$moi) { $moi = ensureEncadrantFiche($pdo, (int)$_SESSION['user_id']); }

$navActive = 'rapports';

// Tolère l'absence des colonnes statut/commentaire_encadrant si la migration Phase 1 n'a pas été faite
try {
    $pdo->query("SELECT statut, commentaire_encadrant FROM rapports LIMIT 1");
    $hasStatut = true;
} catch (PDOException $e) {
    $hasStatut = false;
}

$message = "";
if ($hasStatut && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $rapportId = (int)($_POST['rapport_id'] ?? 0);
    $statut = $_POST['statut'] ?? '';
    $commentaire = trim($_POST['commentaire'] ?? '');

    if (in_array($statut, ['En_attente','Valide','A_revoir'], true)) {
        // Sécurité : le rapport doit appartenir à un stage de cet encadrant
        $verif = $pdo->prepare("
            SELECT r.id FROM rapports r
            INNER JOIN stages s ON s.id = r.stage_id
            WHERE r.id = ? AND s.encadrant_id = ?
        ");
        $verif->execute([$rapportId, $moi['id']]);
        if ($verif->fetch()) {
            $pdo->prepare("UPDATE rapports SET statut = ?, commentaire_encadrant = ? WHERE id = ?")
                ->execute([$statut, $commentaire, $rapportId]);
            $message = "<div class='alert alert-success'>Rapport mis à jour.</div>";
        }
    }
}

$champsStatut = $hasStatut ? ", r.statut, r.commentaire_encadrant" : "";
$stmtR = $pdo->prepare("
    SELECT r.id, r.fichier, r.date_depot, s.nom, s.prenom $champsStatut
    FROM rapports r
    INNER JOIN stages st ON st.id = r.stage_id
    INNER JOIN stagiaires s ON s.id = r.stagiaire_id
    WHERE st.encadrant_id = ?
    ORDER BY r.date_depot DESC
");
$stmtR->execute([$moi['id']]);
$rapports = $stmtR->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Validation des rapports</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>
<div class="box box-medium">
    <div class="d-flex justify-content-between mb-3">
        <h2>Validation des rapports</h2>
    </div>

    <?php if (!$hasStatut): ?>
        <div class="alert alert-warning">
            La validation (statut + commentaire) nécessite la migration Phase 1 sur la table <code>rapports</code>
            (colonnes <code>statut</code> et <code>commentaire_encadrant</code>). En attendant, vous pouvez uniquement consulter les fichiers déposés.
        </div>
    <?php endif; ?>

    <?= $message ?>

    <?php if (!$rapports): ?>
        <p class="text-muted">Aucun rapport déposé par vos stagiaires pour le moment.</p>
    <?php else: ?>
        <?php foreach ($rapports as $r): ?>
            <div class="card mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between">
                        <h6><?= htmlspecialchars($r['nom'].' '.$r['prenom']) ?></h6>
                        <small class="text-muted"><?= htmlspecialchars(date('d/m/Y', strtotime($r['date_depot']))) ?></small>
                    </div>
                    <?php
                        // Le fichier peut manquer sur le disque (base restaurée sans le dossier uploads).
                        $fichierNom     = basename((string)$r['fichier']);
                        $fichierExiste  = $fichierNom !== '' && is_file(UPLOADS_RAPPORTS . '/' . $fichierNom);
                    ?>
                    <?php if ($fichierExiste): ?>
                        <a href="<?= UPLOADS_URL ?>/rapports/<?= rawurlencode($fichierNom) ?>" target="_blank" class="btn btn-sm btn-outline-primary mb-2">
                            Télécharger le fichier
                        </a>
                    <?php else: ?>
                        <span class="badge bg-secondary mb-2">Fichier introuvable sur le serveur</span>
                    <?php endif; ?>

                    <?php if ($hasStatut): ?>
                        <form method="POST" class="row g-2 mt-1">
<?= csrf_field() ?>
                            <input type="hidden" name="rapport_id" value="<?= (int)$r['id'] ?>">
                            <div class="col-md-3">
                                <select name="statut" class="form-select form-select-sm">
                                    <option value="En_attente" <?= ($r['statut'] ?? '')==='En_attente'?'selected':'' ?>>En attente</option>
                                    <option value="Valide" <?= ($r['statut'] ?? '')==='Valide'?'selected':'' ?>>Validé</option>
                                    <option value="A_revoir" <?= ($r['statut'] ?? '')==='A_revoir'?'selected':'' ?>>À revoir</option>
                                </select>
                            </div>
                            <div class="col-md-7">
                                <input type="text" name="commentaire" class="form-control form-control-sm"
                                       placeholder="Commentaire pour le stagiaire" value="<?= htmlspecialchars($r['commentaire_encadrant'] ?? '') ?>">
                            </div>
                            <div class="col-md-2">
                                <button class="btn btn-sm btn-primary w-100">Enregistrer</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>