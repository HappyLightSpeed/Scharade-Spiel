<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');
require_once __DIR__ . '/../../system/configBegriff.php';

try {
  $sql = "
    SELECT COUNT(*) AS anzahl
    FROM Begriff
    WHERE Status = 'aktiv'
  ";

  $result = $conn->query($sql);

  if (!$result) {
    echo json_encode([
      'status' => 'error',
      'message' => 'Fehler beim Abrufen der Anzahl Begriffe'
    ]);
    exit;
  }

  $row = $result->fetch_assoc();
  $anzahl = isset($row['anzahl']) ? (int)$row['anzahl'] : 0;

  echo json_encode([
    'status' => 'success',
    'anzahl' => $anzahl
  ]);

} catch (Exception $e) {
  echo json_encode([
    'status' => 'error',
    'message' => 'Serverfehler: ' . $e->getMessage()
  ]);
}

