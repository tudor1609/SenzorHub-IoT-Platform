<?php
$page_title = "Dispozitive";
require __DIR__."/inc/db.php";
require __DIR__."/inc/header.php";

$res = $mysqli->query("SELECT device_id, nume, ip, created_at FROM devices ORDER BY created_at DESC");
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="mb-0">Dispozitive</h1>
  <a class="btn btn-primary" href="admin.php">Admin</a>
</div>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th>Nume</th>
            <th>Device ID</th>
            <th>IP</th>
            <th>Creat</th>
            <th class="text-end">Acțiuni</th>
          </tr>
        </thead>
        <tbody>
        <?php while($r=$res->fetch_assoc()): ?>
          <tr>
            <td><?= htmlspecialchars($r['nume']) ?></td>
            <td><code><?= htmlspecialchars($r['device_id']) ?></code></td>
            <td><?= htmlspecialchars($r['ip'] ?? '-') ?></td>
            <td><?= htmlspecialchars($r['created_at']) ?></td>
            <td class="text-end">
              <a class="btn btn-sm btn-outline-primary" href="device.php?device_id=<?= urlencode($r['device_id']) ?>&sensor_id=1">Vezi</a>
              <button class="btn btn-sm btn-outline-success" onclick="verifyDevice('<?= htmlspecialchars($r['device_id'],ENT_QUOTES) ?>')">Verifică</button>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<script>
async function verifyDevice(device_id){
  const r = await fetch('api/verify_device.php?device_id='+encodeURIComponent(device_id));
  const j = await r.json();
  let msg = '';
  if(!j.known) msg = 'Dispozitivul nu există în DB.';
  else {
    msg = 'Dispozitiv cunoscut.\n';
    if (j.last_seen) msg += 'Ultima raportare: '+j.last_seen+'\n';
    msg += 'Status: ' + (j.recent ? 'ONLINE (date recente)' : 'OFFLINE (fără date recente)');
  }
  alert(msg);
}
</script>

<?php require __DIR__."/inc/footer.php"; ?>
