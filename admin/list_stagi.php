<?php
/**
 * list_stagi.php — liste des stagiaires avec gestion du compte d'accès.
 *
 * Correction principale : le compte se rattache au stagiaire par
 * `stagiaires.user_id` (UNIQUE + clé étrangère vers users.id).
 * L'ancienne jointure `u.stagiaire_id = s.id` visait une colonne qui
 * n'existe pas dans la table `users`, donc la requête échouait.
 *
 * Les colonnes `users.statut` et `users.must_change_password` sont
 * détectées au chargement : la page fonctionne avant comme après
 * l'exécution de sql/03_comptes.sql, et affiche un rappel tant que
 * le script n'est pas passé.
 */

require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";

checkRole(['admin', 'rh']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

/* ---------------------------------------------------------
   Noms de tes pages — modifie ici si les fichiers diffèrent
   --------------------------------------------------------- */
$PAGE_MODIFIER = BASE_URL . "/admin/edit_stagiaire.php";   // attend ?id=<stagiaire_id>

/* ---------------------------------------------------------
   Message flash posé par creer_compte_stagiaire.php
   --------------------------------------------------------- */
$flash = $_SESSION['flash'] ?? null;
unset($_SESSION['flash']);

/* Jeton CSRF pour les formulaires d'action */
if (empty($_SESSION['csrf'])) {
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
}
$csrf = $_SESSION['csrf'];

/* ---------------------------------------------------------
   Colonnes optionnelles de `users` (ajoutées par sql/03_comptes.sql)
   --------------------------------------------------------- */
$colsUsers      = $pdo->query("SHOW COLUMNS FROM users")->fetchAll(PDO::FETCH_COLUMN);
$hasStatut      = in_array('statut', $colsUsers, true);
$hasMustChange  = in_array('must_change_password', $colsUsers, true);

$selStatut = $hasStatut     ? "u.statut"               : "'actif'";
$selMdp    = $hasMustChange ? "u.must_change_password" : "0";

/* ---------------------------------------------------------
   Filtres
   --------------------------------------------------------- */
$q     = trim($_GET["q"] ?? "");
$annee = isset($_GET["annee"]) ? (int)$_GET["annee"] : null;

$mode          = $_GET['mode'] ?? 'active';        // active | archive
$isArchive     = ($mode === 'archive');
$stageArchived = $isArchive ? 1 : 0;

$compte = $_GET['compte'] ?? '';                   // '' | sans | jamais | actif | inactif

/* ---------------------------------------------------------
   Liste des années
   --------------------------------------------------------- */
$yearsStmt = $pdo->prepare("
  SELECT DISTINCT annee
  FROM stages
  WHERE archived = ?
  ORDER BY annee DESC
");
$yearsStmt->execute([$stageArchived]);
$years = array_map('intval', $yearsStmt->fetchAll(PDO::FETCH_COLUMN));

if (!$years) {
    $years = [(int)date("Y")];
}
if ($annee === null) {
    $annee = (int)$years[0];
}

/* ---------------------------------------------------------
   Requête principale
   --------------------------------------------------------- */
$sql = "
SELECT
    s.id AS stagiaire_id,
    s.nom,
    s.prenom,
    s.cin,
    s.specialite,
    s.email,
    s.telephone,

    st.id         AS stage_id,
    st.type_stage AS type_stage,
    st.statut     AS statut,
    st.date_debut,
    st.annee,

    e.id     AS encadrant_id,
    e.nom    AS enc_nom,
    e.prenom AS enc_prenom,

    u.id                   AS compte_id,
    u.username             AS compte_username,
    $selStatut   AS compte_statut,
    u.last_login AS compte_last_login,
    $selMdp      AS compte_mdp_provisoire

FROM stagiaires s

LEFT JOIN stages st
    ON st.id = (
        SELECT s2.id
        FROM stages s2
        WHERE s2.stagiaire_id = s.id
          AND s2.archived = ?
          AND (? = 1 OR s2.annee = ?)
        ORDER BY s2.date_debut DESC, s2.id DESC
        LIMIT 1
    )

LEFT JOIN encadrants e
    ON e.id = st.encadrant_id

LEFT JOIN users u
    ON u.id = s.user_id

WHERE s.archived = ?
";

$params = [
    $stageArchived,
    $isArchive ? 1 : 0,
    $annee,
    $isArchive ? 1 : 0
];

if ($q !== "") {
    $sql .= " AND (
        s.nom LIKE ?
        OR s.prenom LIKE ?
        OR s.cin LIKE ?
        OR s.email LIKE ?
        OR s.specialite LIKE ?
        OR IFNULL(st.type_stage,'') LIKE ?
        OR IFNULL(st.statut,'') LIKE ?
        OR IFNULL(u.username,'') LIKE ?
        OR CONCAT(IFNULL(e.nom,''), ' ', IFNULL(e.prenom,'')) LIKE ?
    )";

    $like = "%$q%";
    array_push($params, $like, $like, $like, $like, $like, $like, $like, $like, $like);
}

/* Filtre sur l'état du compte */
switch ($compte) {
    case 'sans':
        $sql .= " AND s.user_id IS NULL";
        break;
    case 'jamais':
        $sql .= " AND u.id IS NOT NULL AND u.last_login IS NULL";
        break;
    case 'actif':
        $sql .= $hasStatut
            ? " AND u.statut = 'actif' AND u.last_login IS NOT NULL"
            : " AND u.id IS NOT NULL AND u.last_login IS NOT NULL";
        break;
    case 'inactif':
        // sans la colonne statut, aucun compte ne peut être suspendu
        $sql .= $hasStatut ? " AND u.statut = 'inactif'" : " AND 1 = 0";
        break;
}

$sql .= " ORDER BY s.nom, s.prenom";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$stagiaires = $stmt->fetchAll(PDO::FETCH_ASSOC);

/* ---------------------------------------------------------
   Pastille d'état du compte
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

function e_($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

$i = 1;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <link rel="stylesheet" href="<?= ASSETS_URL ?>/css/app.css?v=<?= ASSETS_VER ?>">
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Stagiaires — Gestion des Stages</title>
</head>
<body>

<?php $navActiveAdmin='stagiaires'; require __DIR__ . '/../includes/admin_sidebar.php'; ?>

<div class="main-wrapper">

  <?php require __DIR__ . '/../includes/admin_topbar.php'; ?>

  <main class="main-content">

    <div class="header">
      <div>
        <h2><?= $isArchive ? 'Stagiaires archivés' : 'Stagiaires' ?></h2>
        <p><?= count($stagiaires) ?> résultat(s)<?= $isArchive ? '' : ' — Année ' . e_((string)$annee) ?></p>
      </div>
      <div>
        <a class="btn btn-primary" href="<?= ADMIN_URL ?>/ajouter.php">
          <i class="fas fa-plus"></i> Ajouter un stagiaire
        </a>
      </div>
    </div>

    <?php if ($flash): ?>
      <div class="alert-box <?= $flash['ok'] ? 'alert-ok' : 'alert-ko' ?>">
        <strong><?= e_($flash['message']) ?></strong>

        <?php if (!empty($flash['mot_de_passe'])): ?>
          <div class="creds">
            Identifiant : <code><?= e_($flash['username']) ?></code>
            &nbsp;&nbsp;
            Mot de passe provisoire : <code><?= e_($flash['mot_de_passe']) ?></code>
            <small>
              Note-le maintenant — il ne sera plus affiché. Le stagiaire choisira
              son propre mot de passe à la première connexion.
            </small>
          </div>
        <?php endif; ?>
      </div>
    <?php endif; ?>

    <?php if (!$hasStatut || !$hasMustChange): ?>
      <div class="alert-box alert-ko">
        <strong>Script SQL non exécuté.</strong>
        La liste fonctionne, mais suspendre un accès et forcer le changement de
        mot de passe restent indisponibles. Colle ceci dans phpMyAdmin &rarr; base
        <em>gestion_stages</em> &rarr; onglet SQL :
        <div class="creds">
          <code style="display:block;white-space:pre-wrap;">ALTER TABLE `users`
  ADD COLUMN `statut` ENUM('actif','inactif') NOT NULL DEFAULT 'actif' AFTER `role`,
  ADD COLUMN `must_change_password` TINYINT(1) NOT NULL DEFAULT 0 AFTER `statut`;</code>
        </div>
      </div>
    <?php endif; ?>

    <div class="tabs">
      <a href="?mode=active"  class="<?= $isArchive ? '' : 'on' ?>">Actifs</a>
      <a href="?mode=archive" class="<?= $isArchive ? 'on' : '' ?>">Archivés</a>
    </div>

    <form class="filters" method="GET" action="<?= ADMIN_URL ?>/list_stagi.php">
      <input type="hidden" name="mode" value="<?= e_($mode) ?>">

      <input type="search" name="q" value="<?= e_($q) ?>"
             placeholder="Nom, CIN, e-mail, spécialité, encadrant...">

      <?php if (!$isArchive): ?>
        <select name="annee">
          <?php foreach ($years as $y): ?>
            <option value="<?= (int)$y ?>" <?= ((int)$y === $annee) ? 'selected' : '' ?>>
              Année <?= (int)$y ?>
            </option>
          <?php endforeach; ?>
        </select>
      <?php endif; ?>

      <select name="compte">
        <option value="">Tous les comptes</option>
        <option value="sans"    <?= $compte === 'sans'    ? 'selected' : '' ?>>Sans compte</option>
        <option value="jamais"  <?= $compte === 'jamais'  ? 'selected' : '' ?>>Jamais connecté</option>
        <option value="actif"   <?= $compte === 'actif'   ? 'selected' : '' ?>>Compte actif</option>
        <option value="inactif" <?= $compte === 'inactif' ? 'selected' : '' ?>>Suspendu</option>
      </select>

      <button class="btn btn-primary" type="submit"><i class="fas fa-filter"></i> Filtrer</button>
      <a class="btn" href="<?= ADMIN_URL ?>/list_stagi.php?mode=<?= e_($mode) ?>">Réinitialiser</a>
    </form>

    <div class="panel">
      <table class="simple">
        <thead>
          <tr>
            <th>#</th>
            <th>Stagiaire</th>
            <th>Spécialité</th>
            <th>Stage</th>
            <th>Encadrant</th>
            <th>Compte</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>

        <?php if (!$stagiaires): ?>
          <tr>
            <td colspan="7"><div class="empty-msg">Aucun stagiaire ne correspond à ces filtres.</div></td>
          </tr>
        <?php endif; ?>

        <?php foreach ($stagiaires as $r):
            $id = (int)$r['stagiaire_id'];
            [$pillClasse, $pillTexte] = badge_compte($r);
            $termine = ($r['statut'] === 'Termine');
        ?>
          <tr>
            <td data-col="#"><?= $i++ ?></td>

            <td data-col="Stagiaire">
              <div>
                <strong><?= e_($r['nom'] . ' ' . $r['prenom']) ?></strong>
                <div class="sub"><?= e_($r['email']) ?></div>
                <div class="sub">CIN <?= e_($r['cin'] ?: '—') ?></div>
              </div>
            </td>

            <td data-col="Spécialité"><?= e_($r['specialite'] ?: '—') ?></td>

            <td data-col="Stage">
              <?php if (!empty($r['stage_id'])): ?>
                <div><?= e_($r['type_stage'] ?: 'Stage') ?></div>
                <span class="status-pill <?= $termine ? 'status-termine' : 'status-en_cours' ?>">
                  <?= $termine ? 'Terminé' : 'En cours' ?>
                </span>
                <?php if (!empty($r['date_debut'])): ?>
                  <div class="sub">Début : <?= e_(date('d/m/Y', strtotime($r['date_debut']))) ?></div>
                <?php endif; ?>
              <?php else: ?>
                <span class="status-pill pill-gris">Aucun stage</span>
              <?php endif; ?>
            </td>

            <td data-col="Encadrant">
              <?= $r['encadrant_id']
                    ? e_($r['enc_nom'] . ' ' . $r['enc_prenom'])
                    : '<span class="status-pill pill-orange">Non affecté</span>' ?>
            </td>

            <td data-col="Compte">
              <span class="status-pill <?= $pillClasse ?>"><?= e_($pillTexte) ?></span>
              <?php if (!empty($r['compte_username'])): ?>
                <div class="sub"><?= e_($r['compte_username']) ?></div>
                <div class="sub">
                  <?= $r['compte_last_login']
                        ? 'Vu le ' . e_(date('d/m/Y H:i', strtotime($r['compte_last_login'])))
                        : 'Jamais connecté' ?>
                </div>
              <?php endif; ?>
            </td>

            <td data-col="Actions">
              <div class="actions">

                <?php if (!empty($r['stage_id'])): ?>
                <a class="btn" href="<?= ADMIN_URL ?>/bilan.php?stage_id=<?= (int)$r['stage_id'] ?>" title="Bilan de fin de stage">Bilan</a>
                <?php endif; ?>
                <a class="btn" href="<?= ADMIN_URL ?>/details_stagiaire.php?id=<?= $id ?>" title="Voir la fiche complète">
                  <i class="fas fa-eye"></i>
                </a>
                <a class="btn" href="<?= $PAGE_MODIFIER ?>?id=<?= $id ?>" title="Modifier">
                  <i class="fas fa-pen"></i>
                </a>
                <?php if ($isArchive): ?>
                <a class="btn" href="<?= ADMIN_URL ?>/restore_stagiaire.php?id=<?= $id ?>&csrf=<?= csrf_token() ?>"
                   title="Restaurer" onclick="return confirm('Restaurer ce stagiaire et ses stages ?');">
                  <i class="fas fa-box-open"></i>
                </a>
                <?php else: ?>
                <a class="btn" href="<?= ADMIN_URL ?>/archive_stagiaire.php?id=<?= $id ?>&csrf=<?= csrf_token() ?>"
                   title="Archiver" onclick="return confirm('Archiver ce stagiaire et ses stages ?');">
                  <i class="fas fa-box-archive"></i>
                </a>
                <?php endif; ?>
                <a class="btn btn-danger" href="<?= ADMIN_URL ?>/delete_stagi.php?id=<?= $id ?>&csrf=<?= csrf_token() ?>"
                   title="Supprimer définitivement"
                   onclick="return confirm('Supprimer définitivement ce stagiaire (stages, tâches, présences, rapports et évaluation seront aussi supprimés) ?');">
                  <i class="fas fa-trash"></i>
                </a>

                <?php if (!empty($r['compte_id'])): ?>

                  <form method="POST" action="<?= ADMIN_URL ?>/creer_compte_stagiaire.php"
                        onsubmit="return confirm('Réinitialiser le mot de passe de <?= e_($r['nom'] . ' ' . $r['prenom']) ?> ?');">
                    <input type="hidden" name="csrf" value="<?= e_($csrf) ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="action" value="reinitialiser">
                    <button class="btn" type="submit" title="Réinitialiser le mot de passe">
                      <i class="fas fa-key"></i> Réinitialiser
                    </button>
                  </form>

                  <?php if ($hasStatut): ?>
                  <form method="POST" action="<?= ADMIN_URL ?>/creer_compte_stagiaire.php"
                        onsubmit="return confirm('Confirmer cette action pour <?= e_($r['nom'] . ' ' . $r['prenom']) ?> ?');">
                    <input type="hidden" name="csrf" value="<?= e_($csrf) ?>">
                    <input type="hidden" name="id" value="<?= $id ?>">
                    <input type="hidden" name="action" value="basculer">
                    <button class="btn <?= $r['compte_statut'] === 'actif' ? 'btn-danger' : '' ?>" type="submit">
                      <i class="fas <?= $r['compte_statut'] === 'actif' ? 'fa-user-slash' : 'fa-user-check' ?>"></i>
                      <?= $r['compte_statut'] === 'actif' ? 'Suspendre' : 'Rétablir' ?>
                    </button>
                  </form>
                  <?php endif; ?>

                <?php endif; ?>

              </div>
            </td>
          </tr>
        <?php endforeach; ?>

        </tbody>
      </table>
    </div>

  </main>

  <div class="footer-bar">
    Gestion des Stages © <?= date('Y') ?> — Développé par Ferdaous Jaouadi
  </div>
</div>

<script src="<?= ASSETS_URL ?>/js/script.js?v=<?= ASSETS_VER ?>"></script>
</body>
</html>