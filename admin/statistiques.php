<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/connexion.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

// Cartes statistiques
$totalStagiaires = (int)$pdo->query("SELECT COUNT(*) FROM stagiaires")->fetchColumn();

$totalStages = (int)$pdo->query("SELECT COUNT(*) FROM stages")->fetchColumn();

// ⚠️ stages.statut est un enum('En_cours','Termine') — underscore, sans accent.
$stagesEncours = (int)$pdo->query("SELECT COUNT(*) FROM stages WHERE statut='En_cours'")->fetchColumn();

$stagesTermines = (int)$pdo->query("SELECT COUNT(*) FROM stages WHERE statut='Termine'")->fetchColumn();

try {
  $totalRapports = (int)$pdo->query("SELECT COUNT(*) FROM rapports")->fetchColumn();
} catch (PDOException $e) {
  $totalRapports = 0;
}

// Statistique spécialités (on regroupe les specialite NULL/vides sous un même libellé)
$labels = [];
$data = [];

$sql = "SELECT
          COALESCE(NULLIF(TRIM(specialite), ''), 'Non renseignée') AS specialite,
          COUNT(*) nb
        FROM stagiaires
        GROUP BY specialite
        ORDER BY nb DESC";

$res = $pdo->query($sql);
foreach ($res->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $labels[] = $row['specialite'];
    $data[]   = (int)$row['nb'];
}

// Statistique type stage
// ⚠️ Valeurs réelles de l'enum stages.type_stage : "Stage d'Initiation",
// "Stage de Perfectionnement", "PFE" (voir includes/config.php / dump SQL).
$typesConnus = ["Stage d'Initiation", 'Stage de Perfectionnement', 'PFE'];

$sql2 = "SELECT type_stage, COUNT(*) nb
         FROM stages
         GROUP BY type_stage";

$res2 = $pdo->query($sql2);
$countsParType = [];
foreach ($res2->fetchAll(PDO::FETCH_ASSOC) as $r) {
    $countsParType[$r['type_stage']] = (int)$r['nb'];
}

// On fusionne les types connus avec ceux réellement présents en base,
// pour ne rien perdre si d'autres types existent déjà.
$typesTous = array_unique(array_merge($typesConnus, array_keys($countsParType)));

$typeLabels = [];
$typeData = [];
foreach ($typesTous as $t) {
    if ($t === null || $t === '') continue;
    $typeLabels[] = str_replace('_', ' ', $t);
    $typeData[]   = $countsParType[$t] ?? 0;
}

// Compteurs dédiés pour les cartes (mêmes clés que l'enum réel)
$stagesInitiation      = $countsParType["Stage d'Initiation"] ?? 0;
$stagesPerfectionnement = $countsParType['Stage de Perfectionnement'] ?? 0;
$stagesPfe             = $countsParType['PFE'] ?? 0;
?>

<!DOCTYPE html>
<html lang="fr">

<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">

<meta charset="UTF-8">
<title>Statistiques</title>


<script src="<?= ASSETS_URL ?>/js/charts.js"></script>


</head>

<body>

<div class="container py-4">

<h2>Statistiques générales</h2>

<div class="row">

<div class="col-md-3 mb-3">
<div class="card text-center">
<div class="card-body">
<h3><?= $totalStagiaires ?></h3>
<p>Total Stagiaires</p>
</div>
</div>
</div>

<div class="col-md-3 mb-3">
<div class="card text-center">
<div class="card-body">
<h3><?= $totalStages ?></h3>
<p>Total Stages</p>
</div>
</div>
</div>

<div class="col-md-3 mb-3">
<div class="card text-center">
<div class="card-body">
<h3><?= $stagesEncours ?></h3>
<p>Stages en cours</p>
</div>
</div>
</div>

<div class="col-md-3 mb-3">
<div class="card text-center">
<div class="card-body">
<h3><?= $stagesTermines ?></h3>
<p>Stages terminés</p>
</div>
</div>
</div>

</div>

<div class="row">

<div class="col-md-4 mb-3">
<div class="card text-center">
<div class="card-body">
<h3><?= $stagesInitiation ?></h3>
<p>Stages d'Initiation</p>
</div>
</div>
</div>

<div class="col-md-4 mb-3">
<div class="card text-center">
<div class="card-body">
<h3><?= $stagesPerfectionnement ?></h3>
<p>Stages de Perfectionnement</p>
</div>
</div>
</div>

<div class="col-md-4 mb-3">
<div class="card text-center">
<div class="card-body">
<h3><?= $stagesPfe ?></h3>
<p>PFE</p>
</div>
</div>
</div>

</div>

<div class="row mt-2">

<div class="col-md-6">

<div class="card">

<div class="card-header">
Répartition des spécialités
</div>

<div class="card-body">
<canvas id="pieChart"></canvas>
</div>

</div>

</div>

<div class="col-md-6">

<div class="card">

<div class="card-header">
Répartition des types de stage
</div>

<div class="card-body">
<canvas id="barChart"></canvas>
</div>

</div>

</div>

</div>

<div class="row mt-4">

<div class="col-md-12">

<div class="card">

<div class="card-body text-center">

<h3><?= $totalRapports ?></h3>

<p>Rapports déposés</p>

</div>

</div>

</div>

</div>

</div>


<script>

new Chart(document.getElementById('pieChart'),{

type:'pie',

data:{

labels:<?= json_encode($labels) ?>,

datasets:[{

data:<?= json_encode($data) ?>,

backgroundColor:[
'#003366',
'#f5a400',
'#4d7fb8',
'#d98e00',
'#5f6b7a',
'#00264d',
'#b9cde4'
]

}]

}

});



new Chart(document.getElementById('barChart'),{

type:'bar',

data:{

labels:<?= json_encode($typeLabels) ?>,

datasets:[{

label:'Nombre',

data:<?= json_encode($typeData) ?>,

backgroundColor:'#003366'

}]

},

options:{
responsive:true,
plugins:{
legend:{
display:false
}
}
}

});

</script>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>