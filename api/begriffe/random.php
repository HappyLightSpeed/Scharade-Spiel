<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
require_once __DIR__ . '/../../system/configBegriff.php';

$anzahl = isset($_GET['anzahl']) ? intval($_GET['anzahl']) : 7;
$kategorien = isset($_GET['kategorie']) ? $_GET['kategorie'] : null;
// Optional: exclude already seen IDs (comma-separated)
$exclude = isset($_GET['exclude']) ? $_GET['exclude'] : null;

if ($anzahl <= 0 || $anzahl > 100) {
  echo json_encode(["status" => "error", "message" => "Ungültige Anzahl Begriffe"]);
  exit;
}

try {
  $excludeArray = [];
  if ($exclude) {
    $excludeArray = array_filter(array_map('intval', explode(',', $exclude)), fn($v) => $v > 0);
    // keep URL / query size reasonable
    $excludeArray = array_slice(array_values(array_unique($excludeArray)), 0, 500);
  }

  if ($kategorien) {
    $kategorienArray = array_filter(array_map('intval', explode(',', $kategorien)), fn($v) => $v > 0);

    if (count($kategorienArray) === 0) {
      echo json_encode(["status" => "error", "message" => "Ungültige Kategorieauswahl"]);
      exit;
    }

    $placeholders = implode(',', array_fill(0, count($kategorienArray), '?'));
    $excludeSql = '';
    if (count($excludeArray) > 0) {
      $excludePlaceholders = implode(',', array_fill(0, count($excludeArray), '?'));
      $excludeSql = " AND Begriff.ID_Begriff NOT IN ($excludePlaceholders)";
    }
    $sql = "
      SELECT Begriff.ID_Begriff, Begriff.Begriff_Name, users.username
      FROM Begriff
      JOIN users ON Begriff.ID_User = users.ID_User
      WHERE Begriff.Status = 'aktiv' AND Begriff.ID_Kategorie IN ($placeholders) $excludeSql
      ORDER BY RAND() LIMIT ?
    ";

    $stmt = $conn->prepare($sql);
    $types = str_repeat('i', count($kategorienArray)) . str_repeat('i', count($excludeArray)) . 'i';
    $params = array_merge($kategorienArray, $excludeArray, [$anzahl]);
    $stmt->bind_param($types, ...$params);

  } else {
    $excludeSql = '';
    if (count($excludeArray) > 0) {
      $excludePlaceholders = implode(',', array_fill(0, count($excludeArray), '?'));
      $excludeSql = " AND Begriff.ID_Begriff NOT IN ($excludePlaceholders)";
    }
    $sql = "
      SELECT Begriff.ID_Begriff, Begriff.Begriff_Name, users.username
      FROM Begriff
      JOIN users ON Begriff.ID_User = users.ID_User
      WHERE Begriff.Status = 'aktiv' $excludeSql
      ORDER BY RAND() LIMIT ?
    ";
    $stmt = $conn->prepare($sql);
    $types = str_repeat('i', count($excludeArray)) . 'i';
    $params = array_merge($excludeArray, [$anzahl]);
    $stmt->bind_param($types, ...$params);
  }

  $stmt->execute();
  $result = $stmt->get_result();

  $begriffe = [];
  while ($row = $result->fetch_assoc()) {
    $begriffe[] = [
      'ID_Begriff' => (int)$row['ID_Begriff'],
      'Begriff_Name' => $row['Begriff_Name'],
      'username' => $row['username']
    ];
  }

  echo json_encode(["status" => "success", "begriffe" => $begriffe]);

} catch (Exception $e) {
  echo json_encode(["status" => "error", "message" => "Serverfehler: " . $e->getMessage()]);
}

