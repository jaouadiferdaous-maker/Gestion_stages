<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);
// Réservé aux encadrants : l'administration ne crée ni tâches ni présences.
header('Location: ' . ADMIN_URL . '/accueil.php');
exit;
csrf_check(); // action mutante : jeton requis (?csrf=…)

$id = (int)($_GET['id'] ?? 0);
$statut = $_GET['statut'] ?? '';

if ($id > 0 && in_array($statut, ['A_faire','En_cours','Terminée'], true)) {
    $pdo->prepare("UPDATE taches SET statut = ? WHERE id = ?")->execute([$statut, $id]);
}

header('Location: ' . ADMIN_URL . '/taches_list.php');
exit;