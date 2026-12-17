<?php
// ==========================================
// CONFIGURATION GÉNÉRALE DU PROJET
// ==========================================

define('BASE_PATH', dirname(__DIR__));
// Dossier de déploiement sous XAMPP : C:\xampp\htdocs\Gestion_stages
// -> l'app est accessible sur http://localhost/Gestion_stages
// (Si un jour servie à la racine du site, mettre '' à la place.)
define('BASE_URL', '/Gestion_stages');

define('UPLOADS_PATH', BASE_PATH . '/uploads');
define('UPLOADS_RAPPORTS', UPLOADS_PATH . '/rapports');
define('UPLOADS_IMAGES', UPLOADS_PATH . '/images');

define('ASSETS_URL', BASE_URL . '/assets');
// Version des assets (cache navigateur) : change a chaque modification
// de app.css / script.js, donc pas besoin de Ctrl+F5 apres une mise a jour.
define('ASSETS_VER', (string) max(
    (int) @filemtime(BASE_PATH . '/assets/css/app.css'),
    (int) @filemtime(BASE_PATH . '/assets/js/script.js')
));
define('UPLOADS_URL', BASE_URL . '/uploads');

define('ADMIN_URL', BASE_URL . '/admin');
define('STAGIAIRE_URL', BASE_URL . '/stagiaire');
define('ENCADRANT_URL', BASE_URL . '/encadrant');

// Développement : erreurs affichées. En production, mettre display_errors à 0.
error_reporting(E_ALL);
ini_set('display_errors', getenv('APP_ENV') === 'production' ? '0' : '1');

date_default_timezone_set('Africa/Tunis');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}

// NOTE : connexion.php n'est PAS inclus ici pour éviter une boucle
// (connexion.php inclut déjà config.php). Il faut l'inclure séparément.