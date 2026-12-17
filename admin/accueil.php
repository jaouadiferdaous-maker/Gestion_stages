<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

$currentYear = (int)date("Y");
$annee = (int)($_GET["annee"] ?? $currentYear);

$years = $pdo->query("SELECT DISTINCT annee FROM stages ORDER BY annee DESC")->fetchAll(PDO::FETCH_COLUMN);
$years = array_map('intval', $years);
if (!in_array($annee, $years, true)) {
  $annee = $currentYear;
}

// Total stagiaires
$stmt = $pdo->prepare("
  SELECT COUNT(DISTINCT s.id)
  FROM stagiaires s
  JOIN stages st ON st.stagiaire_id = s.id
  WHERE s.archived = 0 AND st.archived = 0 AND st.annee = ?
");
$stmt->execute([$annee]);
$total_stagiaires = (int)$stmt->fetchColumn();

// Stagiaires archivés (global)
$stagiaires_archives = (int)$pdo->query("SELECT COUNT(*) FROM stagiaires WHERE archived = 1")->fetchColumn();

// Stagiaires en cours
$stmt = $pdo->prepare("
  SELECT COUNT(*) FROM stagiaires s
  WHERE s.archived = 0 AND EXISTS (
    SELECT 1 FROM stages st
    WHERE st.stagiaire_id = s.id AND st.archived = 0 AND st.annee = ? AND st.statut = 'En_cours'
      AND st.id = (SELECT MAX(id) FROM stages WHERE stagiaire_id = s.id AND archived = 0 AND annee = ?)
  )
");
$stmt->execute([$annee, $annee]);
$stagiaires_en_cours = (int)$stmt->fetchColumn();

// Stagiaires terminés
$stmt = $pdo->prepare("
  SELECT COUNT(*) FROM stagiaires s
  WHERE s.archived = 0 AND EXISTS (
    SELECT 1 FROM stages st
    WHERE st.stagiaire_id = s.id AND st.archived = 0 AND st.annee = ? AND st.statut = 'Termine'
      AND st.id = (SELECT MAX(id) FROM stages WHERE stagiaire_id = s.id AND archived = 0 AND annee = ?)
  )
");
$stmt->execute([$annee, $annee]);
$stagiaires_termines = (int)$stmt->fetchColumn();

// Total stages
$stmt = $pdo->prepare("SELECT COUNT(*) FROM stages WHERE annee = ?");
$stmt->execute([$annee]);
$total_stages = (int)$stmt->fetchColumn();

// Stages en cours
$stmt = $pdo->prepare("SELECT COUNT(*) FROM stages WHERE annee = ? AND archived = 0 AND statut = 'En_cours'");
$stmt->execute([$annee]);
$stages_en_cours = (int)$stmt->fetchColumn();

// Stages terminés
$stmt = $pdo->prepare("SELECT COUNT(*) FROM stages WHERE annee = ? AND archived = 0 AND statut = 'Termine'");
$stmt->execute([$annee]);
$stages_termines = (int)$stmt->fetchColumn();

// Stages archivés
$stmt = $pdo->prepare("SELECT COUNT(*) FROM stages WHERE annee = ? AND archived = 1");
$stmt->execute([$annee]);
$stages_archives = (int)$stmt->fetchColumn();

// Total encadrants
$total_encadrants = (int)$pdo->query("SELECT COUNT(*) FROM encadrants")->fetchColumn();

// Total rapports déposés (si table rapports existe avec colonne annee ou date)
try {
  $total_rapports = (int)$pdo->query("SELECT COUNT(*) FROM rapports")->fetchColumn();
} catch (PDOException $e) {
  $total_rapports = 0;
}

// Graphique: stagiaires par année (sur les 5 dernières années dispo)
$chartYears = array_slice($years, 0, 5);
sort($chartYears);
$chartData = [];
foreach ($chartYears as $y) {
  $stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT s.id)
    FROM stagiaires s
    JOIN stages st ON st.stagiaire_id = s.id
    WHERE st.annee = ? AND s.archived = 0 AND st.archived = 0
  ");
  $stmt->execute([$y]);
  $chartData[] = (int)$stmt->fetchColumn();
}

// Derniers stagiaires (5 plus récents de l'année sélectionnée)
// NOTE: adapte "s.nom" et "e.nom" si les vrais noms de colonnes diffèrent
try {
  $stmt = $pdo->prepare("
    SELECT s.id, s.nom, st.statut, e.nom AS encadrant_nom
    FROM stagiaires s
    JOIN stages st ON st.stagiaire_id = s.id
    LEFT JOIN encadrants e ON e.id = st.encadrant_id
    WHERE st.annee = ? AND s.archived = 0 AND st.archived = 0
      AND st.id = (SELECT MAX(id) FROM stages WHERE stagiaire_id = s.id AND archived = 0 AND annee = ?)
    ORDER BY s.id DESC
    LIMIT 5
  ");
  $stmt->execute([$annee, $annee]);
  $derniers_stagiaires = $stmt->fetchAll();
} catch (PDOException $e) {
  $derniers_stagiaires = [];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title>Gestion des Stages — Dashboard</title>
  <script src="<?= ASSETS_URL ?>/js/charts.js"></script>
</head>
<body>

  <?php $navActiveAdmin='accueil'; require __DIR__ . '/../includes/admin_sidebar.php'; ?>

  <div class="main-wrapper">

    <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

    <main class="main-content">
      <div class="header">
        <div class="welcome">
          <h2>Bienvenue, <?= htmlspecialchars(ucfirst($_SESSION['role'] ?? '')) ?></h2>
          <p>Vue d'ensemble — Année <strong><?= htmlspecialchars((string)$annee) ?></strong></p>
        </div>

        <div class="yearbox">
          <form method="GET" action="<?= ADMIN_URL ?>/accueil.php">
            <strong>Année :</strong>
            <select name="annee" onchange="this.form.submit()">
              <?php foreach($years as $y): ?>
                <option value="<?= (int)$y ?>" <?= ((int)$y === $annee) ? "selected" : "" ?>><?= (int)$y ?></option>
              <?php endforeach; ?>
            </select>
          </form>
        </div>
      </div>

      <div class="stats-grid">
        <div class="stat-card red">
          <div class="stat-title"><i class="fas fa-user-graduate"></i> Total Stagiaires</div>
          <div class="stat-number"><?= $total_stagiaires ?></div>
        </div>
        <div class="stat-card blue">
          <div class="stat-title"><i class="fas fa-spinner"></i> Stages en cours</div>
          <div class="stat-number"><?= $stages_en_cours ?></div>
        </div>
        <div class="stat-card green">
          <div class="stat-title"><i class="fas fa-check-circle"></i> Stages terminés</div>
          <div class="stat-number"><?= $stages_termines ?></div>
        </div>
        <div class="stat-card orange">
          <div class="stat-title"><i class="fas fa-chalkboard-teacher"></i> Encadrants</div>
          <div class="stat-number"><?= $total_encadrants ?></div>
        </div>
        <div class="stat-card blue">
          <div class="stat-title"><i class="fas fa-file-alt"></i> Rapports déposés</div>
          <div class="stat-number"><?= $total_rapports ?></div>
        </div>
        <div class="stat-card red">
          <div class="stat-title"><i class="fas fa-archive"></i> Stagiaires archivés</div>
          <div class="stat-number"><?= $stagiaires_archives ?></div>
        </div>
      </div>

      <div class="grid-2">
        <div class="panel">
          <h3>Nombre de stagiaires par année</h3>
          <canvas id="chartYears" height="110"></canvas>
        </div>

        <div class="panel">
          <h3>Résumé <?= $annee ?></h3>
          <table class="simple">
            <tr><td>Stagiaires en cours</td><td><strong><?= $stagiaires_en_cours ?></strong></td></tr>
            <tr><td>Stagiaires terminés</td><td><strong><?= $stagiaires_termines ?></strong></td></tr>
            <tr><td>Total stages</td><td><strong><?= $total_stages ?></strong></td></tr>
            <tr><td>Stages archivés</td><td><strong><?= $stages_archives ?></strong></td></tr>
          </table>
        </div>
      </div>

      

    </main>

    <div class="footer-bar">
      Gestion des Stages © <?= date('Y') ?> — Développé par Ferdaous Jaouadi
    </div>
  </div>

  <script>
    const ctx = document.getElementById('chartYears');
    new Chart(ctx, {
      type: 'bar',
      data: {
        labels: <?= json_encode($chartYears) ?>,
        datasets: [{
          label: 'Stagiaires',
          data: <?= json_encode($chartData) ?>,
          backgroundColor: '#003366',
          borderRadius: 6
        }]
      },
      options: {
        responsive: true,
        plugins: { legend: { display: false } },
        scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
      }
    });
  </script>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>