<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

$filtre = $_GET['statut'] ?? 'En_attente';
$valid = ['En_attente', 'Acceptée', 'Refusée', 'Toutes'];
if (!in_array($filtre, $valid, true)) $filtre = 'En_attente';

if ($filtre === 'Toutes') {
    $stmt = $pdo->query("SELECT * FROM demandes ORDER BY date_demande DESC");
} else {
    $stmt = $pdo->prepare("SELECT * FROM demandes WHERE statut = ? ORDER BY date_demande DESC");
    $stmt->execute([$filtre]);
}
$demandes = $stmt->fetchAll();

$countAttente  = (int)$pdo->query("SELECT COUNT(*) FROM demandes WHERE statut = 'En_attente'")->fetchColumn();
$countAcceptee = (int)$pdo->query("SELECT COUNT(*) FROM demandes WHERE statut = 'Acceptée'")->fetchColumn();
$countRefusee  = (int)$pdo->query("SELECT COUNT(*) FROM demandes WHERE statut = 'Refusée'")->fetchColumn();
$countTotal    = (int)$pdo->query("SELECT COUNT(*) FROM demandes")->fetchColumn();

$typeLabels = [
    'Stage_ouvrier'    => "Stage ouvrier",
    'Stage_technicien' => "Stage technicien",
    'PFE'              => "PFE",
    'Stage_ete'        => "Stage d'été",
    'Autre'            => "Autre",
];
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Demandes de stage</title>
</head>
<body>
<div class="box box-wide">

    <div class="page-header">
        <div>
            <h2><i class="fas fa-file-signature text-primary me-2"></i>Demandes de stage</h2>
            <p>Gère les candidatures reçues et déclenche la création du dossier stagiaire.</p>
        </div>
        <a href="<?= ADMIN_URL ?>/accueil.php" class="btn btn-accueil"><i class="fas fa-home"></i> Accueil</a>
    </div>

    <div class="stat-cards">
        <div class="stat-card stat-total">
            <i class="fas fa-inbox"></i>
            <h3><?= $countTotal ?></h3>
            <span>Total demandes</span>
        </div>
        <div class="stat-card stat-attente">
            <i class="fas fa-hourglass-half"></i>
            <h3><?= $countAttente ?></h3>
            <span>En attente</span>
        </div>
        <div class="stat-card stat-acceptee">
            <i class="fas fa-circle-check"></i>
            <h3><?= $countAcceptee ?></h3>
            <span>Acceptées</span>
        </div>
        <div class="stat-card stat-refusee">
            <i class="fas fa-circle-xmark"></i>
            <h3><?= $countRefusee ?></h3>
            <span>Refusées</span>
        </div>
    </div>

    <div class="tabs">
        <a href="?statut=En_attente" class="<?= $filtre==='En_attente'?'active':'' ?>">
            En attente <span class="count"><?= $countAttente ?></span>
        </a>
        <a href="?statut=Acceptée" class="<?= $filtre==='Acceptée'?'active':'' ?>">
            Acceptées <span class="count"><?= $countAcceptee ?></span>
        </a>
        <a href="?statut=Refusée" class="<?= $filtre==='Refusée'?'active':'' ?>">
            Refusées <span class="count"><?= $countRefusee ?></span>
        </a>
        <a href="?statut=Toutes" class="<?= $filtre==='Toutes'?'active':'' ?>">
            Toutes <span class="count"><?= $countTotal ?></span>
        </a>
    </div>

    <?php if (!$demandes): ?>
        <div class="empty-state">
            <i class="fas fa-inbox"></i>
            Aucune demande <?= $filtre !== 'Toutes' ? 'dans cette catégorie' : '' ?> pour le moment.
        </div>
    <?php else: ?>
    <div class="table-responsive">
    <table class="table table-hover align-middle">
        <thead>
            <tr>
                <th>Date</th>
                <th>Candidat</th>
                <th>Établissement</th>
                <th>Type</th>
                <th>Statut</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($demandes as $d):
            $initiales = mb_strtoupper(mb_substr($d['prenom'], 0, 1) . mb_substr($d['nom'], 0, 1));
            $cls = $d['statut']==='En_attente' ? 'st-attente' : ($d['statut']==='Acceptée' ? 'st-acceptee' : 'st-refusee');
            $typeLabel = $typeLabels[$d['type_stage']] ?? str_replace('_', ' ', (string)$d['type_stage']);
        ?>
            <tr>
                <td><?= htmlspecialchars(date('d/m/Y', strtotime($d['date_demande']))) ?></td>
                <td>
                    <div class="nom-cell">
                        <div class="avatar"><?= htmlspecialchars($initiales) ?></div>
                        <div>
                            <div class="fw-semibold">
                                <?= htmlspecialchars($d['nom'].' '.$d['prenom']) ?>
                                <?php if (!empty($d['stagiaire_id'])): ?>
                                    <span class="badge bg-primary" title="Stagiaire déjà inscrit">Déjà inscrit</span>
                                <?php endif; ?>
                            </div>
                            <div class="text-muted"><?= htmlspecialchars($d['email']) ?></div>
                        </div>
                    </div>
                </td>
                <td><?= htmlspecialchars($d['etablissement'] ?? '-') ?></td>
                <td><span class="type-pill"><?= htmlspecialchars($typeLabel) ?></span></td>
                <td><span class="status-pill <?= $cls ?>"><?= htmlspecialchars($d['statut']) ?></span></td>
                <td>
                    <div class="d-flex gap-1 flex-wrap">
                    <?php if ($d['statut'] === 'En_attente'): ?>
                        <a href="<?= ADMIN_URL ?>/demande_traiter.php?id=<?= (int)$d['id'] ?>&action=accepter&csrf=<?= csrf_token() ?>"
                           class="btn btn-sm btn-success"
                           onclick="return confirm('Accepter cette demande ?');">
                           <i class="fas fa-check"></i> Accepter
                        </a>
                        <a href="<?= ADMIN_URL ?>/demande_traiter.php?id=<?= (int)$d['id'] ?>&action=refuser&csrf=<?= csrf_token() ?>"
                           class="btn btn-sm btn-danger"
                           onclick="return confirm('Refuser cette demande ?');">
                           <i class="fas fa-xmark"></i> Refuser
                        </a>
                    <?php else: ?>
                        <span class="text-muted small align-self-center">Traitée</span>
                    <?php endif; ?>
                        <a href="<?= ADMIN_URL ?>/demande_details.php?id=<?= (int)$d['id'] ?>" class="btn btn-sm btn-outline-secondary">
                           <i class="fas fa-eye"></i>
                        </a>
                    </div>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </div>
    <?php endif; ?>

</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>