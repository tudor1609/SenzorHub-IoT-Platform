<?php
$page_title = "Detalii dispozitiv";
require __DIR__."/inc/db.php";

$device_id = $_GET['device_id'] ?? '';
$sensor_id = max(1, intval($_GET['sensor_id'] ?? 1));
if ($device_id==='') { http_response_code(400); die("Lipsește device_id"); }

$stmt = $mysqli->prepare("SELECT nume FROM devices WHERE device_id=?");
$stmt->bind_param("s", $device_id);
$stmt->execute();
$name = $stmt->get_result()->fetch_row()[0] ?? $device_id;

require __DIR__."/inc/header.php";
?>
<div class="d-flex align-items-center justify-content-between mb-3">
  <h1 class="mb-0"><?= htmlspecialchars($name) ?></h1>
  <a class="btn btn-outline-secondary" href="devices.php">&larr; Înapoi</a>
</div>

<div class="mb-3">
  <?php for($i=1;$i<=5;$i++): ?>
    <a class="btn btn-sm <?= $i==$sensor_id?'btn-primary':'btn-outline-primary' ?>"
       href="?device_id=<?= urlencode($device_id) ?>&sensor_id=<?= $i ?>">Senzor <?= $i ?></a>
  <?php endfor; ?>
</div>

<div class="card shadow-sm">
  <div class="card-body">
    <h5 class="card-title mb-3">Grafic (ultimele 30 valori)</h5>
    <div style="height:50vh">
      <canvas id="chart"></canvas>
    </div>
  </div>
</div>

<script>
let chart;
async function loadChart(){
  const url = `api/data.php?device_id=<?= urlencode($device_id) ?>&sensor_id=<?= $sensor_id ?>`;
  const r = await fetch(url);
  const data = await r.json();
  const labels = data.map(d=>d.timestamp);
  const values = data.map(d=>parseFloat(d.valoare));
  const anomalies = data.map(d=>d.anomalie=="1"?parseFloat(d.valoare):null);

  const ctx = document.getElementById('chart').getContext('2d');
  if(chart) chart.destroy();
  chart = new Chart(ctx, {
    type:'line',
    data:{
      labels,
      datasets:[
        { label:'Valoare', data:values, borderColor:'blue', backgroundColor:'rgba(0,0,255,.12)', fill:true, tension:.2 },
        { label:'Anomalii', data:anomalies, pointBackgroundColor:'red', borderColor:'red', pointRadius:6, showLine:false, type:'scatter' }
      ]
    },
    options:{
      responsive:true, maintainAspectRatio:false,
      scales:{
        x:{ type:'time', time:{ tooltipFormat:'dd.MM.yyyy HH:mm:ss', displayFormats:{minute:'HH:mm', second:'HH:mm:ss'} },
            ticks:{ autoSkip:true, maxTicksLimit:10, maxRotation:45, minRotation:45 }, title:{ display:true, text:'Timp' } },
        y:{ title:{ display:true, text:'Unități' } }
      },
      plugins:{ legend:{ position:'top' } }
    }
  });
}
loadChart();
setInterval(loadChart, 5000);
</script>

<?php require __DIR__."/inc/footer.php"; ?>
