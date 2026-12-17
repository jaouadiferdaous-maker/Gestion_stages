<?php
/**
 * demander_stage.php — un stagiaire déjà inscrit (compte créé via
 * register.php) mais sans stage actif peut soumettre une demande de
 * stage au RH. La demande atterrit dans admin/demande_list.php comme
 * les demandes externes, mais est marquée via `demandes.stagiaire_id`
 * (migration requise, voir migration_demandes_stagiaire_id.sql) — ce
 * qui permet à demande_traiter.php de créer directement le stage à
 * l'acceptation, sans repasser par la création de fiche stagiaire
 * (elle existe déjà).
 */

require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('stagiaire');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureStagiaireFiche($pdo, (int)$_SESSION['user_id']); }

$message = "";

/* Stage déjà en cours ? */
$stmtActif = $pdo->prepare("SELECT id FROM stages WHERE stagiaire_id = ? AND statut = 'En_cours' AND archived = 0 LIMIT 1");
$stmtActif->execute([$moi['id']]);
$aUnStageActif = (bool)$stmtActif->fetch();

/* Colonne stagiaire_id disponible ? (tolère l'absence de migration) */
try {
    $pdo->query("SELECT stagiaire_id FROM demandes LIMIT 1");
    $colonneDispo = true;
} catch (PDOException $e) {
    $colonneDispo = false;
}

$typesValides = ['Stage_ouvrier', 'Stage_technicien', 'PFE', 'Stage_ete', 'Autre'];
$typeLabels = [
    'Stage_ouvrier'    => "Stage ouvrier",
    'Stage_technicien' => "Stage technicien",
    'PFE'              => "PFE",
    'Stage_ete'        => "Stage d'été",
    'Autre'            => "Autre",
];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $colonneDispo && !$aUnStageActif) {
    $typeStage = $_POST['type_stage'] ?? '';
    $dateDebut = $_POST['date_debut_souhaitee'] ?? '';
    $dateFin   = $_POST['date_fin_souhaitee'] ?? '';
    $texte     = trim($_POST['message'] ?? '');

    if (!in_array($typeStage, $typesValides, true)) {
        $message = "<div class='alert alert-danger'>Type de stage invalide.</div>";
    } elseif ($dateDebut !== '' && $dateFin !== '' && $dateFin < $dateDebut) {
        $message = "<div class='alert alert-danger'>La date de fin doit être après la date de début.</div>";
    } else {
        $pdo->prepare("
            INSERT INTO demandes
                (stagiaire_id, nom, prenom, email, telephone, etablissement, specialite,
                 type_stage, date_debut_souhaitee, date_fin_souhaitee, message, statut)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'En_attente')
        ")->execute([
            $moi['id'], $moi['nom'], $moi['prenom'], $moi['email'], $moi['telephone'],
            $moi['etablissement'], $moi['specialite'], $typeStage,
            $dateDebut ?: null, $dateFin ?: null, $texte ?: null,
        ]);
        $message = "<div class='alert alert-success'>Demande envoyée au service RH. Vous serez notifié une fois traitée.</div>";
    }
}

/* Mes demandes passées / en cours */
$mesDemandes = [];
if ($colonneDispo) {
    $stmtD = $pdo->prepare("SELECT * FROM demandes WHERE stagiaire_id = ? ORDER BY date_demande DESC");
    $stmtD->execute([$moi['id']]);
    $mesDemandes = $stmtD->fetchAll();
}

$aUneDemandeEnAttente = false;
foreach ($mesDemandes as $d) {
    if ($d['statut'] === 'En_attente') {
        $aUneDemandeEnAttente = true;
        break;
    }
}
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Demander un stage</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>
<?php $navActive = 'demande'; include __DIR__ . '/_nav.php'; ?>
<div class="box box-medium">
    <div class="d-flex justify-content-between mb-3">
        <h2>Demander un stage</h2>
        <a href="<?= STAGIAIRE_URL ?>/dashboard_stagiaire.php" class="btn btn-secondary">Retour</a>
    </div>

    <?= $message ?>

    <?php if (!$colonneDispo): ?>
        <div class="alert alert-warning">
            Cette fonctionnalité nécessite une petite mise à jour de la base de données côté RH
            (colonne <code>stagiaire_id</code> sur la table <code>demandes</code>). Contactez le service RH.
        </div>
    <?php elseif ($aUnStageActif): ?>
        <div class="alert alert-info">Vous avez déjà un stage en cours — aucune nouvelle demande n'est nécessaire.</div>
    <?php elseif ($aUneDemandeEnAttente): ?>
        <div class="alert alert-warning">Votre demande est en attente de traitement par le service RH.</div>
    <?php else: ?>
        <p class="text-muted">
            Vous n'avez pas encore de stage. Remplissez ce formulaire pour en faire la demande auprès du RH.
        </p>
        <form method="POST">
<?= csrf_field() ?>
            <div class="mb-3">
                <label>Type de stage souhaité</label>
                <select name="type_stage" class="form-select" required>
                    <option value="">-- Choisir --</option>
                    <?php foreach ($typeLabels as $val => $label): ?>
                        <option value="<?= htmlspecialchars($val) ?>"><?= htmlspecialchars($label) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label>Date de début souhaitée</label>
                    <input type="date" name="date_debut_souhaitee" class="form-control">
                </div>
                <div class="col-md-6 mb-3">
                    <label>Date de fin souhaitée</label>
                    <input type="date" name="date_fin_souhaitee" class="form-control">
                </div>
            </div>
            <div class="mb-3">
                <label>Message (facultatif)</label>
                <textarea name="message" class="form-control" rows="3" placeholder="Précisions sur le poste souhaité, disponibilités..."></textarea>
            </div>
            <button class="btn btn-primary w-100">Envoyer la demande</button>
        </form>
    <?php endif; ?>

    <?php if ($mesDemandes): ?>
        <hr>
        <h5>Mes demandes</h5>
        <ul class="list-group">
            <?php foreach ($mesDemandes as $d):
                $cls = $d['statut']==='En_attente' ? 'st-attente' : ($d['statut']==='Acceptée' ? 'st-acceptee' : 'st-refusee');
            ?>
                <li class="list-group-item d-flex justify-content-between align-items-center">
                    <span><?= htmlspecialchars($typeLabels[$d['type_stage']] ?? $d['type_stage']) ?></span>
                    <span>
                        <span class="status-pill <?= $cls ?>"><?= htmlspecialchars($d['statut']) ?></span>
                        <small class="text-muted ms-2"><?= htmlspecialchars(date('d/m/Y', strtotime($d['date_demande']))) ?></small>
                    </span>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>