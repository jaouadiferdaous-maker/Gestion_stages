<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('stagiaire');

$stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureStagiaireFiche($pdo, (int)$_SESSION['user_id']); }

$stmtA = $pdo->prepare("
    SELECT a.*, s.type_stage, s.date_debut, s.date_fin, s.sujet, s.titre AS titre_stage
    FROM attestations a
    INNER JOIN stages s ON s.id = a.stage_id
    WHERE a.stagiaire_id = ?
    ORDER BY a.date_generation DESC
    LIMIT 1
");
$stmtA->execute([$moi['id']]);
$monAttestation = $stmtA->fetch();
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Mon attestation de stage</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body class="attestation-page">

<div class="top-bar">
    <h2>Mon attestation de stage</h2>
    <div>
        <a href="<?= STAGIAIRE_URL ?>/dashboard_stagiaire.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Retour</a>
        <?php if ($monAttestation): ?>
            <button onclick="window.print()" class="btn btn-primary"><i class="fas fa-print"></i> Imprimer</button>
        <?php endif; ?>
    </div>
</div>

<?php if (!$monAttestation): ?>
    <div class="empty-box">
        <i class="fas fa-file-circle-exclamation"></i>
        Votre attestation n'est pas encore disponible.<br>
        Elle apparaît automatiquement ici dès que le service RH marque votre stage comme « Terminé ».
    </div>
<?php else:
    $nomComplet = $moi["nom"]." ".$moi["prenom"];
    $cin = $moi["cin"];
    $debut = date("d/m/Y", strtotime($monAttestation["date_debut"]));
    $fin   = date("d/m/Y", strtotime($monAttestation["date_fin"]));
    $dateGen = date("d/m/Y", strtotime($monAttestation["date_generation"]));
    $typeStage = $monAttestation['type_stage'] ?? null;
?>

<div class="attestation-wrap">
<div class="attestation">
  <div class="attestation-inner">

    <div class="attestation-header">
      <img src="<?= BASE_URL ?>/assets/img/eleonetech.png" alt="Eleonetech">
      <div class="header-right">
        <div class="ref">Réf. N° <?= htmlspecialchars($monAttestation['numero']) ?></div>
        <div>Bizerte, le <?= $dateGen ?></div>
      </div>
    </div>

    <div class="attestation-title-wrap">
      <div class="attestation-title">Attestation de Stage</div>
    </div>

    <div class="attestation-body">
      <div class="attestation-content">
        <p>
          Je soussigné Mr. <strong>Anis Dalmeni</strong>, Directeur des Ressources Humaines
          de la société <strong>Eleonetech</strong>, atteste par la présente que :
        </p>

        <p>
          Mr./Mme <strong><?= htmlspecialchars($nomComplet) ?></strong>
          <?php if (!empty($cin)): ?>
            , titulaire de la Carte d'Identité Nationale n° <strong><?= htmlspecialchars($cin) ?></strong>,
          <?php endif; ?>
          a effectué au sein de notre société un
          <strong><?= htmlspecialchars($typeStage ? str_replace('_', ' ', $typeStage) : 'stage') ?></strong>
          <?php if (!empty($monAttestation['titre_stage']) || !empty($monAttestation['sujet'])): ?>
              portant sur « <?= htmlspecialchars($monAttestation['titre_stage'] ?: $monAttestation['sujet']) ?> »
          <?php endif; ?>,
          durant la période allant du <strong><?= $debut ?></strong> au <strong><?= $fin ?></strong>.
        </p>

        <p>
          Durant cette période, le/la stagiaire a fait preuve de sérieux et d'assiduité
          dans les missions qui lui ont été confiées.
        </p>

        <p>
          La présente attestation est délivrée à l'intéressé(e) pour servir et valoir
          ce que de droit.
        </p>
      </div>

      <div class="stamp-row">
        <div ></div>
        <div ><br></div>
        <div class="signature">
          <div class="line">
            <strong>Anis Dalmeni</strong>
            <span>Directeur des Ressources Humaines</span>
          </div>
        </div>
      </div>
    </div>

    <div class="attestation-footer">
      Eleonetech — Bizerte, Tunisie — Contact.onetech@onetech-group.com — tél°: +216 39 140 000
    </div>

  </div>
</div>
</div>
<?php endif; ?>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>