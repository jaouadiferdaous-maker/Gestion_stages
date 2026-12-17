<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
checkRole(['admin', 'rh']);
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }
require_once "../includes/connexion.php";

/* =========================
   1) Liste des stagiaires (non archivés)
   ========================= */
$stagiaires = $pdo->query("
  SELECT id, nom, prenom, cin
  FROM stagiaires
  WHERE archived = 0
  ORDER BY nom, prenom
")->fetchAll();

$selected = null;
$selectedId = (int)($_POST["stagiaire_id"] ?? 0);

/* =========================
   2) Stagiaire sélectionné
   (dernier stage NON archivé)
   ========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST" && $selectedId > 0) {
  $stmt = $pdo->prepare("
    SELECT
      sg.id,
      sg.nom,
      sg.prenom,
      sg.cin,
      st.id AS stage_id,
      st.statut AS stage_statut,
      st.date_debut,
      st.date_fin,
      st.type_stage
    FROM stagiaires sg
    LEFT JOIN stages st
      ON st.stagiaire_id = sg.id
     AND st.archived = 0
     AND st.id = (
        SELECT s2.id
        FROM stages s2
        WHERE s2.stagiaire_id = sg.id
          AND s2.archived = 0
        ORDER BY s2.date_debut DESC, s2.id DESC
        LIMIT 1
     )
    WHERE sg.id = ?
    LIMIT 1
  ");
  $stmt->execute([$selectedId]);
  $selected = $stmt->fetch();
}

// Attestation uniquement pour un stage terminé : on enregistre la ligne
// `attestations` (si absente) pour qu'elle apparaisse aussi côté stagiaire,
// et on utilise son numéro officiel comme référence.
$reference = '';
$stageNonTermine = false;
if ($selected && !empty($selected['stage_id'])) {
  if ($selected['stage_statut'] !== 'Termine') {
    $stageNonTermine = true;
  } else {
    $chk = $pdo->prepare("SELECT numero FROM attestations WHERE stage_id = ?");
    $chk->execute([$selected['stage_id']]);
    $reference = (string)$chk->fetchColumn();
    if ($reference === '') {
      $reference = date('Y') . '-' . str_pad((string)$selected['stage_id'], 4, '0', STR_PAD_LEFT);
      $pdo->prepare("INSERT INTO attestations (numero, stage_id, stagiaire_id) VALUES (?, ?, ?)")
          ->execute([$reference, $selected['stage_id'], $selected['id']]);
    }
  }
}
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Attestation de stage</title>

</head>

<body class="attestation-page">

<div class="card">
  <div class="card-header"><i class="fas fa-file-signature"></i> Imprimer une attestation</div>
  <div class="card-body">
    <form method="POST" class="controls">
<?= csrf_field() ?>
      <strong>Stagiaire :</strong>

      <select name="stagiaire_id" required>
        <option value="">-- Choisir --</option>
        <?php foreach ($stagiaires as $s): ?>
          <option value="<?= (int)$s["id"] ?>" <?= $selectedId === (int)$s["id"] ? "selected" : "" ?>>
            <?= htmlspecialchars($s["nom"]." ".$s["prenom"]." (CIN: ".$s["cin"].")") ?>
          </option>
        <?php endforeach; ?>
      </select>

      <button type="submit" class="btn btn-primary"><i class="fas fa-eye"></i> Afficher</button>
      <a class="btn btn-secondary" href="<?= BASE_URL ?>/admin/accueil.php"><i class="fas fa-home"></i> Accueil</a>

      <?php if ($selected && $selected["date_debut"] && !$stageNonTermine): ?>
        <button type="button" class="btn btn-success" onclick="window.print()"><i class="fas fa-print"></i> Imprimer</button>
      <?php endif; ?>
    </form>

    <?php if ($_SERVER["REQUEST_METHOD"] === "POST" && $selectedId > 0 && (!$selected || !$selected["date_debut"])): ?>
      <p class="empty-hint">Ce stagiaire n'a pas encore de stage enregistré : impossible de générer l'attestation.</p>
    <?php elseif ($stageNonTermine): ?>
      <p class="empty-hint">Le stage de ce stagiaire n'est pas encore terminé : l'attestation ne peut pas être générée.</p>
    <?php endif; ?>
  </div>
</div>

<?php if ($selected && $selected["date_debut"] && !$stageNonTermine):
  $nomComplet = $selected["nom"]." ".$selected["prenom"];
  $cin = $selected["cin"];
  $debut = date("d/m/Y", strtotime($selected["date_debut"]));
  $fin   = date("d/m/Y", strtotime($selected["date_fin"]));
  $dateNow = date("d/m/Y");
  $typeStage = $selected['type_stage'] ?? null;
?>

<div class="attestation-wrap">
<div class="attestation">
  <div class="attestation-inner">

    <div class="attestation-header">
      <img src="<?= BASE_URL ?>/assets/img/eleonetech.png" alt="Eleonetech">
      <div class="header-right">
        <div class="ref">Réf. N° <?= htmlspecialchars($reference) ?></div>
        <div>Bizerte, le <?= $dateNow ?></div>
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
          Mr./Mme <strong><?= htmlspecialchars($nomComplet) ?></strong>,
          titulaire de la Carte d'Identité Nationale n°
          <strong><?= htmlspecialchars($cin) ?></strong>,
          a effectué au sein de notre société un
          <strong><?= htmlspecialchars($typeStage ? str_replace('_', ' ', $typeStage) : 'stage') ?></strong>,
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
        <div><br></div>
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