<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
checkRole(['admin', 'rh']);
csrf_check(); // action mutante : jeton requis (?csrf=…)
require_once "../includes/connexion.php";

$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
  header("Location: " . BASE_URL . "/admin/list_stagi.php?msg=invalid_id");
  exit;
}

// نتأكد اللي stagiaire موجود
$check = $pdo->prepare("SELECT id FROM stagiaires WHERE id = ? LIMIT 1");
$check->execute([$id]);
$exists = $check->fetchColumn();

if (!$exists) {
  header("Location: " . BASE_URL . "/admin/list_stagi.php?msg=not_found");
  exit;
}

// حذف stagiaire (stages يتقصّو وحدهم بـ CASCADE)
$del = $pdo->prepare("DELETE FROM stagiaires WHERE id = ?");
$del->execute([$id]);

header("Location: " . BASE_URL . "/admin/list_stagi.php?msg=deleted");
exit;
