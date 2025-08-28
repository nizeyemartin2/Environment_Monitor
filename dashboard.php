<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$mysqli = new mysqli("localhost", "root", "", "environmentmonitor");

// Fetch initial batch
$initial = [];
if (!$mysqli->connect_error) {
    $res = $mysqli->query("SELECT * FROM sensor_readings ORDER BY created_at DESC LIMIT 50");
    while ($row = $res->fetch_assoc()) $initial[] = $row;
}
$initial = array_reverse($initial);
?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8" />
<title>🌍 Environment Monitoring Dashboard</title>
<meta name="viewport" content="width=device-width, initial-scale=1" />
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<style>
:root {
  --ok: #2ecc71; --warn: #f39c12; --bad: #e74c3c;
  --card-bg: #ffffff; --bg: #f4f6fb; --text: #222; --muted: #666;
}
body { margin:0; font-family: Arial,sans-serif; background: var(--bg); color: var(--text); }
header { display:flex; justify-content:space-between; align-items:center; padding:12px 16px; background:#fff; box-shadow:0 1px 6px rgba(0,0,0,.06); position: sticky; top:0; z-index:5; }
header h1 { font-size:20px; margin:0; }
.btns a { background:#3498db; color:#fff; text-decoration:none; padding:8px 12px; border-radius:8px; margin-left:8px; font-size:14px; }
.container { padding:16px; max-width:1200px; margin:0 auto; }
.grid { display:grid; gap:12px; margin-bottom:24px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
.card { background: var(--card-bg); border-radius:12px; padding:16px; box-shadow:0 2px 10px rgba(0,0,0,.06); text-align:center; transition: all 0.3s ease; }
.card.flash { animation: flash 0.5s infinite alternate; }
@keyframes flash { from { transform: scale(1); box-shadow:0 0 10px #e74c3c; } to { transform: scale(1.05); box-shadow:0 0 20px #e74c3c; } }
.card h3 { margin:0 0 8px; font-size:14px; color: var(--muted); }
.value { font-size:26px; font-weight:700; }
.badge { display:inline-block; padding:4px 8px; border-radius:999px; font-size:12px; color:#fff; margin-top:6px; }
.ok { background: var(--ok); } .warn { background: var(--warn); } .bad { background: var(--bad); }
.charts { display:grid; gap:16px; grid-template-columns: 1fr; }
@media (min-width:900px){ .charts { grid-template-columns: 1fr 1fr; } }
.chart-card { background:#fff; border-radius:12px; padding:16px; box-shadow:0 2px 10px rgba(0,0,0,.06); }
.chart-card canvas { width:100%; height:320px; }
footer { text-align:center; padding:16px; color:var(--muted); }
#alertBox { display:none; position:fixed; top:60px; left:50%; transform:translateX(-50%);
  background:#e74c3c; color:#fff; padding:12px 18px; border-radius:8px; font-weight:bold;
  z-index:1000; box-shadow:0 2px 12px rgba(0,0,0,.3); max-width:90%;
  display:flex; align-items:center; justify-content:space-between;
}
#closeAlert { background:none; border:none; color:#fff; font-size:18px; font-weight:bold; margin-left:12px; cursor:pointer; }
</style>
</head>
<body>
<header>
  <h1>🌍 Environment Monitoring Dashboard</h1>
  <div class="btns">
    <a href="report.php">Report</a>
    <a href="logout.php">Logout</a>
  </div>
</header>

<div id="alertBox">
  <span id="alertText"></span>
  <button id="closeAlert">×</button>
</div>

<div class="container">
  <!-- Sensor Cards -->
  <div class="grid" id="currentGrid">
    <div class="card" id="cardTemp"><h3>Air Temp</h3><div class="value" id="curTemp">--</div><div class="badge" id="badgeTemp">--</div></div>
    <div class="card" id="cardHum"><h3>Humidity</h3><div class="value" id="curHum">--</div><div class="badge" id="badgeHum">--</div></div>
    <div class="card" id="cardNoise"><h3>Noise</h3><div class="value" id="curNoise">--</div><div class="badge" id="badgeNoise">--</div></div>
    <div class="card" id="cardWTemp"><h3>Water Temp</h3><div class="value" id="curWTemp">--</div><div class="badge" id="badgeWTemp">--</div></div>
    <div class="card" id="cardTurb"><h3>Turbidity</h3><div class="value" id="curTurb">--</div><div class="badge" id="badgeTurb">--</div></div>
  </div>

  <!-- Charts -->
  <div class="charts">
    <div class="chart-card"><h3>Air: Temp & Humidity</h3><canvas id="airChart"></canvas></div>
    <div class="chart-card"><h3>Noise Level</h3><canvas id="noiseChart"></canvas></div>
    <div class="chart-card" style="grid-column:1/-1;"><h3>Water: Temp & Turbidity</h3><canvas id="waterChart"></canvas></div>
  </div>
</div>
<footer>Auto-refreshing every 5 seconds • <?= date('Y-m-d H:i:s') ?></footer>

<audio id="alertSound" src="beep.mp3" preload="auto"></audio>

<script>
const initial = <?= json_encode($initial) ?>;
const TEMP_HOT=30, TEMP_COLD=15, HUM_HUMID=70, NOISE_LOW=15, NOISE_MED=30, W_TEMP_HOT=30, W_TEMP_COLD=15, TURB_CLEAN=2000;

// Convert data array to series for charts
function toSeries(data){
  return {
    labels: data.map(r=>r.created_at),
    temp: data.map(r=>r.temperature_air),
    hum: data.map(r=>r.humidity_air),
    noise: data.map(r=>r.noise_level),
    wtemp: data.map(r=>r.water_temp),
    turb: data.map(r=>r.turbidity)
  };
}

function badge(el, level, text){ el.className='badge '+level; el.textContent=text; }
function fmt(v,unit=''){ return (v==null||v===undefined)?'--':`${Number(v).toFixed(1)}${unit}`; }

const ctxAir = document.getElementById('airChart').getContext('2d');
const ctxNoise = document.getElementById('noiseChart').getContext('2d');
const ctxWater = document.getElementById('waterChart').getContext('2d');

let airChart = new Chart(ctxAir,{type:'line',data:{labels:[],datasets:[
  {label:'Temp (°C)',data:[],borderColor:'#3498db',borderWidth:2,fill:false,tension:.2},
  {label:'Humidity (%)',data:[],borderColor:'#e74c3c',borderWidth:2,fill:false,tension:.2}
]}});
let noiseChart = new Chart(ctxNoise,{type:'line',data:{labels:[],datasets:[
  {label:'Noise Level',data:[],borderColor:'#f39c12',borderWidth:2,fill:false,tension:.2}
]}});
let waterChart = new Chart(ctxWater,{type:'line',data:{labels:[],datasets:[
  {label:'Water Temp (°C)',data:[],borderColor:'#8e44ad',borderWidth:2,fill:false,tension:.2},
  {label:'Turbidity (NTU)',data:[],borderColor:'#27ae60',borderWidth:2,fill:false,tension:.2}
]}});

const alertBox = document.getElementById('alertBox');
const alertText = document.getElementById('alertText');
const closeAlert = document.getElementById('closeAlert');
const alertSound = document.getElementById('alertSound');

closeAlert.addEventListener('click', ()=>{ alertBox.style.display='none'; });

function render(series){
  // Update charts
  airChart.data.labels = series.labels; airChart.data.datasets[0].data=series.temp; airChart.data.datasets[1].data=series.hum; airChart.update();
  noiseChart.data.labels = series.labels; noiseChart.data.datasets[0].data=series.noise; noiseChart.update();
  waterChart.data.labels = series.labels; waterChart.data.datasets[0].data=series.wtemp; waterChart.data.datasets[1].data=series.turb; waterChart.update();

  // Update cards with last value
  const last={temp:series.temp.at(-1),hum:series.hum.at(-1),noise:series.noise.at(-1),wtemp:series.wtemp.at(-1),turb:series.turb.at(-1)};
  document.getElementById('curTemp').textContent=fmt(last.temp,'°C');
  document.getElementById('curHum').textContent=fmt(last.hum,'%');
  document.getElementById('curNoise').textContent=fmt(last.noise);
  document.getElementById('curWTemp').textContent=fmt(last.wtemp,'°C');
  document.getElementById('curTurb').textContent=fmt(last.turb,' NTU');

  badge(document.getElementById('badgeTemp'),(last.temp>=TEMP_HOT||last.temp<=TEMP_COLD)?'bad':'ok',(last.temp>=TEMP_HOT?'Hot':last.temp<=TEMP_COLD?'Cold':'Normal'));
  badge(document.getElementById('badgeHum'),(last.hum>HUM_HUMID)?'warn':'ok',(last.hum>HUM_HUMID?'Humid':'Normal'));
  badge(document.getElementById('badgeNoise'),(last.noise<NOISE_LOW)?'ok':(last.noise<NOISE_MED?'warn':'bad'),(last.noise<NOISE_LOW?'Quiet':last.noise<NOISE_MED?'Slight Noise':'Much Noise'));
  badge(document.getElementById('badgeWTemp'),(last.wtemp>W_TEMP_HOT||last.wtemp<W_TEMP_COLD)?'bad':'ok',(last.wtemp>W_TEMP_HOT?'Hot':last.wtemp<W_TEMP_COLD?'Cold':'Normal'));
  badge(document.getElementById('badgeTurb'),(last.turb<TURB_CLEAN)?'ok':'bad',(last.turb<TURB_CLEAN?'Clean':'Dirty'));

  // Flashing alerts
  let alerts=[];
  ['Temp','Hum','Noise','WTemp','Turb'].forEach(key=>{
    const val = last[key.toLowerCase()];
    let abnormal=false, text='';
    switch(key){
      case 'Temp': abnormal = val>=TEMP_HOT||val<=TEMP_COLD; text=(val>=TEMP_HOT?'Air Temp High':'Air Temp Low'); break;
      case 'Hum': abnormal = val>HUM_HUMID; text='Humidity High'; break;
      case 'Noise': abnormal = val>NOISE_MED; text='Noise High'; break;
      case 'WTemp': abnormal = val>W_TEMP_HOT||val<W_TEMP_COLD; text=(val>W_TEMP_HOT?'Water Temp High':'Water Temp Low'); break;
      case 'Turb': abnormal = val>=TURB_CLEAN; text='Turbidity High'; break;
    }
    const card = document.getElementById('card'+key);
    if(abnormal){ card.classList.add('flash'); alerts.push(text); }
    else{ card.classList.remove('flash'); }
  });

  if(alerts.length>0){
    alertBox.style.display='flex';
    alertText.textContent = '⚠️ Alerts: ' + alerts.join(', ');
    if(alertBox.dataset.active !== "1"){
      alertSound.play();
      alertBox.dataset.active = "1";
    }
  } else {
    alertBox.style.display='none';
    alertBox.dataset.active = "0";
  }
}

// Initial render
render(toSeries(initial));

// Auto-refresh every 5s
setInterval(()=>{
  fetch('fetch_data.php?limit=50')
    .then(r=>r.json())
    .then(rows=>render(toSeries(rows)))
    .catch(console.error);
},5000);
</script>
</body>
</html>
