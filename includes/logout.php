<?php
require_once __DIR__ . "/config.php";

// Vide le tableau de session
$_SESSION = [];

// Supprime le cookie de session (meilleure pratique)
if (ini_get("session.use_cookies")) {
    $params = session_get_cookie_params();
    setcookie(
        session_name(),
        '',
        time() - 42000,
        $params["path"],
        $params["domain"],
        $params["secure"],
        $params["httponly"]
    );
}

// Détruit la session côté serveur
session_destroy();

header("Location: " . BASE_URL . "/includes/login.php");
exit;