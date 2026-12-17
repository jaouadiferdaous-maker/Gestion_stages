<?php
require_once __DIR__ . "/../includes/config.php";
require_once __DIR__ . "/../includes/auth.php";
checkRole(['admin', 'rh']);
csrf_check(); // action mutante : jeton requis (?csrf=…)

$id = (int)($_GET['id'] ?? 0);
$action = $_GET['action'] ?? '';

if ($id <= 0 || !in_array($action, ['accepter', 'refuser'], true)) {
    header('Location: ' . ADMIN_URL . '/demande_list.php');
    exit;
}

$stmtD = $pdo->prepare("SELECT * FROM demandes WHERE id = ?");
$stmtD->execute([$id]);
$demande = $stmtD->fetch();

if (!$demande) {
    header('Location: ' . ADMIN_URL . '/demande_list.php');
    exit;
}

$nouveauStatut = ($action === 'accepter') ? 'Acceptée' : 'Refusée';

try {
    $pdo->beginTransaction();

    $pdo->prepare("
        UPDATE demandes
        SET statut = ?, traite_par = ?, date_traitement = NOW()
        WHERE id = ?
    ")->execute([$nouveauStatut, $_SESSION['user_id'], $id]);

    // NOTE : le stage n'est PAS créé ici. La table `stages` a une règle
    // stricte (trigger SQL) : un stage "En_cours" doit obligatoirement
    // avoir un encadrant. Or à l'acceptation on ne sait pas encore qui
    // va l'encadrer — le créer ici avec encadrant_id NULL casse cette
    // règle dès la moindre modification ultérieure (archivage, édition...).
    // Le stage est donc créé plus tard, avec un encadrant, quand un
    // encadrant le prend en charge via encadrant/choisir_stagiaire.php
    // (qui gère déjà très bien le cas "stagiaire sans stage").

    $pdo->commit();
} catch (PDOException $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    error_log("Erreur traitement demande #$id : " . $e->getMessage());
}

header('Location: ' . ADMIN_URL . '/demande_list.php?statut=En_attente');
exit;