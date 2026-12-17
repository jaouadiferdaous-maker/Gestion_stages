<?php
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/connexion.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: " . BASE_URL . "/includes/login.php");
    exit;
}

/**
 * Session périmée : le compte n'existe plus en base (ex. base recréée
 * pendant les tests). On détruit la session et on renvoie vers la
 * connexion avec un message clair, au lieu d'une erreur fatale.
 */
function sessionExpiree(): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params['path'], $params['domain'],
            $params['secure'], $params['httponly']);
    }
    session_destroy();
    header('Location: ' . BASE_URL . '/includes/login.php?session_expiree=1');
    exit;
}

// Valider la session contre la base : l'utilisateur doit encore exister,
// sinon les clés étrangères (fiche encadrant/stagiaire…) plantent.
try {
    $stmtSession = $pdo->prepare("SELECT id, role, statut FROM users WHERE id = ? LIMIT 1");
    $stmtSession->execute([(int)$_SESSION['user_id']]);
    $utilisateurSession = $stmtSession->fetch();
} catch (PDOException $e) {
    $utilisateurSession = null;
}
if (!$utilisateurSession || ($utilisateurSession['statut'] ?? 'actif') !== 'actif') {
    sessionExpiree();
}
$_SESSION['role'] = $utilisateurSession['role'];

function checkRole($rolesAutorises) {
    if (!isset($_SESSION['role'])) {
        header("Location: " . BASE_URL . "/includes/login.php");
        exit;
    }
    $rolesAutorises = is_array($rolesAutorises) ? $rolesAutorises : [$rolesAutorises];
    if (!in_array($_SESSION['role'], $rolesAutorises)) {
        redirectToDashboard();
    }
}

function redirectToDashboard() {
    switch ($_SESSION['role'] ?? null) {
        case 'admin':
        case 'rh':
            header('Location: ' . ADMIN_URL . '/accueil.php');
            break;
        case 'stagiaire':
            header('Location: ' . STAGIAIRE_URL . '/dashboard_stagiaire.php');
            break;
        case 'encadrant':
            header('Location: ' . ENCADRANT_URL . '/dashboard_encadrant.php');
            break;
        default:
            header('Location: ' . BASE_URL . '/includes/login.php');
    }
    exit;
}
/**
 * Fiche encadrant du compte connecté, créée/rattachée automatiquement
 * si elle manque (compte créé par l'admin ou avant l'inscription publique).
 * Évite l'erreur "aucune fiche encadrant associée à ce compte".
 */
function ensureEncadrantFiche(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $fiche = $stmt->fetch();
    if ($fiche) return $fiche;

    $stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) sessionExpiree(); // compte disparu : pas de fiche orpheline

    // Fiche créée par le RH sans compte, même e-mail : on la rattache.
    if (!empty($user['email'])) {
        $stmt = $pdo->prepare("SELECT * FROM encadrants WHERE email = ? AND (user_id IS NULL OR user_id = 0) LIMIT 1");
        $stmt->execute([$user['email']]);
        $fiche = $stmt->fetch();
        if ($fiche) {
            $pdo->prepare("UPDATE encadrants SET user_id = ?, archived = 0 WHERE id = ?")
                ->execute([$userId, $fiche['id']]);
            $fiche['user_id'] = $userId;
            return $fiche;
        }
    }

    $parts = preg_split('/[._-]+/', (string)$user['username']);
    $nom = ucfirst($parts[0] ?? 'Encadrant');
    $prenom = isset($parts[1]) ? ucfirst($parts[1]) : '';
    try {
        $pdo->prepare("INSERT INTO encadrants (nom, prenom, email, user_id) VALUES (?, ?, ?, ?)")
            ->execute([$nom, $prenom, $user['email'] ?: null, $userId]);
    } catch (PDOException $e) {
        // Course ou contrainte : relire la fiche si elle vient d'être créée.
        $stmt = $pdo->prepare("SELECT * FROM encadrants WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $fiche = $stmt->fetch();
        if ($fiche) return $fiche;
        sessionExpiree();
    }
    $stmt = $pdo->prepare("SELECT * FROM encadrants WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$pdo->lastInsertId()]);
    return $stmt->fetch();
}

/** Même réparation automatique pour la fiche stagiaire. */
function ensureStagiaireFiche(PDO $pdo, int $userId): array {
    $stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $fiche = $stmt->fetch();
    if ($fiche) return $fiche;

    $stmt = $pdo->prepare("SELECT username, email FROM users WHERE id = ? LIMIT 1");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    if (!$user) sessionExpiree(); // compte disparu : pas de fiche orpheline
    $email = !empty($user['email']) ? $user['email'] : $user['username'] . '@local';

    $stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE email = ? AND (user_id IS NULL OR user_id = 0) LIMIT 1");
    $stmt->execute([$email]);
    $fiche = $stmt->fetch();
    if ($fiche) {
        $pdo->prepare("UPDATE stagiaires SET user_id = ?, archived = 0 WHERE id = ?")
            ->execute([$userId, $fiche['id']]);
        $fiche['user_id'] = $userId;
        return $fiche;
    }

    $parts = preg_split('/[._-]+/', (string)$user['username']);
    $nom = ucfirst($parts[0] ?? 'Stagiaire');
    $prenom = isset($parts[1]) ? ucfirst($parts[1]) : '';
    try {
        $pdo->prepare("INSERT INTO stagiaires (nom, prenom, email, user_id) VALUES (?, ?, ?, ?)")
            ->execute([$nom, $prenom, $email, $userId]);
    } catch (PDOException $e) {
        $stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE user_id = ? LIMIT 1");
        $stmt->execute([$userId]);
        $fiche = $stmt->fetch();
        if ($fiche) return $fiche;
        sessionExpiree();
    }
    $stmt = $pdo->prepare("SELECT * FROM stagiaires WHERE id = ? LIMIT 1");
    $stmt->execute([(int)$pdo->lastInsertId()]);
    return $stmt->fetch();
}

/* ============================================================
   Protection CSRF (jeton de session, champ nommé « csrf » —
   même nom que les formulaires existants de
   creer_compte_stagiaire.php / create_admin.php).
   - csrf_field()  : champ caché à mettre dans chaque <form POST>
   - csrf_check()  : à appeler avant tout traitement POST, et
                     dans les actions GET mutantes (suppression,
                     changement de statut…) via ?csrf=…
   ============================================================ */
function csrf_token(): string {
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf" value="'
        . htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
}

function csrf_check(): void {
    $recu = $_POST['csrf'] ?? $_GET['csrf'] ?? '';
    if (!is_string($recu) || empty($_SESSION['csrf'])
        || !hash_equals($_SESSION['csrf'], $recu)) {
        http_response_code(403);
        die('Action refusée : jeton de sécurité invalide ou session expirée. '
            . '<a href="javascript:history.back()">Retour</a>');
    }
}
