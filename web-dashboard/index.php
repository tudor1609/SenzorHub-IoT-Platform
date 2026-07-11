<?php
$page_title = "Dashboard";
require __DIR__."/inc/db.php";
require __DIR__."/inc/header.php";

$sql = "SELECT d.device_id, d.nume, d.ip,
        (SELECT MAX(m.timestamp) FROM measurements m WHERE m.device_id=d.device_id) AS last_seen
        FROM devices d
        ORDER BY d.created_at DESC";
$res = $mysqli->query($sql);
?>
<h1 class="mb-4">Dashboard</h1>

<div class="row g-3">
<?php while($r = $res->fetch_assoc()):
  $last_seen_ts = $r['last_seen'] ? strtotime($r['last_seen']) : 0;
  $is_online = $last_seen_ts && (time() - $last_seen_ts <= 300); // 5 minute
?>
  <div class="col-12 col-md-6 col-lg-4">
    <div class="card card-device shadow-sm">
      <div class="card-body">
        <div class="d-flex justify-content-between align-items-center">
          <h5 class="card-title mb-0"><?= htmlspecialchars($r['nume']) ?></h5>
          <span class="badge-dot <?= $is_online?'bg-success-subtle':'bg-secondary-subtle' ?>">
            <span class="dot" style="background:<?= $is_online?'#28a745':'#6c757d'?>"></span>
            <?= $is_online ? 'online' : 'offline'?>
          </span>
        </div>
        <div class="mt-2 small text-muted">Device ID: <code><?= htmlspecialchars($r['device_id']) ?></code></div>
        <div class="small text-muted">Ultimul IP: <?= htmlspecialchars($r['ip'] ?? '-') ?></div>
        <div class="small text-muted">Ultima raportare: <?= $r['last_seen'] ?: '-' ?></div>
        <div class="mt-3 d-flex gap-2">
          <a class="btn btn-sm btn-primary" href="device.php?device_id=<?= urlencode($r['device_id']) ?>&sensor_id=1">Vezi grafic</a>
          <a class="btn btn-sm btn-outline-secondary" href="devices.php">Detalii</a>
        </div>
      </div>
    </div>
  </div>
<?php endwhile; ?>
</div>

<?php require __DIR__."/inc/footer.php"; ?>
