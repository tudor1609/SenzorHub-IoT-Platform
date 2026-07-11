<?php
header('Content-Type: application/json');
require __DIR__."/../inc/db.php";

$device_id = $_GET['device_id'] ?? '';
if ($device_id === '') { echo json_encode(['ok'=>false,'error'=>'missing device_id']); exit; }

$resp = ['ok'=>true,'known'=>false,'name'=>null,'last_ip'=>null,'last_seen'=>null,'recent'=>false];

$stmt = $mysqli->prepare("SELECT name,last_ip FROM devices WHERE device_id=?");
$stmt->bind_param("s", $device_id);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows === 0) { echo json_encode($resp); exit; }

$row = $res->fetch_assoc();
$resp['known'] = true;
$resp['name'] = $row['name'];
$resp['last_ip'] = $row['last_ip'];

$stmt2 = $mysqli->prepare("SELECT MAX(timestamp) FROM measurements WHERE device_id=?");
$stmt2->bind_param("s", $device_id);
$stmt2->execute();
$last = $stmt2->get_result()->fetch_row()[0] ?? null;
$resp['last_seen'] = $last;

if ($last) {
  $t = strtotime($last);
  $resp['recent'] = (time() - $t <= 300); // 5 minute
}

echo json_encode($resp);
