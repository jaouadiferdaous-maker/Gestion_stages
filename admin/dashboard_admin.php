<?php
// Ancien script de bootstrap : créait/réinitialisait le compte "admin" avec
// un mot de passe codé en dur, SANS AUCUNE authentification.
// N'importe qui pouvait visiter cette URL et prendre le contrôle du compte
// admin. Ce fichier ne doit plus jamais écrire dans la base : on se contente
// de rediriger vers le vrai tableau de bord (accueil.php).
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);

header('Location: ' . ADMIN_URL . '/accueil.php');
exit;
