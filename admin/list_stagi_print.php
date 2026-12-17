<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
checkRole(['admin', 'rh']);
require_once "../includes/connexion.php";

$q = trim($_GET["q"] ?? "");
$annee = (int)($_GET["annee"] ?? date("Y"));

$sql = "
SELECT s.nom, s.prenom, s.cin, s.specialite,
       st.type_stage, st.statut,
       e.nom AS enc_nom, e.prenom AS enc_prenom,
       s.email, s.telephone
FROM stagiaires s
LEFT JOIN stages st ON st.stagiaire_id = s.id AND st.archived = 0 AND st.annee = ?
LEFT JOIN encadrants e ON e.id = st.encadrant_id
WHERE s.archived = 0
";

$params = [$annee];

if ($q !== "") {
  $sql .= " AND (s.nom LIKE ? OR s.prenom LIKE ?)";
  $like = "%$q%";
  array_push($params,$like,$like);
}

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stagiaires = $stmt->fetchAll(PDO::FETCH_ASSOC);
$i = 1;
?>
<!doctype html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
<meta charset="utf-8">
<title>Impression stagiaires</title>
</head>
<body class="print-list">

<h2>Liste des stagiaires — <?= $annee ?></h2>
<div class="actions">
  <button class="btn-print" onclick="window.print()">🖨 Imprimer</button>
</div>

<table>
<thead>
<tr>
<th>#</th><th>Nom</th><th>CIN</th><th>Spécialité</th>
<th>Stage</th><th>Encadrant</th><th>Email</th><th>Tél</th>
</tr>
</thead>
<tbody>
<?php foreach($stagiaires as $s): ?>
<tr>
<td><?= $i++ ?></td>
<td><?= htmlspecialchars($s["nom"]." ".$s["prenom"]) ?></td>
<td><?= htmlspecialchars($s["cin"] ?? "-") ?></td>
<td><?= htmlspecialchars($s["specialite"] ?? "-") ?></td>
<td><?= htmlspecialchars($s["type_stage"] ?? "-") ?></td>
<td><?= htmlspecialchars(trim(($s["enc_nom"]??"")." ".($s["enc_prenom"]??""))) ?></td>
<td><?= htmlspecialchars($s["email"] ?? "-") ?></td>
<td><?= htmlspecialchars($s["telephone"] ?? "-") ?></td>
</tr>
<?php endforeach; ?>
</tbody>
</table>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>
