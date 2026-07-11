<?php
header('Content-Type: application/json');
require __DIR__."/../inc/db.php";

$device_id = $_GET['device_id'] ?? '';
$sensor_id = isset($_GET['sensor_id']) ? intval($_GET['sensor_id']) : 1;

if ($device_id === '' || $sensor_id <= 0) { echo json_encode([]); exit; }

$stmt = $mysqli->prepare("
  SELECT `value` AS valoare,
         `anomaly` AS anomalie,
         `timestamp`
  FROM `measurements`
  WHERE `device_id` = ? AND `sensor_id` = ?
  ORDER BY `timestamp` DESC
  LIMIT 30
");
$stmt->bind_param("si", $device_id, $sensor_id);
$stmt->execute();
$res = $stmt->get_result();

$data = [];
while ($row = $res->fetch_assoc()) { $data[] = $row; }

echo json_encode(array_reverse($data)); 
