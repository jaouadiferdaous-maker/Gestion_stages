<?php
require_once __DIR__ . '/config.php';

// Paramètres de connexion à la base de données.
// Sous XAMPP par défaut : hôte 127.0.0.1, port 3306, utilisateur root, mot de passe vide.
// Pour un autre environnement, définissez les variables d'environnement
// DB_HOST, DB_PORT, DB_NAME, DB_USER et DB_PASS (ne mettez jamais un vrai
// mot de passe dans ce fichier s'il est partagé ou publié).
$host = getenv('DB_HOST') ?: "127.0.0.1";
$port = getenv('DB_PORT') ?: "3306";
$db   = getenv('DB_NAME') ?: "gestion_stages";
$user = getenv('DB_USER') ?: "root";
$pass = getenv('DB_PASS') ?: "";

try {
    $pdo = new PDO(
        "mysql:host=$host;port=$port;dbname=$db;charset=utf8mb4",
        $user,
        $pass,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    error_log("Erreur de connexion BDD : " . $e->getMessage());
    die("Erreur de connexion à la base de données. Vérifiez que MySQL est démarré et que la base « gestion_stages » existe (voir README).");
}
