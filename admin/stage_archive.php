<?php
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);
csrf_check(); // action mutante : jeton requis (?csrf=…)

$id = (int)($_GET["id"] ?? 0);
$to = isset($_GET["to"]) ? (int)$_GET["to"] : 1;
$show = $_GET["show"] ?? "";

if ($id <= 0) {
  header("Location: stages_list.php");
  exit;
}

$pdo->prepare("UPDATE stages SET archived = ? WHERE id = ?")->execute([$to, $id]);

if ($show === "archived") {
  header("Location: stages_list.php?mode=archive");
} else {
  header("Location: stages_list.php");
}
exit;