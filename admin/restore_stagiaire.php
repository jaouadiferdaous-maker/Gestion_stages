<?php
require_once "../includes/auth.php";
checkRole(['admin', 'rh']);
csrf_check(); // action mutante : jeton requis (?csrf=…)
require_once "../includes/connexion.php";

$id = (int)($_GET["id"] ?? 0);
if ($id <= 0) {
  header("Location: list_stagi.php?mode=archive");
  exit;
}

try {
  $pdo->beginTransaction();

  $pdo->prepare("UPDATE stagiaires SET archived = 0 WHERE id = ?")
      ->execute([$id]);

  $pdo->prepare("UPDATE stages SET archived = 0 WHERE stagiaire_id = ?")
      ->execute([$id]);

  $pdo->commit();
} catch (Exception $e) {
  $pdo->rollBack();
}

header("Location: list_stagi.php?mode=archive"); // cible fixe (pas de Referer : open-redirect)
exit;
