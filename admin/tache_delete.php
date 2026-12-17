<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);
// Réservé aux encadrants : l'administration ne crée ni tâches ni présences.
header('Location: ' . ADMIN_URL . '/accueil.php');
exit;
csrf_check(); // action mutante : jeton requis (?csrf=…)

$id = (int)($_GET['id'] ?? 0);
if ($id > 0) {
    $pdo->prepare("DELETE FROM taches WHERE id = ?")->execute([$id]);
}

header('Location: ' . ADMIN_URL . '/taches_list.php');
exit;