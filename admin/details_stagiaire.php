<?php
/**
 * details_stagiaire.php — fiche complète d'un stagiaire, côté Admin/RH.
 *
 * Remplace l'ancien lien "Voir" de list_stagi.php qui ne menait qu'aux
 * détails du stage. Ici on regroupe tout ce que le RH a besoin de voir
 * sur UN stagiaire : ses infos, son compte (jamais le mot de passe),
 * son/ses stage(s), ses documents (rapport, attestation) et ses
 * présences.
 *
 * Accès : ?id=<stagiaires.id>
 */

require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";

checkRole(['admin', 'rh']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

function e_($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function fmtDate($v, $withTime = false): string
{
    if (empty($v)) {
        return '—';
    }
    return date($withTime ? 'd/m/Y H:i' : 'd/m/Y', strtotime($v));
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    $_SESSION['flash'] = ['ok' => false, 'message' => "Stagiaire invalide."];
    header("Location: " . ADMIN_URL . "/list_stagi.php");
    exit;
}

/* ---------------------------------------------------------
   Colonnes optionnelles de `users`
   --------------------------------------------------------- */
$colsUsers     = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
$hasStatut     = in_array('statut', $colsUsers, true);
$hasMustChange = in_array('must_change_password', $colsUsers, true);
$selStatut     = $hasStatut     ? "u.statut"               : "'actif'";
$selMdp        = $hasMustChange ? "u.must_change_password" : "0";

/* ---------------------------------------------------------
   Fiche stagiaire + compte
   --------------------------------------------------------- */
$stmt = $pdo->prepare("
    SELECT
        s.*,
        u.id           AS compte_id,
        u.username     AS compte_username,
        u.email        AS compte_email,
        u.created_at   AS compte_created_at,
        u.last_login   AS compte_last_login,
        $selStatut     AS compte_statut,
        $selMdp        AS compte_mdp_provisoire
    FROM stagiaires s
    LEFT JOIN users u ON u.id = s.user_id
    WHERE s.id = ?
    LIMIT 1
");
$stmt->execute([$id]);
$stg = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$stg) {
    $_SESSION['flash'] = ['ok' => false, 'message' => "Stagiaire introuvable."];
    header("Location: " . ADMIN_URL . "/list_stagi.php");
    exit;
}

$nomComplet = trim($stg['nom'] . ' ' . $stg['prenom']);

/* ---------------------------------------------------------
   Stage(s) du stagiaire (le plus récent en premier)
   --------------------------------------------------------- */
$stmt = $pdo->prepare("
    SELECT
        st.*,
        e.nom    AS enc_nom,
        e.prenom AS enc_prenom
    FROM stages st
    LEFT JOIN encadrants e ON e.id = st.encadrant_id
    WHERE st.stagiaire_id = ?
    ORDER BY st.date_debut DESC, st.id DESC
");
$stmt->execute([$id]);
$stages = $stmt->fetchAll(PDO::FETCH_ASSOC);

$stageIds = array_column($stages, 'id');

/* ---------------------------------------------------------
   Documents : rapports + attestations
   --------------------------------------------------------- */
$rapports = [];
$attestations = [];

if ($stageIds) {
    $stmt = $pdo->prepare("
        SELECT r.*, st.type_stage
        FROM rapports r
        JOIN stages st ON st.id = r.stage_id
        WHERE r.stagiaire_id = ?
        ORDER BY r.date_depot DESC
    ");
    $stmt->execute([$id]);
    $rapports = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $stmt = $pdo->prepare("
        SELECT a.*
        FROM attestations a
        WHERE a.stagiaire_id = ?
        ORDER BY a.date_generation DESC
    ");
    $stmt->execute([$id]);
    $attestations = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

/* ---------------------------------------------------------
   Présences : récapitulatif + 10 dernières
   --------------------------------------------------------- */
$stmt = $pdo->prepare("
    SELECT statut, COUNT(*) AS nb
    FROM presences
    WHERE stagiaire_id = ?
    GROUP BY statut
");
$stmt->execute([$id]);
$presenceCounts = ['Présent' => 0, 'Absent' => 0, 'Retard' => 0, 'Justifié' => 0];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $presenceCounts[$row['statut']] = (int)$row['nb'];
}

$stmt = $pdo->prepare("
    SELECT date_presence, statut, remarque
    FROM presences
    WHERE stagiaire_id = ?
    ORDER BY date_presence DESC
    LIMIT 10
");
$stmt->execute([$id]);
$dernieresPresences = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ---------------------------------------------------------
   Pastille d'état du compte (même logique que list_stagi.php)
   --------------------------------------------------------- */
function badge_compte(array $r): array
{
    if (empty($r['compte_id'])) {
        return ['pill-gris', 'Aucun compte'];
    }
    if ($r['compte_statut'] === 'inactif') {
        return ['pill-gris', 'Suspendu'];
    }
    if (empty($r['compte_last_login'])) {
        return ['pill-orange', 'Jamais connecté'];
    }
    if (!empty($r['compte_mdp_provisoire'])) {
        return ['pill-orange', 'Mot de passe provisoire'];
    }
    return ['pill-vert', 'Actif'];
}
[$pillClasse, $pillTexte] = badge_compte($stg);

$presencePillMap = [
    'Présent'  => 'pill-vert',
    'Absent'   => 'pill-gris',
    'Retard'   => 'pill-orange',
    'Justifié' => 'pill-orange',
];

$csrf = csrf_token(); // génère le jeton si absent (accès direct à la fiche)
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Fiche stagiaire — <?= e_($nomComplet) ?></title>
</head>
<body>

<?php $navActiveAdmin='stagiaires'; require __DIR__ . '/../includes/admin_sidebar.php'; ?>

<div class="main-wrapper">

  <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

  <main class="main-content">

    <div class="header">
      <div>
        <h2><?= e_($nomComplet) ?></h2>
        <p>Fiche stagiaire complète</p>
      </div>
      <div class="actions-bar">
        <a class="btn" href="<?= ADMIN_URL ?>/list_stagi.php"><i class="fas fa-arrow-left"></i> Retour à la liste</a>
        <a class="btn btn-primary" href="<?= ADMIN_URL ?>/edit_stagiaire.php?id=<?= $id ?>"><i class="fas fa-pen"></i> Modifier</a>
      </div>
    </div>

    <div class="grid">

      <!-- Informations personnelles -->
      <div class="card">
        <h3><i class="fas fa-id-card"></i> Informations personnelles</h3>
        <dl class="kv">
          <dt>Nom</dt><dd><?= e_($stg['nom'] ?: '—') ?></dd>
          <dt>Prénom</dt><dd><?= e_($stg['prenom'] ?: '—') ?></dd>
          <dt>CIN</dt><dd><?= e_($stg['cin'] ?: '—') ?></dd>
          <dt>Email</dt><dd><?= e_($stg['email'] ?: '—') ?></dd>
          <dt>Téléphone</dt><dd><?= e_($stg['telephone'] ?: '—') ?></dd>
          <dt>Établissement</dt><dd><?= e_($stg['etablissement'] ?: '—') ?></dd>
          <dt>Spécialité</dt><dd><?= e_($stg['specialite'] ?: '—') ?></dd>
          <dt>Date de naissance</dt><dd><?= fmtDate($stg['date_naissance'] ?? null) ?></dd>
          <dt>Fiche créée le</dt><dd><?= fmtDate($stg['created_at'] ?? null, true) ?></dd>
        </dl>
      </div>

      <!-- Compte -->
      <div class="card">
        <h3><i class="fas fa-lock"></i> Compte</h3>
        <dl class="kv">
          <dt>État</dt>
          <dd><span class="status-pill <?= $pillClasse ?>"><?= e_($pillTexte) ?></span></dd>

          <?php if (!empty($stg['compte_id'])): ?>
            <dt>Identifiant</dt><dd><?= e_($stg['compte_username']) ?></dd>
            <dt>Créé le</dt><dd><?= fmtDate($stg['compte_created_at'], true) ?></dd>
            <dt>Dernière connexion</dt>
            <dd><?= $stg['compte_last_login'] ? fmtDate($stg['compte_last_login'], true) : 'Jamais connecté' ?></dd>
          <?php else: ?>
            <dt></dt><dd class="sub">Le stagiaire n'a pas encore créé son compte.</dd>
          <?php endif; ?>
        </dl>

        <?php if (!empty($stg['compte_id'])): ?>
          <div class="actions-bar" style="margin-top:14px;">
            <form method="POST" action="<?= ADMIN_URL ?>/creer_compte_stagiaire.php"
                  onsubmit="return confirm('Réinitialiser le mot de passe de <?= e_($nomComplet) ?> ?');">
              <input type="hidden" name="csrf" value="<?= e_($csrf) ?>">
              <input type="hidden" name="id" value="<?= $id ?>">
              <input type="hidden" name="action" value="reinitialiser">
              <button class="btn" type="submit"><i class="fas fa-key"></i> Réinitialiser le mot de passe</button>
            </form>

            <?php if ($hasStatut): ?>
              <form method="POST" action="<?= ADMIN_URL ?>/creer_compte_stagiaire.php"
                    onsubmit="return confirm('Confirmer cette action pour <?= e_($nomComplet) ?> ?');">
                <input type="hidden" name="csrf" value="<?= e_($csrf) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <input type="hidden" name="action" value="basculer">
                <button class="btn <?= $stg['compte_statut'] === 'actif' ? 'btn-danger' : '' ?>" type="submit">
                  <i class="fas <?= $stg['compte_statut'] === 'actif' ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                  <?= $stg['compte_statut'] === 'actif' ? 'Suspendre' : 'Rétablir' ?>
                </button>
              </form>
            <?php endif; ?>
          </div>
        <?php endif; ?>
      </div>

      <!-- Stage(s) -->
      <div class="card" style="grid-column:1 / -1;">
        <h3><i class="fas fa-briefcase"></i> Stage(s)</h3>

        <?php if (!$stages): ?>
          <div class="empty-msg">Ce stagiaire n'a pas encore de stage enregistré.</div>
        <?php else: ?>
          <?php foreach ($stages as $st):
              $termine = ($st['statut'] === 'Termine');
          ?>
            <div class="stage-block">
              <h4>
                <?= e_($st['type_stage']) ?>
                <span class="status-pill <?= $termine ? 'status-termine' : 'status-en_cours' ?>">
                  <?= $termine ? 'Terminé' : 'En cours' ?>
                </span>
                <?php if (!empty($st['archived'])): ?>
                  <span class="status-pill pill-gris">Archivé</span>
                <?php endif; ?>
              </h4>
              <dl class="kv">
                <dt>Période</dt><dd><?= fmtDate($st['date_debut']) ?> — <?= fmtDate($st['date_fin']) ?></dd>
                <dt>Encadrant</dt>
                <dd><?= $st['encadrant_id'] ? e_($st['enc_nom'] . ' ' . $st['enc_prenom']) : '—' ?></dd>
                <?php if (!empty($st['sujet']) || !empty($st['titre'])): ?>
                  <dt>Sujet</dt><dd><?= e_($st['titre'] ?: $st['sujet']) ?></dd>
                <?php endif; ?>
              </dl>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Documents -->
      <div class="card">
        <h3><i class="fas fa-file-alt"></i> Documents</h3>

        <div class="doc-row fw-semibold text-muted">Rapports</div>
        <?php if (!$rapports): ?>
          <div class="empty-msg">Aucun rapport déposé.</div>
        <?php else: ?>
          <?php foreach ($rapports as $r): ?>
            <div class="doc-row">
              <div>
                <?= e_($r['type_stage']) ?>
                <div class="sub">Déposé le <?= fmtDate($r['date_depot'], true) ?></div>
              </div>
              <a class="btn" href="<?= UPLOADS_URL ?>/rapports/<?= e_($r['fichier']) ?>" target="_blank">
                <i class="fas fa-download"></i>
              </a>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>

        <div class="doc-row fw-semibold text-muted" style="margin-top:10px;">Attestations</div>
        <?php if (!$attestations): ?>
          <div class="empty-msg">Aucune attestation générée.</div>
        <?php else: ?>
          <?php foreach ($attestations as $a): ?>
            <div class="doc-row">
              <div>
                N° <?= e_($a['numero']) ?>
                <div class="sub">Générée le <?= fmtDate($a['date_generation'], true) ?></div>
              </div>
              <?php if (!empty($a['fichier'])): ?>
                <a class="btn" href="<?= UPLOADS_URL ?>/<?= e_($a['fichier']) ?>" target="_blank">
                  <i class="fas fa-download"></i>
                </a>
              <?php endif; ?>
            </div>
          <?php endforeach; ?>
        <?php endif; ?>
      </div>

      <!-- Présences -->
      <div class="card">
        <h3><i class="fas fa-calendar-check"></i> Présences</h3>

        <div class="presence-counts">
          <div class="count-box"><b><?= $presenceCounts['Présent'] ?></b><span>Présent</span></div>
          <div class="count-box"><b><?= $presenceCounts['Absent'] ?></b><span>Absent</span></div>
          <div class="count-box"><b><?= $presenceCounts['Retard'] ?></b><span>Retard</span></div>
          <div class="count-box"><b><?= $presenceCounts['Justifié'] ?></b><span>Justifié</span></div>
        </div>

        <?php if (!$dernieresPresences): ?>
          <div class="empty-msg">Aucune présence enregistrée.</div>
        <?php else: ?>
          <table class="mini">
            <thead><tr><th>Date</th><th>Statut</th><th>Remarque</th></tr></thead>
            <tbody>
              <?php foreach ($dernieresPresences as $p): ?>
                <tr>
                  <td><?= fmtDate($p['date_presence']) ?></td>
                  <td><span class="status-pill <?= $presencePillMap[$p['statut']] ?? 'pill-gris' ?>"><?= e_($p['statut']) ?></span></td>
                  <td><?= e_($p['remarque'] ?: '—') ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        <?php endif; ?>
      </div>

    </div>

  </main>

  <div class="footer-bar">
    Gestion des Stages © <?= date('Y') ?> — Développé par Ferdaous Jaouadi
  </div>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>