<?php
/**
 * choisir_stagiaire.php — l'encadrant voit la liste des stagiaires et
 * peut choisir lui-même ceux qu'il souhaite encadrer (au lieu d'attendre
 * une affectation du RH).
 *
 * Règle : un encadrant ne peut « prendre » que les stagiaires dont le
 * stage n'est pas déjà affecté (encadrant_id IS NULL). S'il est déjà
 * affecté à quelqu'un d'autre, seul le RH peut réaffecter
 * (admin/affectation_modifier.php) — ça évite qu'un encadrant se serve
 * dans les stagiaires d'un collègue par erreur.
 */

require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('encadrant');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureEncadrantFiche($pdo, (int)$_SESSION['user_id']); }

$navActive = 'choisir';
$message = "";

/* ---------------------------------------------------------
   Action 2 : le stagiaire n'a encore aucun stage — un clic sur
   « Choisir » crée directement un stage avec des valeurs par
   défaut (type "Stage d'Initiation", qui commence aujourd'hui
   pour 1 mois) et l'attribue à l'encadrant. Le RH peut ensuite
   ajuster le type/les dates depuis l'admin (stage_edit.php).
   --------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'creer_et_choisir') {

    $stagiaireId = (int)($_POST['stagiaire_id'] ?? 0);

    $stmtChk = $pdo->prepare("SELECT id FROM stagiaires WHERE id = ? AND archived = 0");
    $stmtChk->execute([$stagiaireId]);

    if (!$stmtChk->fetch()) {
        $message = "<div class='alert alert-danger'>Stagiaire introuvable.</div>";
    } else {
        $typeStage = "Stage d'Initiation";
        $dateDebut = date('Y-m-d');
        $dateFin   = date('Y-m-d', strtotime('+1 month'));

        try {
            $pdo->beginTransaction();

            $pdo->prepare("
                INSERT INTO stages (stagiaire_id, encadrant_id, type_stage, date_debut, date_fin, statut, archived)
                VALUES (?, ?, ?, ?, ?, 'En_cours', 0)
            ")->execute([$stagiaireId, $moi['id'], $typeStage, $dateDebut, $dateFin]);

            $newStageId = (int)$pdo->lastInsertId();

            $pdo->prepare("
                INSERT INTO affectations (stage_id, stagiaire_id, ancien_encadrant_id, nouvel_encadrant_id, affecte_par)
                VALUES (?, ?, NULL, ?, ?)
            ")->execute([$newStageId, $stagiaireId, $moi['id'], $_SESSION['user_id']]);

            $pdo->commit();
            $message = "<div class='alert alert-success'>Stagiaire ajouté à ta liste. "
                      . "Stage créé par défaut (Initiation, du " . date('d/m/Y', strtotime($dateDebut))
                      . " au " . date('d/m/Y', strtotime($dateFin)) . ") — modifiable par le RH si besoin.</div>";
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "<div class='alert alert-danger'>Erreur : " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}

/* ---------------------------------------------------------
   Action : choisir un stagiaire (verrouille contre les
   affectations concurrentes avec la clause encadrant_id IS NULL)
   --------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'choisir') {

    $stageId = (int)($_POST['stage_id'] ?? 0);

    $stmtChk = $pdo->prepare("SELECT * FROM stages WHERE id = ? AND archived = 0");
    $stmtChk->execute([$stageId]);
    $stageAChoisir = $stmtChk->fetch();

    if (!$stageAChoisir) {
        $message = "<div class='alert alert-danger'>Stage introuvable.</div>";
    } elseif (!empty($stageAChoisir['encadrant_id'])) {
        $message = "<div class='alert alert-warning'>Ce stagiaire vient d'être pris par quelqu'un d'autre.</div>";
    } else {
        try {
            $pdo->beginTransaction();

            $upd = $pdo->prepare("UPDATE stages SET encadrant_id = ? WHERE id = ? AND encadrant_id IS NULL");
            $upd->execute([$moi['id'], $stageId]);

            if ($upd->rowCount() === 0) {
                // quelqu'un d'autre l'a pris entre le SELECT et l'UPDATE
                $pdo->rollBack();
                $message = "<div class='alert alert-warning'>Ce stagiaire vient d'être pris par quelqu'un d'autre.</div>";
            } else {
                $pdo->prepare("
                    INSERT INTO affectations (stage_id, stagiaire_id, ancien_encadrant_id, nouvel_encadrant_id, affecte_par)
                    VALUES (?, ?, NULL, ?, ?)
                ")->execute([$stageId, $stageAChoisir['stagiaire_id'], $moi['id'], $_SESSION['user_id']]);

                $pdo->commit();
                $message = "<div class='alert alert-success'>Stagiaire ajouté à ta liste.</div>";
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $message = "<div class='alert alert-danger'>Erreur : " . htmlspecialchars($e->getMessage()) . "</div>";
        }
    }
}

/* ---------------------------------------------------------
   Filtres
   --------------------------------------------------------- */
$q      = trim($_GET['q'] ?? '');
$filtre = $_GET['filtre'] ?? 'non_affectes';   // non_affectes | tous

/* ---------------------------------------------------------
   Liste : TOUS les stagiaires actifs (même sans stage — un
   stagiaire qui vient de créer son compte n'en a pas encore),
   avec le stage le plus récent (non archivé) et son encadrant
   actuel s'il y en a un.
   --------------------------------------------------------- */
$sql = "
SELECT
    s.id           AS stagiaire_id,
    s.nom, s.prenom, s.email, s.specialite,
    st.id          AS stage_id,
    st.type_stage, st.date_debut, st.date_fin, st.statut,
    st.encadrant_id,
    e.nom          AS enc_nom,
    e.prenom       AS enc_prenom
FROM stagiaires s
LEFT JOIN stages st
    ON st.id = (
        SELECT s2.id FROM stages s2
        WHERE s2.stagiaire_id = s.id
          AND s2.archived = 0
        ORDER BY s2.date_debut DESC, s2.id DESC
        LIMIT 1
    )
LEFT JOIN encadrants e ON e.id = st.encadrant_id
WHERE s.archived = 0
";

$params = [];

if ($filtre === 'non_affectes') {
    $sql .= " AND (st.id IS NULL OR st.encadrant_id IS NULL)";
}

if ($q !== "") {
    $sql .= " AND (s.nom LIKE ? OR s.prenom LIKE ? OR s.specialite LIKE ? OR s.email LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like, $like);
}

$sql .= " ORDER BY (st.id IS NULL OR st.encadrant_id IS NULL) DESC, s.nom, s.prenom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stagiaires = $stmt->fetchAll();
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Choisir un stagiaire</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>
<div class="box box-wide">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-3 gap-2">
        <h2>Choisir un stagiaire</h2>
        <a href="<?= ENCADRANT_URL ?>/mes_stagiaires.php" class="btn btn-secondary">Mes stagiaires</a>
    </div>

    <?= $message ?>

    <form method="GET" class="row g-2 mb-3">
        <div class="col-md-6">
            <input type="search" name="q" class="form-control" placeholder="Nom, spécialité, e-mail..." value="<?= htmlspecialchars($q) ?>">
        </div>
        <div class="col-md-3">
            <select name="filtre" class="form-select" onchange="this.form.submit()">
                <option value="non_affectes" <?= $filtre === 'non_affectes' ? 'selected' : '' ?>>Non affectés seulement</option>
                <option value="tous" <?= $filtre === 'tous' ? 'selected' : '' ?>>Tous les stagiaires</option>
            </select>
        </div>
        <div class="col-md-3">
            <button class="btn btn-primary w-100">Filtrer</button>
        </div>
    </form>

    <?php if (!$stagiaires): ?>
        <p class="text-muted text-center py-4">Aucun stagiaire ne correspond à ces filtres.</p>
    <?php else: ?>
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Stagiaire</th>
                    <th>Spécialité</th>
                    <th>Type de stage</th>
                    <th>Période</th>
                    <th>Encadrant</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($stagiaires as $s): ?>
                    <tr>
                        <td>
                            <?= htmlspecialchars($s['nom'].' '.$s['prenom']) ?><br>
                            <small class="text-muted"><?= htmlspecialchars($s['email']) ?></small>
                        </td>
                        <td><?= htmlspecialchars($s['specialite'] ?: '—') ?></td>
                        <td><?= $s['type_stage'] ? htmlspecialchars(str_replace('_',' ',$s['type_stage'])) : '—' ?></td>
                        <td>
                            <?php if ($s['stage_id']): ?>
                                <?= $s['date_debut'] ? htmlspecialchars(date('d/m/Y', strtotime($s['date_debut']))) : '-' ?>
                                au
                                <?= $s['date_fin'] ? htmlspecialchars(date('d/m/Y', strtotime($s['date_fin']))) : '-' ?>
                            <?php else: ?>
                                <span class="badge bg-secondary">Aucun stage</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$s['stage_id']): ?>
                                <span class="text-muted">—</span>
                            <?php elseif ($s['encadrant_id']): ?>
                                <?php if ((int)$s['encadrant_id'] === (int)$moi['id']): ?>
                                    <span class="badge bg-primary">C'est déjà le tien</span>
                                <?php else: ?>
                                    <span class="badge bg-secondary"><?= htmlspecialchars($s['enc_nom'].' '.$s['enc_prenom']) ?></span>
                                <?php endif; ?>
                            <?php else: ?>
                                <span class="badge bg-danger">Non affecté</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if (!$s['stage_id']): ?>
                                <form method="POST"
                                      onsubmit="return confirm('Prendre en charge <?= htmlspecialchars($s['nom'].' '.$s['prenom']) ?> ? Un stage (Initiation, 1 mois à partir d\'aujourd\'hui) sera créé — le RH pourra ajuster le type et les dates ensuite.');">
<?= csrf_field() ?>
                                    <input type="hidden" name="action" value="creer_et_choisir">
                                    <input type="hidden" name="stagiaire_id" value="<?= (int)$s['stagiaire_id'] ?>">
                                    <button class="btn btn-sm btn-primary">Choisir</button>
                                </form>
                            <?php elseif (empty($s['encadrant_id'])): ?>
                                <form method="POST" onsubmit="return confirm('Prendre en charge <?= htmlspecialchars($s['nom'].' '.$s['prenom']) ?> ?');">
<?= csrf_field() ?>
                                    <input type="hidden" name="action" value="choisir">
                                    <input type="hidden" name="stage_id" value="<?= (int)$s['stage_id'] ?>">
                                    <button class="btn btn-sm btn-primary">Choisir</button>
                                </form>
                            <?php elseif ((int)$s['encadrant_id'] === (int)$moi['id']): ?>
                                <a class="btn btn-sm btn-secondary" href="<?= ENCADRANT_URL ?>/suivi_stagiaire.php?id=<?= (int)$s['stage_id'] ?>">Suivi</a>
                            <?php else: ?>
                                <span class="text-muted">—</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>