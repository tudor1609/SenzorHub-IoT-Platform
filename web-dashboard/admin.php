<?php
$page_title = "Admin — dispozitive";
require __DIR__ . '/inc/db.php';

$message = "";
$errors  = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $device_id = trim($_POST['device_id'] ?? '');
    $nume      = trim($_POST['nume'] ?? '');
    $ip        = trim($_POST['ip'] ?? '');

    if ($device_id === '') $errors[] = "Device ID este obligatoriu.";
    if ($nume === '')      $errors[] = "Numele este obligatoriu.";

    if (!$errors) {
        $stmt = $mysqli->prepare("INSERT INTO devices (device_id, nume, ip) VALUES (?, ?, ?)");
        if (!$stmt) {
            $errors[] = "Eroare prepare(): " . $mysqli->error;
        } else {
            $stmt->bind_param("sss", $device_id, $nume, $ip);
            if ($stmt->execute()) {
                $message = "Plăcuța a fost adăugată cu succes.";
            } else {
                $errors[] = "Eroare la inserare: " . $stmt->error;
            }
            $stmt->close();
        }
    }
}

$rows = [];
$res = $mysqli->query("SELECT id, device_id, nume, ip, created_at FROM devices ORDER BY created_at DESC");
if ($res) { while ($r = $res->fetch_assoc()) $rows[] = $r; }

require __DIR__.'/inc/header.php';
?>
<h1 class="mb-3">Admin — gestionează plăcuțe</h1>

<div class="card shadow-sm mb-4">
  <div class="card-body">
    <h5>Adaugă o plăcuță</h5>

    <?php if ($message): ?>
      <div class="alert alert-success"><?= htmlspecialchars($message) ?></div>
    <?php endif; ?>
    <?php if ($errors): ?>
      <div class="alert alert-danger">
        <?php foreach ($errors as $e): ?>
          <div><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <form method="post" class="row g-3">
      <div class="col-md-4">
        <label class="form-label">Device ID</label>
        <input class="form-control" name="device_id" required>
      </div>
      <div class="col-md-4">
        <label class="form-label">Nume</label>
        <input class="form-control" name="nume" required placeholder="ex: ESP-01">
      </div>
      <div class="col-md-4">
        <label class="form-label">IP (opțional)</label>
        <input class="form-control" name="ip" placeholder="ex: 192.168.....">
      </div>
      <div class="col-12">
        <button class="btn btn-primary">Adaugă</button>
        <a class="btn btn-outline-secondary" href="devices.php">Vezi lista</a>
      </div>
    </form>
  </div>
</div>

<div class="card shadow-sm">
  <div class="card-body p-0">
    <div class="table-responsive">
      <table class="table table-hover mb-0 align-middle">
        <thead class="table-light">
          <tr>
            <th>ID</th>
            <th>Device ID</th>
            <th>Nume</th>
            <th>IP</th>
            <th>Creat</th>
          </tr>
        </thead>
        <tbody>
          <?php if (!$rows): ?>
            <tr><td colspan="5" class="text-center text-muted">Nu există dispozitive.</td></tr>
          <?php else: foreach ($rows as $r): ?>
            <tr>
              <td><?= (int)$r['id'] ?></td>
              <td><code><?= htmlspecialchars($r['device_id']) ?></code></td>
              <td><?= htmlspecialchars($r['nume']) ?></td>
              <td><?= htmlspecialchars($r['ip']) ?></td>
              <td><?= htmlspecialchars($r['created_at']) ?></td>
            </tr>
          <?php endforeach; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<?php require __DIR__.'/inc/footer.php'; ?>
