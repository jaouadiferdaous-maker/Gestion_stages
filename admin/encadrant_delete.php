<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);
csrf_check(); // action mutante : jeton requis (?csrf=…)

$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
  header("Location: " . BASE_URL . "/admin/encadrants.php?msg=invalid_id");
  exit;
}

$check = $pdo->prepare("SELECT id FROM encadrants WHERE id = ? LIMIT 1");
$check->execute([$id]);
$exists = $check->fetchColumn();

if (!$exists) {
  header("Location: " . BASE_URL . "/admin/encadrants.php?msg=not_found");
  exit;
}

try {
  // Suppression de l'encadrant : stages.encadrant_id repasse à NULL
  // automatiquement (ON DELETE SET NULL). Ces stages redeviennent alors
  // "non affectés" et redeviennent visibles dans
  // encadrant/choisir_stagiaire.php pour qu'un autre encadrant les reprenne.
  // ⚠️ Si un de ces stages est "En_cours", le trigger SQL de cohérence
  // bloquera cette suppression (un stage En_cours doit avoir un
  // encadrant) — dans ce cas, réaffecte d'abord ses stages avant de
  // supprimer l'encadrant.
  $del = $pdo->prepare("DELETE FROM encadrants WHERE id = ?");
  $del->execute([$id]);

  header("Location: " . BASE_URL . "/admin/encadrants.php?msg=deleted");
  exit;

} catch (PDOException $e) {
  header("Location: " . BASE_URL . "/admin/encadrants.php?msg=cannot_delete");
  exit;
}