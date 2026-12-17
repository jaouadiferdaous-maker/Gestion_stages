<?php
/**
 * mes_taches.php — vue globale des tâches de l'encadrant, tous
 * stagiaires confondus (contrairement à suivi_stagiaire.php qui ne
 * montre que les tâches d'UN stage à la fois).
 */

require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole('encadrant');
if ($_SERVER['REQUEST_METHOD'] === 'POST') { csrf_check(); }

$stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$moi = $stmt->fetch();

if (!$moi) { $moi = ensureEncadrantFiche($pdo, (int)$_SESSION['user_id']); }

$navActive = 'taches';
$message = "";

/* ---------------------------------------------------------
   Ajouter PLUSIEURS tâches d'un coup (une ligne par tâche, avec
   une échéance propre à chacune) pour définir le plan de travail
   complet d'un stagiaire.
   --------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'ajouter_taches_lot') {
    $stageId  = (int)($_POST['stage_id'] ?? 0);

    $titresBruts    = $_POST['titres'] ?? [];
    $echeancesBrutes = $_POST['echeances'] ?? [];

    // On ne garde que les lignes où un titre a été saisi ; l'échéance
    // correspondante (même index) suit, vide si non renseignée.
    $lignes = [];
    foreach ((array)$titresBruts as $idx => $t) {
        $t = trim((string)$t);
        if ($t === '') {
            continue;
        }
        $lignes[] = [
            'titre'    => $t,
            'echeance' => trim((string)($echeancesBrutes[$idx] ?? '')) ?: null,
        ];
    }

    $stmtS = $pdo->prepare("
        SELECT st.*, u.id AS stagiaire_user_id
        FROM stages st
        INNER JOIN stagiaires s ON s.id = st.stagiaire_id
        LEFT JOIN users u ON u.id = s.user_id
        WHERE st.id = ? AND st.encadrant_id = ?
    ");
    $stmtS->execute([$stageId, $moi['id']]);
    $stageChoisi = $stmtS->fetch();

    if (!$lignes) {
        $message = "<div class='alert alert-danger'>Entre au moins un titre de tâche.</div>";
    } elseif (!$stageChoisi) {
        $message = "<div class='alert alert-danger'>Stagiaire invalide.</div>";
    } elseif (!$stageChoisi['stagiaire_user_id']) {
        $message = "<div class='alert alert-warning'>Ce stagiaire n'a pas encore de compte de connexion : les tâches ne peuvent pas lui être assignées.</div>";
    } else {
        $ins = $pdo->prepare("
            INSERT INTO taches (titre, stagiaire_id, stage_id, assignee_a, statut, date_echeance, cree_par, created_at)
            VALUES (?, ?, ?, ?, 'A_faire', ?, ?, NOW())
        ");
        foreach ($lignes as $ligne) {
            $ins->execute([
                $ligne['titre'], $stageChoisi['stagiaire_id'], $stageChoisi['id'],
                $stageChoisi['stagiaire_user_id'], $ligne['echeance'], $_SESSION['user_id']
            ]);
        }
        $message = "<div class='alert alert-success'>" . count($lignes) . " tâche(s) ajoutée(s).</div>";
    }
}

/* ---------------------------------------------------------
   Le statut d'une tâche (À faire / En cours / Terminée) est
   mis à jour par le STAGIAIRE lui-même (stagiaire/mes_taches.php).
   L'encadrant ne fait que consulter — pas de formulaire de
   changement de statut ici.
   --------------------------------------------------------- */


/* ---------------------------------------------------------
   Actions de l'encadrant sur ses tâches : changer le statut
   (À faire / En cours / Terminée) ou supprimer une tâche.
   --------------------------------------------------------- */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['changer_statut', 'supprimer_tache'], true)) {
    $tacheId = (int)($_POST['tache_id'] ?? 0);
    if ($_POST['action'] === 'changer_statut'
        && in_array($_POST['statut'] ?? '', ['A_faire', 'En_cours', 'Terminée'], true)) {
        $pdo->prepare("UPDATE taches SET statut = ? WHERE id = ? AND cree_par = ?")
            ->execute([$_POST['statut'], $tacheId, $_SESSION['user_id']]);
        $message = "<div class='alert alert-success'>Statut de la tâche mis à jour.</div>";
    } elseif ($_POST['action'] === 'supprimer_tache') {
        $pdo->prepare("DELETE FROM taches WHERE id = ? AND cree_par = ?")
            ->execute([$tacheId, $_SESSION['user_id']]);
        $message = "<div class='alert alert-success'>Tâche supprimée.</div>";
    }
}

/* ---------------------------------------------------------
   Mes stagiaires (pour le sélecteur du formulaire d'ajout)
   --------------------------------------------------------- */
$stmtMes = $pdo->prepare("
    SELECT st.id AS stage_id, s.nom, s.prenom, st.date_debut, st.date_fin
    FROM stages st
    INNER JOIN stagiaires s ON s.id = st.stagiaire_id
    WHERE st.encadrant_id = ?
      AND st.id = (
          SELECT s2.id FROM stages s2
          WHERE s2.stagiaire_id = st.stagiaire_id
            AND s2.encadrant_id = st.encadrant_id
          ORDER BY s2.date_debut DESC, s2.id DESC LIMIT 1
      )
    ORDER BY s.nom, s.prenom
");
$stmtMes->execute([$moi['id']]);
$mesStagiairesPourForm = $stmtMes->fetchAll();

/* ---------------------------------------------------------
   Filtres
   --------------------------------------------------------- */
$filtreStatut = $_GET['statut'] ?? '';   // '' | A_faire | En_cours | Terminée
$q            = trim($_GET['q'] ?? '');

$sql = "
    SELECT
        t.*,
        s.nom, s.prenom,
        st.type_stage
    FROM taches t
    LEFT JOIN stagiaires s ON s.id = t.stagiaire_id
    LEFT JOIN stages st ON st.id = t.stage_id
    WHERE t.cree_par = ?
";
$params = [$_SESSION['user_id']];

if ($filtreStatut !== '' && in_array($filtreStatut, ['A_faire', 'En_cours', 'Terminée'], true)) {
    $sql .= " AND t.statut = ?";
    $params[] = $filtreStatut;
}

if ($q !== '') {
    $sql .= " AND (t.titre LIKE ? OR s.nom LIKE ? OR s.prenom LIKE ?)";
    $like = "%$q%";
    array_push($params, $like, $like, $like);
}

$sql .= " ORDER BY FIELD(t.statut,'A_faire','En_cours','Terminée'), t.date_echeance IS NULL, t.date_echeance ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$taches = $stmt->fetchAll();

/* Compteurs pour les onglets de filtre */
$stmtC = $pdo->prepare("SELECT statut, COUNT(*) AS nb FROM taches WHERE cree_par = ? GROUP BY statut");
$stmtC->execute([$_SESSION['user_id']]);
$compteurs = ['A_faire' => 0, 'En_cours' => 0, 'Terminée' => 0];
foreach ($stmtC->fetchAll() as $c) {
    $compteurs[$c['statut']] = (int)$c['nb'];
}
$totalTaches = array_sum($compteurs);
?>
<!doctype html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Mes tâches</title>
<link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
</head>
<body>

<?php include __DIR__ . '/_nav.php'; ?>
<div class="gs-main">
    <div class="d-flex justify-content-between align-items-center flex-wrap mb-1 gap-2">
        <h2 class="gs-page-title"><i class="fa-solid fa-list-check text-primary me-1"></i> Mes tâches</h2>
        <span class="badge bg-primary"><?= $totalTaches ?> tâche(s) au total</span>
    </div>

    <?= $message ?>

    <?php if (!$mesStagiairesPourForm): ?>
        <div class="alert alert-info">
            Tu n'as pas encore de stagiaire affecté — va d'abord sur
            <a href="<?= ENCADRANT_URL ?>/choisir_stagiaire.php">Choisir un stagiaire</a>.
        </div>
    <?php else: ?>
        <div class="card mb-3">
            <div class="card-body">
                <h6 class="mb-1">+ Ajouter des tâches</h6>
                <p class="text-muted small mb-3">Une ligne = une tâche. Ajoute-en une seule pour une tâche ponctuelle, ou plusieurs pour tout le plan de travail.</p>
                <form method="POST" id="formLot">
<?= csrf_field() ?>
                    <input type="hidden" name="action" value="ajouter_taches_lot">
                    <div class="row g-2 mb-2">
                        <div class="col-12">
                            <select name="stage_id" id="selectStagiaire" class="form-select" required>
                                <option value="">-- Stagiaire --</option>
                                <?php foreach ($mesStagiairesPourForm as $ms): ?>
                                    <option value="<?= (int)$ms['stage_id'] ?>"
                                            data-debut="<?= htmlspecialchars($ms['date_debut'] ?? '') ?>"
                                            data-fin="<?= htmlspecialchars($ms['date_fin'] ?? '') ?>">
                                        <?= htmlspecialchars($ms['nom'].' '.$ms['prenom']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div id="lignesTaches">
                        <div class="d-flex gap-2 mb-2 ligne-tache">
                            <input type="text" name="titres[]" class="form-control" placeholder="Titre de la tâche" required>
                            <input type="date" name="echeances[]" class="form-control" style="max-width:170px;" title="Échéance (facultatif)">
                            <button type="button" class="btn btn-outline-danger btn-retirer" title="Retirer cette ligne"><i class="fas fa-xmark"></i></button>
                        </div>
                    </div>

                    <div class="d-flex gap-2 mb-3">
                        <button type="button" id="btnAjouterLigne" class="btn btn-secondary btn-sm">
                            <i class="fas fa-plus"></i> Ajouter une ligne
                        </button>
                        <button type="button" id="btnModele" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-wand-magic-sparkles"></i> Modèle par semaine
                        </button>
                    </div>

                    <button class="btn btn-primary"><i class="fas fa-list-check"></i> Créer <span id="labelNb">la tâche</span></button>
                </form>
            </div>

        </div>
    <?php endif; ?>

    <script>
    (function () {
        var conteneur = document.getElementById('lignesTaches');
        var btnAjouter = document.getElementById('btnAjouterLigne');
        var btnModele = document.getElementById('btnModele');
        var labelNb = document.getElementById('labelNb');
        var selectStagiaire = document.getElementById('selectStagiaire');

        function creerLigne(placeholder, valeur, echeanceISO) {
            var div = document.createElement('div');
            div.className = 'd-flex gap-2 mb-2 ligne-tache';
            div.innerHTML =
                '<input type="text" name="titres[]" class="form-control" placeholder="' + (placeholder || 'Titre de la tâche') + '" value="' + (valeur || '') + '">' +
                '<input type="date" name="echeances[]" class="form-control" style="max-width:170px;" title="Échéance (facultatif)" value="' + (echeanceISO || '') + '">' +
                '<button type="button" class="btn btn-outline-danger btn-retirer" title="Retirer cette ligne"><i class="fas fa-xmark"></i></button>';
            conteneur.appendChild(div);
            majLabel();
        }

        function majLabel() {
            var n = conteneur.querySelectorAll('.ligne-tache').length;
            labelNb.textContent = n > 1 ? 'les ' + n + ' tâches' : 'la tâche';
        }

        function formatISO(d) {
            return d.toISOString().slice(0, 10);
        }

        btnAjouter.addEventListener('click', function () { creerLigne(); });

        btnModele.addEventListener('click', function () {
            var option = selectStagiaire.options[selectStagiaire.selectedIndex];
            var debutStr = option ? option.getAttribute('data-debut') : '';
            var finStr = option ? option.getAttribute('data-fin') : '';

            if (!debutStr || !finStr) {
                alert('Choisis d\'abord un stagiaire (ses dates de stage servent à calculer le nombre de semaines).');
                return;
            }

            var debut = new Date(debutStr);
            var fin = new Date(finStr);
            var joursTotal = Math.round((fin - debut) / (1000 * 60 * 60 * 24));
            var nbSemaines = Math.max(1, Math.ceil(joursTotal / 7));

            for (var i = 0; i < nbSemaines; i++) {
                var debutSemaine = new Date(debut);
                debutSemaine.setDate(debutSemaine.getDate() + (i * 7));
                var finSemaine = new Date(debutSemaine);
                finSemaine.setDate(finSemaine.getDate() + 6);
                if (finSemaine > fin) { finSemaine = fin; }

                var label = 'Semaine ' + (i + 1) + ' : ';
                creerLigne(label + '...', label, formatISO(finSemaine));
            }
        });

        conteneur.addEventListener('click', function (e) {
            var btn = e.target.closest('.btn-retirer');
            if (!btn) return;
            var lignes = conteneur.querySelectorAll('.ligne-tache');
            if (lignes.length > 1) {
                btn.closest('.ligne-tache').remove();
            } else {
                btn.closest('.ligne-tache').querySelectorAll('input').forEach(function (i) { i.value = ''; });
            }
            majLabel();
        });
    })();
    </script>

    <div class="tabs">
        <a href="?statut=" class="<?= $filtreStatut === '' ? 'on' : '' ?>">Toutes (<?= $totalTaches ?>)</a>
        <a href="?statut=A_faire" class="<?= $filtreStatut === 'A_faire' ? 'on' : '' ?>">À faire (<?= $compteurs['A_faire'] ?>)</a>
        <a href="?statut=En_cours" class="<?= $filtreStatut === 'En_cours' ? 'on' : '' ?>">En cours (<?= $compteurs['En_cours'] ?>)</a>
        <a href="?statut=Terminée" class="<?= $filtreStatut === 'Terminée' ? 'on' : '' ?>">Terminées (<?= $compteurs['Terminée'] ?>)</a>
    </div>

    <form method="GET" class="row g-2 mb-3">
        <input type="hidden" name="statut" value="<?= htmlspecialchars($filtreStatut) ?>">
        <div class="col-md-8">
            <input type="search" name="q" class="form-control" placeholder="Titre de la tâche, nom du stagiaire..." value="<?= htmlspecialchars($q) ?>">
        </div>
        <div class="col-md-4">
            <button class="btn btn-primary w-100">Rechercher</button>
        </div>
    </form>

    <?php if (!$taches): ?>
        <p class="text-muted text-center py-4">Aucune tâche ne correspond à ces filtres.</p>
    <?php else: ?>
        <div class="list-group">
            <?php foreach ($taches as $t):
                $enRetard = !empty($t['date_echeance']) && $t['statut'] !== 'Terminée' && $t['date_echeance'] < date('Y-m-d');
            ?>
                <div class="list-group-item">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2">
                        <div>
                            <strong><?= htmlspecialchars($t['titre']) ?></strong>
                            <br>
                            <small class="text-muted">
                                <?php if ($t['stagiaire_id']): ?>
                                    <a href="<?= ENCADRANT_URL ?>/suivi_stagiaire.php?id=<?= (int)$t['stage_id'] ?>">
                                        <?= htmlspecialchars($t['nom'].' '.$t['prenom']) ?>
                                    </a>
                                    <?php if ($t['type_stage']): ?> — <?= htmlspecialchars(str_replace('_',' ',$t['type_stage'])) ?><?php endif; ?>
                                <?php else: ?>
                                    Stagiaire supprimé
                                <?php endif; ?>
                            </small>
                            <?php if (!empty($t['description'])): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($t['description']) ?></small>
                            <?php endif; ?>
                            <?php if (!empty($t['date_echeance'])): ?>
                                <br><small class="<?= $enRetard ? 'retard' : 'text-muted' ?>">
                                    Échéance : <?= htmlspecialchars(date('d/m/Y', strtotime($t['date_echeance']))) ?>
                                    <?= $enRetard ? ' — en retard' : '' ?>
                                </small>
                            <?php endif; ?>
                        </div>
                        <?php
                            $badgeStatut = ['A_faire' => 'secondary', 'En_cours' => 'primary', 'Terminée' => 'success'];
                            $labelStatut = ['A_faire' => 'À faire', 'En_cours' => 'En cours', 'Terminée' => 'Terminée'];
                        ?>
                        <div class="text-end">
                            <span class="badge bg-<?= $badgeStatut[$t['statut']] ?? 'secondary' ?>">
                                <?= $labelStatut[$t['statut']] ?? htmlspecialchars($t['statut']) ?>
                            </span>
                            <div class="task-actions mt-2">
                                <?php if ($t['statut'] !== 'En_cours'): ?>
                                <form method="POST">
<?= csrf_field() ?>
                                    <input type="hidden" name="action" value="changer_statut">
                                    <input type="hidden" name="tache_id" value="<?= (int)$t['id'] ?>">
                                    <input type="hidden" name="statut" value="En_cours">
                                    <button class="btn btn-outline-primary btn-sm" title="Marquer en cours"><i class="fa-solid fa-play"></i> En cours</button>
                                </form>
                                <?php endif; ?>
                                <?php if ($t['statut'] !== 'Terminée'): ?>
                                <form method="POST">
<?= csrf_field() ?>
                                    <input type="hidden" name="action" value="changer_statut">
                                    <input type="hidden" name="tache_id" value="<?= (int)$t['id'] ?>">
                                    <input type="hidden" name="statut" value="Terminée">
                                    <button class="btn btn-outline-success btn-sm" title="Marquer terminée"><i class="fa-solid fa-check"></i> Terminée</button>
                                </form>
                                <?php else: ?>
                                <form method="POST">
<?= csrf_field() ?>
                                    <input type="hidden" name="action" value="changer_statut">
                                    <input type="hidden" name="tache_id" value="<?= (int)$t['id'] ?>">
                                    <input type="hidden" name="statut" value="A_faire">
                                    <button class="btn btn-outline-secondary btn-sm" title="Rouvrir la tâche"><i class="fa-solid fa-rotate-left"></i> Rouvrir</button>
                                </form>
                                <?php endif; ?>
                                <form method="POST" onsubmit="return confirm('Supprimer cette tâche ?');">
<?= csrf_field() ?>
                                    <input type="hidden" name="action" value="supprimer_tache">
                                    <input type="hidden" name="tache_id" value="<?= (int)$t['id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" title="Supprimer"><i class="fa-solid fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>