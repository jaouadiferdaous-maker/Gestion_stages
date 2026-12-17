<?php
/**
 * creer_compte.php — gestion du compte d'accès d'un stagiaire.
 *
 * Trois actions, toutes réutilisables autant de fois que nécessaire :
 *   action=creer          → crée le compte (une seule fois)
 *   action=reinitialiser  → génère un nouveau mot de passe provisoire
 *   action=basculer       → suspend / rétablit l'accès
 *
 * Le lien stagiaire <-> compte est `stagiaires.user_id` (UNIQUE, avec une
 * clé étrangère vers users.id). La table `users` n'a PAS de colonne
 * `stagiaire_id` : c'est ce qui cassait la version précédente.
 *
 * Résultat renvoyé à la liste via un message flash, pour que le RH
 * enchaîne les stagiaires sans changer de page.
 */

require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";

checkRole(['admin', 'rh']);

if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

$retour = BASE_URL . "/admin/list_stagi.php";

/* =========================================================
   Garde-fous : POST + jeton CSRF
   ========================================================= */

if ($_SERVER['REQUEST_METHOD'] !== 'POST'
    || empty($_SESSION['csrf'])
    || !isset($_POST['csrf'])
    || !hash_equals($_SESSION['csrf'], $_POST['csrf'])) {

    $_SESSION['flash'] = [
        'ok'      => false,
        'message' => "Action refusée : la session a expiré. Recharge la liste et réessaie."
    ];
    header("Location: " . $retour);
    exit;
}

$stagiaireId = isset($_POST['id']) ? (int)$_POST['id'] : 0;
$action      = $_POST['action'] ?? 'creer';
$faitPar     = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;

if ($stagiaireId <= 0) {
    $_SESSION['flash'] = ['ok' => false, 'message' => "Stagiaire invalide."];
    header("Location: " . $retour);
    exit;
}

/* =========================================================
   Outils
   ========================================================= */

/** Retire accents, espaces et apostrophes pour fabriquer un identifiant. */
function normaliser_pour_username($texte)
{
    $texte = mb_strtolower(trim((string)$texte), 'UTF-8');

    $accents = [
        'à'=>'a','á'=>'a','â'=>'a','ä'=>'a','ã'=>'a','å'=>'a',
        'è'=>'e','é'=>'e','ê'=>'e','ë'=>'e',
        'ì'=>'i','í'=>'i','î'=>'i','ï'=>'i',
        'ò'=>'o','ó'=>'o','ô'=>'o','ö'=>'o','õ'=>'o',
        'ù'=>'u','ú'=>'u','û'=>'u','ü'=>'u',
        'ç'=>'c','ñ'=>'n','ý'=>'y','ÿ'=>'y'
    ];
    $texte = strtr($texte, $accents);

    // ne garder que a-z et 0-9 (supprime espaces, apostrophes, tirets)
    return preg_replace('/[^a-z0-9]/', '', $texte);
}

/**
 * Mot de passe provisoire à vraie entropie.
 * L'ancien format "Stage@" . date("Y") . rand(100,999) n'offrait que
 * 900 combinaisons devinables : n'importe qui pouvait entrer sur le
 * compte d'un autre stagiaire en essayant Stage@2026100 à Stage@2026999.
 */
function mot_de_passe_provisoire($longueur = 10)
{
    $alphabet = 'ABCDEFGHJKMNPQRSTUVWXYZabcdefghijkmnpqrstuvwxyz23456789';
    $out = '';
    for ($i = 0; $i < $longueur; $i++) {
        $out .= $alphabet[random_int(0, strlen($alphabet) - 1)];
    }
    return $out;
}

function journaliser(PDO $pdo, $userId, $action, $detail = '', $faitPar = null)
{
    try {
        $pdo->prepare("
            INSERT INTO users_historique (user_id, action, detail, fait_par)
            VALUES (?, ?, ?, ?)
        ")->execute([$userId, $action, $detail, $faitPar]);
    } catch (PDOException $e) {
        // la traçabilité ne doit jamais bloquer l'action métier
    }
}

/* =========================================================
   Charger le stagiaire et son compte éventuel
   ========================================================= */

$stmt = $pdo->prepare("
    SELECT
        s.id,
        s.nom,
        s.prenom,
        s.email,
        s.user_id,
        u.id       AS compte_id,
        u.username,
        u.statut,
        u.last_login
    FROM stagiaires s
    LEFT JOIN users u ON u.id = s.user_id
    WHERE s.id = ?
    LIMIT 1
");
$stmt->execute([$stagiaireId]);
$s = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$s) {
    $_SESSION['flash'] = ['ok' => false, 'message' => "Stagiaire introuvable."];
    header("Location: " . $retour);
    exit;
}

// user_id renseigné mais compte supprimé entre-temps : on nettoie le lien
if ($s['user_id'] && !$s['compte_id']) {
    $pdo->prepare("UPDATE stagiaires SET user_id = NULL WHERE id = ?")->execute([$stagiaireId]);
    $s['user_id'] = null;
}

$nomComplet = trim($s['nom'] . ' ' . $s['prenom']);

/* =========================================================
   ACTION : créer le compte
   ========================================================= */

if ($action === 'creer') {

    if ($s['compte_id']) {
        $_SESSION['flash'] = [
            'ok'      => false,
            'message' => "$nomComplet a déjà le compte « " . $s['username'] . " ». "
                       . "Utilise « Réinitialiser » pour lui redonner un mot de passe."
        ];
        header("Location: " . $retour);
        exit;
    }

    if (empty($s['email'])) {
        $_SESSION['flash'] = ['ok' => false, 'message' => "Renseigne d'abord l'e-mail de $nomComplet."];
        header("Location: " . $retour);
        exit;
    }

    /* --- Username au format nom.prenom (ex. : benali.amine). --- */
    $base = normaliser_pour_username($s['nom']) . '.' . normaliser_pour_username($s['prenom']);
    $base = substr($base, 0, 45);          // users.username fait 50 caractères
    $username = $base;
    $n = 1;

    $check = $pdo->prepare("SELECT id FROM users WHERE username = ? LIMIT 1");
    while (true) {
        $check->execute([$username]);
        if (!$check->fetch()) {
            break;
        }
        $username = $base . $n;
        $n++;
    }

    $motDePasse = mot_de_passe_provisoire();

    try {
        $pdo->beginTransaction();

        $pdo->prepare("
            INSERT INTO users (username, email, password_hash, role, statut, must_change_password)
            VALUES (?, ?, ?, 'stagiaire', 'actif', 1)
        ")->execute([
            $username,
            $s['email'],
            password_hash($motDePasse, PASSWORD_DEFAULT)
        ]);

        $userId = (int)$pdo->lastInsertId();

        // C'est ce lien qui rattache le compte au stagiaire
        $pdo->prepare("UPDATE stagiaires SET user_id = ? WHERE id = ?")
            ->execute([$userId, $stagiaireId]);

        $pdo->commit();

    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $_SESSION['flash'] = ['ok' => false, 'message' => "Création impossible : " . $e->getMessage()];
        header("Location: " . $retour);
        exit;
    }

    journaliser($pdo, $userId, 'creation', "Compte $username pour $nomComplet", $faitPar);

    $_SESSION['flash'] = [
        'ok'           => true,
        'message'      => "Compte créé pour $nomComplet.",
        'username'     => $username,
        'mot_de_passe' => $motDePasse
    ];
    header("Location: " . $retour);
    exit;
}

/* =========================================================
   ACTION : réinitialiser le mot de passe
   ========================================================= */

if ($action === 'reinitialiser') {

    if (!$s['compte_id']) {
        $_SESSION['flash'] = ['ok' => false, 'message' => "$nomComplet n'a pas encore de compte."];
        header("Location: " . $retour);
        exit;
    }

    $motDePasse = mot_de_passe_provisoire();

    $pdo->prepare("
        UPDATE users
        SET password_hash = ?, must_change_password = 1, statut = 'actif'
        WHERE id = ?
    ")->execute([password_hash($motDePasse, PASSWORD_DEFAULT), $s['compte_id']]);

    journaliser($pdo, (int)$s['compte_id'], 'reinitialisation', "Par le RH pour $nomComplet", $faitPar);

    $_SESSION['flash'] = [
        'ok'           => true,
        'message'      => "Nouveau mot de passe pour $nomComplet.",
        'username'     => $s['username'],
        'mot_de_passe' => $motDePasse
    ];
    header("Location: " . $retour);
    exit;
}

/* =========================================================
   ACTION : suspendre / rétablir l'accès
   ========================================================= */

if ($action === 'basculer') {

    if (!$s['compte_id']) {
        $_SESSION['flash'] = ['ok' => false, 'message' => "$nomComplet n'a pas encore de compte."];
        header("Location: " . $retour);
        exit;
    }

    $nouveau = ($s['statut'] === 'actif') ? 'inactif' : 'actif';

    $pdo->prepare("UPDATE users SET statut = ? WHERE id = ?")
        ->execute([$nouveau, $s['compte_id']]);

    journaliser(
        $pdo,
        (int)$s['compte_id'],
        $nouveau === 'actif' ? 'activation' : 'desactivation',
        $nomComplet,
        $faitPar
    );

    $_SESSION['flash'] = [
        'ok'      => true,
        'message' => "Accès de $nomComplet " . ($nouveau === 'actif' ? "rétabli." : "suspendu.")
    ];
    header("Location: " . $retour);
    exit;
}

/* =========================================================
   Action inconnue
   ========================================================= */

$_SESSION['flash'] = ['ok' => false, 'message' => "Action inconnue."];
header("Location: " . $retour);
exit;

