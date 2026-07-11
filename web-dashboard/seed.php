<?php


$host = "localhost";
$user = "root";
$pass = "";
$db   = "senzor";

$mysqli = new mysqli($host, $user, $pass, $db);
if ($mysqli->connect_error) {
  die("Conexiune esuata: " . $mysqli->connect_error);
}


$devices = ["5d986125e6e903aa", "7cfa9123b8d72f41", "9bd21744c7e9fa52"];

$rows_per_device   = 30;      
$start_minutes_ago = 120;    
$step_minutes      = 4;       


$insMeas = $mysqli->prepare("
  INSERT INTO measurements (device_id, sensor_id, value, anomaly, timestamp) 
  VALUES (?, ?, ?, ?, ?)
");
if (!$insMeas) {
  die("Eroare pregatire measurements: " . $mysqli->error);
}

$insLdr  = $mysqli->prepare("
  INSERT INTO lumina (valoare, `timestamp`, anomalie, sensor_id) 
  VALUES (?, ?, ?, ?)
");
if (!$insLdr) {
  die("Eroare pregatire lumina: " . $mysqli->error);
}


function jitter($base, $amp = 0.6) { return $base + (mt_rand(-100,100)/100.0)*$amp; }
function anomalyChance($p = 0.08) { return (mt_rand(0,1000)/1000.0) < $p; }

foreach ($devices as $dev) {
  $t = strtotime("-$start_minutes_ago minutes");

  for ($i = 0; $i < $rows_per_device; $i++) {
   
    $tempBase = 24.5 + sin($i/10.0)*0.5;
    $temp     = jitter($tempBase, 0.4);
    $tempAn   = anomalyChance(0.05) ? 1 : 0;

    
    $lumBase  = 22.0 + sin($i/7.0)*1.5;
    $lum      = jitter($lumBase, 1.0);
    $lumAn    = anomalyChance(0.10) ? 1 : 0;
    if ($lumAn) $lum += 18 + mt_rand(0, 8);

    
    $gazBase  = 168 + sin($i/9.0)*4;
    $gaz      = jitter($gazBase, 6);
    $gazAn    = anomalyChance(0.07) ? 1 : 0;
    if ($gazAn) $gaz += 25 + mt_rand(0, 25);

    
    $noiseBase = 55 + sin($i/6.0)*3;
    $noise     = jitter($noiseBase, 5);
    $noiseAn   = anomalyChance(0.08) ? 1 : 0;
    if ($noiseAn) $noise += 20 + mt_rand(0, 15);

    $ts = date('Y-m-d H:i:s', $t);

    
    $insMeas->bind_param("sidis", $dev, $sid, $val, $an, $ts);
    $sid=1; $val=$temp;  $an=$tempAn;  $insMeas->execute();
    $sid=2; $val=$lum;   $an=$lumAn;   $insMeas->execute();
    $sid=3; $val=$gaz;   $an=$gazAn;   $insMeas->execute();
    $sid=4; $val=$noise; $an=$noiseAn; $insMeas->execute();

    
    $ldrSensorId = 2;
    $insLdr->bind_param("dsii", $lum, $ts, $lumAn, $ldrSensorId);
    $insLdr->execute();

    $t += $step_minutes * 60;
  }
}

$insMeas->close();
$insLdr->close();
$mysqli->close();

echo "Seed complet: inserate valori pentru " . count($devices) .
     " device-uri, " . $rows_per_device . " randuri/senzor/device + lumina mirror.";
