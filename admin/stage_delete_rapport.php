<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);
csrf_check(); // action mutante : jeton requis (?csrf=…)

$id = (int)($_GET["id"] ?? 0); // stage_id

if ($id <= 0) {
  header("Location: " . BASE_URL . "/admin/rapports_list.php?msg=invalid_id");
  exit;
}

// نجيب اسم الملف من table rapports
$stmt = $pdo->prepare("SELECT fichier FROM rapports WHERE stage_id = ? LIMIT 1");
$stmt->execute([$id]);
$file = (string)$stmt->fetchColumn();

if ($file === "") {
  header("Location: " . BASE_URL . "/admin/rapports_list.php?msg=not_found");
  exit;
}

// امسح الملف من السيرفر
$UPLOAD_DIR = __DIR__ . "/../uploads/rapports/";
$fsPath = $UPLOAD_DIR . basename($file);

if (is_file($fsPath)) {
  @unlink($fsPath);
}

// امسح السطر من DB
$del = $pdo->prepare("DELETE FROM rapports WHERE stage_id = ? LIMIT 1");
$del->execute([$id]);

header("Location: " . BASE_URL . "/admin/rapports_list.php?msg=deleted");
exit;