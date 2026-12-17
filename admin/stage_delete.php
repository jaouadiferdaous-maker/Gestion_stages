<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
require_once "../includes/connexion.php";
checkRole(['admin', 'rh']);
csrf_check(); // action mutante : jeton requis (?csrf=…)

$id = (int)($_GET["id"] ?? 0);

if ($id <= 0) {
  header("Location: " . BASE_URL . "/admin/stages_list.php?msg=invalid_id");
  exit;
}

/* =========================
   نجيب rapport من table rapports
   ========================= */
$stmt = $pdo->prepare("
  SELECT fichier
  FROM rapports
  WHERE stage_id = ?
  LIMIT 1
");
$stmt->execute([$id]);
$rapport = $stmt->fetchColumn();

try {
  $pdo->beginTransaction();

  if (!empty($rapport)) {
    $UPLOAD_DIR = __DIR__ . "/../uploads/rapports/";
    $file = basename((string)$rapport);
    $fsPath = $UPLOAD_DIR . $file;

    if ($file !== "" && is_file($fsPath)) {
      @unlink($fsPath);
    }
  }
  $del = $pdo->prepare("DELETE FROM stages WHERE id = ?");
  $del->execute([$id]);

  $pdo->commit();

  header("Location: " . BASE_URL . "/admin/stages_list.php?msg=deleted");
  exit;

} catch (PDOException $e) {
  $pdo->rollBack();
  header("Location: " . BASE_URL . "/admin/stages_list.php?msg=error");
  exit;
}