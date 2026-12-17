<?php
require_once "../includes/connexion.php";
require_once "../includes/auth.php";
checkRole(['admin', 'rh']);
csrf_check(); // action mutante : jeton requis (?csrf=…)

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    header("Location: list_stagi.php?mode=archive");
    exit;
}

try {
    $pdo->beginTransaction();

    // Archiver le stagiaire
    $stmt = $pdo->prepare("UPDATE stagiaires SET archived = 1 WHERE id = ?");
    $stmt->execute([$id]);

    // Archiver tous ses stages
    $stmt = $pdo->prepare("UPDATE stages SET archived = 1 WHERE stagiaire_id = ?");
    $stmt->execute([$id]);

    $pdo->commit();
} catch (PDOException $e) {
    $pdo->rollBack();
}

header("Location: list_stagi.php");
exit;
