<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('encadrant');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureEncadrantFiche($pdo, (int)$_SESSION['user_id']); }

$navActive = 'dashboard';

/* ---------------------------------------------------------
   Marquer la présence du jour directement depuis le dashboard
   --------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'marquer_presence') {
    $stageId = (int)($_POST['stage_id'] ?? 0);
    $statutP = $_POST['statut'] ?? '';

    if (in_array($statutP, ['Présent', 'Absent', 'Retard', 'Justifié'], true)) {
        $stmtChk = $pdo->prepare("SELECT stagiaire_id FROM stages WHERE id = ? AND encadrant_id = ?");
        $stmtChk->execute([$stageId, $moi['id']]);
        $stagiaireId = $stmtChk->fetchColumn();

        if ($stagiaireId) {
            $pdo->prepare("
                INSERT INTO presences (stagiaire_id, stage_id, date_presence, statut, enregistre_par)
                VALUES (?, ?, CURDATE(), ?, ?)
                ON DUPLICATE KEY UPDATE statut = VALUES(statut), enregistre_par = VALUES(enregistre_par)
            ")->execute([$stagiaireId, $stageId, $statutP, $_SESSION['user_id']]);
        }
    }
    header("Location: " . ENCADRANT_URL . "/dashboard_encadrant.php");
    exit;
}

/* ---------------------------------------------------------
   Cartes de résumé
   --------------------------------------------------------- */
$stmtS = $pdo->prepare("SELECT COUNT(DISTINCT stagiaire_id) FROM stages WHERE encadrant_id = ? AND statut = 'En_cours'");
$stmtS->execute([$moi['id']]);
$nbStagiaires = (int)$stmtS->fetchColumn();

$stmtT = $pdo->prepare("SELECT COUNT(*) FROM taches WHERE cree_par = ? AND statut != 'Terminée'");
$stmtT->execute([$_SESSION['user_id']]);
$nbTaches = (int)$stmtT->fetchColumn();

$nbRapports = 0;
try {
    $stmtR = $pdo->prepare("
        SELECT COUNT(*) FROM rapports r
        INNER JOIN stages s ON s.id = r.stage_id
        WHERE s.encadrant_id = ? AND r.statut = 'En_attente'
    ");
    $stmtR->execute([$moi['id']]);
    $nbRapports = (int)$stmtR->fetchColumn();
} catch (PDOException $e) {
    $stmtR = $pdo->prepare("SELECT COUNT(*) FROM rapports r INNER JOIN stages s ON s.id = r.stage_id WHERE s.encadrant_id = ?");
    $stmtR->execute([$moi['id']]);
    $nbRapports = (int)$stmtR->fetchColumn();
}

$stmtEv = $pdo->prepare("
    SELECT COUNT(*) FROM stages st
    WHERE st.encadrant_id = ? AND st.statut = 'Termine'
      AND NOT EXISTS (SELECT 1 FROM evaluations e WHERE e.stage_id = st.id)
");
$stmtEv->execute([$moi['id']]);
$nbEvaluations = (int)$stmtEv->fetchColumn();

/* ---------------------------------------------------------
   Notifications (aperçu — top 5, liste complète sur notifications.php)
   --------------------------------------------------------- */
$notifications = [];

try {
    $stmtN1 = $pdo->prepare("
        SELECT r.date_depot AS quand, s.nom, s.prenom, r.stage_id
        FROM rapports r
        INNER JOIN stages st ON st.id = r.stage_id
        INNER JOIN stagiaires s ON s.id = r.stagiaire_id
        WHERE st.encadrant_id = ? AND r.statut = 'En_attente'
        ORDER BY r.date_depot DESC
    ");
    $stmtN1->execute([$moi['id']]);
    foreach ($stmtN1->fetchAll() as $r) {
        $notifications[] = [
            'quand' => $r['quand'], 'type' => 'rapport', 'icone' => 'fa-file-lines', 'couleur' => 'primary',
            'texte' => htmlspecialchars($r['nom'].' '.$r['prenom']).' a déposé un rapport à valider',
            'lien' => ENCADRANT_URL . '/validation_rapport.php',
        ];
    }
} catch (PDOException $e) {}

$stmtN2 = $pdo->prepare("
    SELECT t.date_echeance AS quand, t.titre, s.nom, s.prenom
    FROM taches t
    LEFT JOIN stagiaires s ON s.id = t.stagiaire_id
    WHERE t.cree_par = ? AND t.statut != 'Terminée'
      AND t.date_echeance IS NOT NULL AND t.date_echeance < CURDATE()
    ORDER BY t.date_echeance ASC
");
$stmtN2->execute([$_SESSION['user_id']]);
foreach ($stmtN2->fetchAll() as $t) {
    $notifications[] = [
        'quand' => $t['quand'], 'type' => 'tache', 'icone' => 'fa-triangle-exclamation', 'couleur' => 'danger',
        'texte' => 'Tâche en retard : « '.htmlspecialchars($t['titre']).' » ('.htmlspecialchars(trim(($t['nom'] ?? '').' '.($t['prenom'] ?? ''))).')',
        'lien' => ENCADRANT_URL . '/mes_taches.php',
    ];
}

$stmtN3 = $pdo->prepare("
    SELECT st.date_fin AS quand, s.nom, s.prenom, st.id AS stage_id
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    WHERE st.encadrant_id = ? AND st.statut = 'Termine'
      AND NOT EXISTS (SELECT 1 FROM evaluations e WHERE e.stage_id = st.id)
    ORDER BY st.date_fin DESC
");
$stmtN3->execute([$moi['id']]);
foreach ($stmtN3->fetchAll() as $e) {
    $notifications[] = [
        'quand' => $e['quand'], 'type' => 'evaluation', 'icone' => 'fa-star-half-stroke', 'couleur' => 'warning',
        'texte' => 'Évaluation à faire : '.htmlspecialchars($e['nom'].' '.$e['prenom']).' (stage terminé)',
        'lien' => ENCADRANT_URL . '/evaluer_stagiaire.php?id='.(int)$e['stage_id'],
    ];
}

usort($notifications, fn($a, $b) => strcmp((string)$b['quand'], (string)$a['quand']));
$notifTop = array_slice($notifications, 0, 5);

/* ---------------------------------------------------------
   Prochaines échéances (tâches à venir + fins de stage proches)
   --------------------------------------------------------- */
$echeances = [];

$stmtEch1 = $pdo->prepare("
    SELECT t.date_echeance AS quand, t.titre, s.nom, s.prenom
    FROM taches t
    LEFT JOIN stagiaires s ON s.id = t.stagiaire_id
    WHERE t.cree_par = ? AND t.statut != 'Terminée'
      AND t.date_echeance IS NOT NULL AND t.date_echeance >= CURDATE()
    ORDER BY t.date_echeance ASC
    LIMIT 5
");
$stmtEch1->execute([$_SESSION['user_id']]);
foreach ($stmtEch1->fetchAll() as $t) {
    $echeances[] = [
        'quand' => $t['quand'], 'icone' => 'fa-list-check',
        'texte' => 'Échéance tâche : « '.htmlspecialchars($t['titre']).' » — '.htmlspecialchars(trim(($t['nom'] ?? '').' '.($t['prenom'] ?? ''))),
    ];
}

$stmtEch2 = $pdo->prepare("
    SELECT st.date_fin AS quand, s.nom, s.prenom
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    WHERE st.encadrant_id = ? AND st.statut = 'En_cours'
      AND st.date_fin BETWEEN CURDATE() AND DATE_ADD(CURDATE(), INTERVAL 14 DAY)
    ORDER BY st.date_fin ASC
");
$stmtEch2->execute([$moi['id']]);
foreach ($stmtEch2->fetchAll() as $s) {
    $echeances[] = [
        'quand' => $s['quand'], 'icone' => 'fa-flag-checkered',
        'texte' => 'Fin de stage prévue — '.htmlspecialchars($s['nom'].' '.$s['prenom']).' (évaluation à prévoir)',
    ];
}

usort($echeances, fn($a, $b) => strcmp((string)$a['quand'], (string)$b['quand']));
$echeances = array_slice($echeances, 0, 5);

/* ---------------------------------------------------------
   Présences du jour (stagiaires actifs)
   --------------------------------------------------------- */
$stmtPres = $pdo->prepare("
    SELECT st.id AS stage_id, s.nom, s.prenom,
           p.statut AS presence_jour
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    LEFT JOIN presences p ON p.stage_id = st.id AND p.date_presence = CURDATE()
    WHERE st.encadrant_id = ? AND st.statut = 'En_cours'
    ORDER BY s.nom, s.prenom
");
$stmtPres->execute([$moi['id']]);
$presencesJour = $stmtPres->fetchAll();

/* ---------------------------------------------------------
   Progression des stagiaires (aperçu — top 4)
   --------------------------------------------------------- */
$stmtProg = $pdo->prepare("
    SELECT st.id AS stage_id, s.nom, s.prenom
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    WHERE st.encadrant_id = ? AND st.statut = 'En_cours'
    ORDER BY s.nom, s.prenom
    LIMIT 4
");
$stmtProg->execute([$moi['id']]);
$stagiairesProg = $stmtProg->fetchAll();

function calculerProgression(PDO $pdo, int $stageId, int $stagiaireId): int
{
    // Tâches
    $t = $pdo->prepare("SELECT COUNT(*) AS total, SUM(statut='Terminée') AS faites FROM taches WHERE stage_id = ?");
    $t->execute([$stageId]);
    $tr = $t->fetch();
    $pctTaches = ((int)$tr['total'] > 0) ? round(((int)$tr['faites'] / (int)$tr['total']) * 100) : 0;

    // Rapport déposé
    $r = $pdo->prepare("SELECT COUNT(*) FROM rapports WHERE stage_id = ?");
    $r->execute([$stageId]);
    $pctRapport = ((int)$r->fetchColumn() > 0) ? 100 : 0;

    // Présences
    $p = $pdo->prepare("SELECT COUNT(*) AS total, SUM(statut='Présent') AS presents FROM presences WHERE stage_id = ?");
    $p->execute([$stageId]);
    $pr = $p->fetch();
    $pctPresence = ((int)$pr['total'] > 0) ? round(((int)$pr['presents'] / (int)$pr['total']) * 100) : 0;

    // Évaluation faite
    $e = $pdo->prepare("SELECT COUNT(*) FROM evaluations WHERE stage_id = ?");
    $e->execute([$stageId]);
    $pctEval = ((int)$e->fetchColumn() > 0) ? 100 : 0;

    return (int)round(($pctTaches + $pctRapport + $pctPresence + $pctEval) / 4);
}

foreach ($stagiairesProg as &$sp) {
    $sp['progression'] = calculerProgression($pdo, (int)$sp['stage_id'], 0);
}
unset($sp);

/* ---------------------------------------------------------
   Activité récente (aperçu — top 5)
   --------------------------------------------------------- */
$activites = [];

try {
    $stmtA1 = $pdo->prepare("
        SELECT r.date_depot AS quand, s.nom, s.prenom
        FROM rapports r
        INNER JOIN stages st ON st.id = r.stage_id
        INNER JOIN stagiaires s ON s.id = r.stagiaire_id
        WHERE st.encadrant_id = ?
        ORDER BY r.date_depot DESC LIMIT 5
    ");
    $stmtA1->execute([$moi['id']]);
    foreach ($stmtA1->fetchAll() as $a) {
        $activites[] = ['quand' => $a['quand'], 'icone' => 'fa-file-lines', 'texte' => htmlspecialchars($a['nom'].' '.$a['prenom']).' a déposé un rapport'];
    }
} catch (PDOException $e) {}

$stmtA2 = $pdo->prepare("SELECT created_at AS quand, titre FROM taches WHERE cree_par = ? ORDER BY created_at DESC LIMIT 5");
$stmtA2->execute([$_SESSION['user_id']]);
foreach ($stmtA2->fetchAll() as $a) {
    $activites[] = ['quand' => $a['quand'], 'icone' => 'fa-list-check', 'texte' => 'Tâche créée : « '.htmlspecialchars($a['titre']).' »'];
}

$stmtA3 = $pdo->prepare("
    SELECT e.date_evaluation AS quand, s.nom, s.prenom
    FROM evaluations e
    INNER JOIN stages st ON st.id = e.stage_id
    INNER JOIN stagiaires s ON s.id = e.stagiaire_id
    WHERE st.encadrant_id = ? ORDER BY e.date_evaluation DESC LIMIT 5
");
$stmtA3->execute([$moi['id']]);
foreach ($stmtA3->fetchAll() as $a) {
    $activites[] = ['quand' => $a['quand'], 'icone' => 'fa-star', 'texte' => 'Évaluation enregistrée pour '.htmlspecialchars($a['nom'].' '.$a['prenom'])];
}

usort($activites, fn($a, $b) => strcmp((string)$b['quand'], (string)$a['quand']));
$activites = array_slice($activites, 0, 5);

/* ---------------------------------------------------------
   "Choisir un stagiaire" : affiché seulement s'il existe des
   stagiaires réellement non affectés (sinon ça n'a pas lieu d'être).
   ---------------------------------------------------------
*/
$stmtNA = $pdo->query("
    SELECT COUNT(*) FROM stagiaires s
    WHERE s.archived = 0
      AND NOT EXISTS (
          SELECT 1 FROM stages st
          WHERE st.stagiaire_id = s.id AND st.archived = 0 AND st.encadrant_id IS NOT NULL
      )
");
$nbNonAffectes = (int)$stmtNA->fetchColumn();
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Espace Encadrant</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>

<div class="gs-main">
    <div class="gs-hero">
        <div>
            <h2>Bonjour, <?= htmlspecialchars($moi['prenom']) ?> 👋</h2>
            <p>Voici un aperçu de vos stagiaires, tâches et rapports.</p>
        </div>
        <span class="hero-date"><i class="fa-regular fa-calendar me-1"></i> <?= date('d/m/Y') ?></span>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-6 col-md-3">
            <a href="<?= ENCADRANT_URL ?>/mes_stagiaires.php" class="stat-pro">
                <span class="ic ic-blue"><i class="fa-solid fa-user-group"></i></span>
                <span><span class="num"><?= $nbStagiaires ?></span><div class="lbl">Stagiaires actifs</div></span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= ENCADRANT_URL ?>/mes_taches.php" class="stat-pro">
                <span class="ic ic-amber"><i class="fa-solid fa-list-check"></i></span>
                <span><span class="num"><?= $nbTaches ?></span><div class="lbl">Tâches en attente</div></span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= ENCADRANT_URL ?>/validation_rapport.php" class="stat-pro">
                <span class="ic ic-purple"><i class="fa-solid fa-file-lines"></i></span>
                <span><span class="num"><?= $nbRapports ?></span><div class="lbl">Rapports à valider</div></span>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= ENCADRANT_URL ?>/evaluations.php" class="stat-pro">
                <span class="ic ic-teal"><i class="fa-solid fa-star"></i></span>
                <span><span class="num"><?= $nbEvaluations ?></span><div class="lbl">Évaluations à faire</div></span>
            </a>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <!-- Notifications -->
        <div class="col-md-6">
            <div class="panel">
                <h6><i class="fa-solid fa-bell text-danger me-1"></i> Notifications
                    <a href="<?= ENCADRANT_URL ?>/notifications.php" class="voir-tout">Voir tout</a>
                </h6>
                <?php if (!$notifTop): ?>
                    <div class="empty-mini">Rien de spécial à signaler.</div>
                <?php else: foreach ($notifTop as $n): ?>
                    <a href="<?= $n['lien'] ?>" class="mini-item text-decoration-none text-dark">
                        <i class="fa-solid <?= $n['icone'] ?> text-<?= $n['couleur'] ?>"></i>
                        <div><?= $n['texte'] ?><div class="date"><?= $n['quand'] ? date('d/m/Y', strtotime($n['quand'])) : '' ?></div></div>
                    </a>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Prochaines échéances -->
        <div class="col-md-6">
            <div class="panel">
                <h6><i class="fa-solid fa-calendar-days text-purple me-1"></i> Prochaines échéances</h6>
                <?php if (!$echeances): ?>
                    <div class="empty-mini">Aucune échéance à venir.</div>
                <?php else: foreach ($echeances as $ec): ?>
                    <div class="mini-item">
                        <i class="fa-solid <?= $ec['icone'] ?> text-secondary"></i>
                        <div><?= $ec['texte'] ?><div class="date"><?= date('d/m/Y', strtotime($ec['quand'])) ?></div></div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <!-- Présences du jour -->
        <div class="col-md-6">
            <div class="panel">
                <h6><i class="fa-solid fa-calendar-check text-teal me-1"></i> Présences du jour
                    <a href="<?= ENCADRANT_URL ?>/presences.php" class="voir-tout">Historique</a>
                </h6>
                <?php if (!$presencesJour): ?>
                    <div class="empty-mini">Aucun stagiaire actif pour le moment.</div>
                <?php else: foreach ($presencesJour as $pj): ?>
                    <div class="presence-row">
                        <span><?= htmlspecialchars($pj['nom'].' '.$pj['prenom']) ?></span>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($pj['presence_jour']): ?>
                                <span class="pill-jour pj-<?= htmlspecialchars($pj['presence_jour']) ?>"><?= htmlspecialchars($pj['presence_jour']) ?></span>
                            <?php else: ?>
                                <span class="pill-jour pj-none">Non marqué</span>
                                <div class="presence-btns">
                                    <form method="POST">
<?= csrf_field() ?><input type="hidden" name="action" value="marquer_presence"><input type="hidden" name="stage_id" value="<?= (int)$pj['stage_id'] ?>"><input type="hidden" name="statut" value="Présent"><button class="pb-present" title="Présent"><i class="fas fa-check"></i></button></form>
                                    <form method="POST">
<?= csrf_field() ?><input type="hidden" name="action" value="marquer_presence"><input type="hidden" name="stage_id" value="<?= (int)$pj['stage_id'] ?>"><input type="hidden" name="statut" value="Retard"><button class="pb-retard" title="Retard"><i class="fas fa-clock"></i></button></form>
                                    <form method="POST">
<?= csrf_field() ?><input type="hidden" name="action" value="marquer_presence"><input type="hidden" name="stage_id" value="<?= (int)$pj['stage_id'] ?>"><input type="hidden" name="statut" value="Absent"><button class="pb-absent" title="Absent"><i class="fas fa-xmark"></i></button></form>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>

        <!-- Progression des stagiaires -->
        <div class="col-md-6">
            <div class="panel">
                <h6><i class="fa-solid fa-chart-line text-success me-1"></i> Progression des stagiaires
                    <a href="<?= ENCADRANT_URL ?>/mes_stagiaires.php" class="voir-tout">Voir tout</a>
                </h6>
                <?php if (!$stagiairesProg): ?>
                    <div class="empty-mini">Aucun stagiaire actif pour le moment.</div>
                <?php else: foreach ($stagiairesProg as $sp): ?>
                    <div class="prog-row">
                        <div class="top">
                            <span><?= htmlspecialchars($sp['nom'].' '.$sp['prenom']) ?></span>
                            <span class="fw-semibold"><?= $sp['progression'] ?>%</span>
                        </div>
                        <div class="progress"><div class="progress-bar" style="width:<?= $sp['progression'] ?>%"></div></div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">
        <div class="col-12">
            <div class="panel">
                <h6><i class="fa-solid fa-clock-rotate-left text-secondary me-1"></i> Activité récente</h6>
                <?php if (!$activites): ?>
                    <div class="empty-mini">Aucune activité récente.</div>
                <?php else: foreach ($activites as $a): ?>
                    <div class="mini-item">
                        <i class="fa-solid <?= $a['icone'] ?> text-secondary"></i>
                        <div><?= $a['texte'] ?><div class="date"><?= date('d/m/Y H:i', strtotime($a['quand'])) ?></div></div>
                    </div>
                <?php endforeach; endif; ?>
            </div>
        </div>
    </div>

    <h5 class="mt-4 mb-3">Actions rapides</h5>
    <div class="row g-3">
        <div class="col-6 col-md-3">
            <a href="<?= ENCADRANT_URL ?>/mes_stagiaires.php" class="quick-link">
                <i class="fa-solid fa-user-group mb-2"></i>
                <div>Mes stagiaires</div>
            </a>
        </div>
        <?php if ($nbNonAffectes > 0): ?>
        <div class="col-6 col-md-3">
            <a href="<?= ENCADRANT_URL ?>/choisir_stagiaire.php" class="quick-link">
                <i class="fa-solid fa-user-plus mb-2"></i>
                <div>Choisir un stagiaire</div>
            </a>
        </div>
        <?php endif; ?>
        <div class="col-6 col-md-3">
            <a href="<?= ENCADRANT_URL ?>/presences.php" class="quick-link">
                <i class="fa-solid fa-calendar-check mb-2"></i>
                <div>Présences</div>
            </a>
        </div>
        <div class="col-6 col-md-3">
            <a href="<?= ENCADRANT_URL ?>/evaluations.php" class="quick-link">
                <i class="fa-solid fa-star-half-stroke mb-2"></i>
                <div>Évaluations</div>
            </a>
        </div>
    </div>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>