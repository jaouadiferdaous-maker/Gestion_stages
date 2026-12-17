<?php
require_once "../includes/config.php";
require_once "../includes/auth.php";
checkRole(['admin', 'rh']);
require_once "../includes/connexion.php";

header("Content-Type: application/json; charset=utf-8");
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Pragma: no-cache");

$q = trim($_GET["q"] ?? "");
$q = preg_replace('/\s+/', ' ', $q);

if ($q === "" || mb_strlen($q) < 2) {
  echo json_encode([], JSON_UNESCAPED_UNICODE);
  exit;
}

$like = "%$q%";

$stmt = $pdo->prepare("
  SELECT
    id,
    CONCAT(nom,' ',prenom) AS nom_complet,
    cin
  FROM stagiaires
  WHERE archived = 0
    AND (
      nom LIKE ?
      OR prenom LIKE ?
      OR cin LIKE ?
    )
  ORDER BY nom ASC, prenom ASC
  LIMIT 10
");
$stmt->execute([$like, $like, $like]);

echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC), JSON_UNESCAPED_UNICODE);
exit;
