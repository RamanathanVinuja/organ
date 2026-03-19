<?php
include '../db.php';
session_start();

if (!isset($_SESSION['donor_id']))
     { header("Location: login.php"); exit(); }

if ($_SESSION['donor_status']!=='Approved')
     { header("Location: pending.php"); exit(); }

$did=(int)$_SESSION['donor_id'];
$nc=mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM notifications WHERE donor_id=$did AND status='Unread'"))['c']??0;
$msg=""; $msg_type="";

if (isset($_POST['add_record'])) {
    $rd=trim($_POST['record_date']); $bp=mysqli_real_escape_string($conn,$_POST['bp']);
    $wt=$_POST['weight']; $ht=$_POST['height'];
    $hb=$_POST['hemoglobin']; $bs=$_POST['blood_sugar'];
    $fit=mysqli_real_escape_string($conn,$_POST['fitness']);
    $doc=mysqli_real_escape_string($conn,trim($_POST['doctor_name']));
    $notes=mysqli_real_escape_string($conn,trim($_POST['notes']));
    mysqli_query($conn,"INSERT INTO health_records(donor_id,record_date,blood_pressure,weight,height,hemoglobin,blood_sugar,fitness,doctor_name,notes)
        VALUES($did,'$rd','$bp','$wt','$ht','$hb','$bs','$fit','$doc','$notes')");
    $msg="Health record added!"; $msg_type="success";
}

$records = mysqli_query($conn,"SELECT * FROM health_records WHERE donor_id=$did ORDER BY record_date DESC");
$latest  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM health_records WHERE donor_id=$did ORDER BY record_date DESC LIMIT 1"));

// ── Chart data: chronological (oldest → newest), up to last 12 entries ──────
$chart_q = mysqli_query($conn,
    "SELECT record_date, blood_sugar, hemoglobin, weight
     FROM health_records
     WHERE donor_id=$did
     ORDER BY record_date ASC
     LIMIT 12");

$c_labels = $c_bs = $c_hb = $c_wt = [];
while ($cr = mysqli_fetch_assoc($chart_q)) {
    $c_labels[] = date('d M', strtotime($cr['record_date']));
    $c_bs[]     = is_numeric($cr['blood_sugar'])  ? (float)$cr['blood_sugar']  : null;
    $c_hb[]     = is_numeric($cr['hemoglobin'])   ? (float)$cr['hemoglobin']   : null;
    $c_wt[]     = is_numeric($cr['weight'])        ? (float)$cr['weight']       : null;
}
$has_data = count($c_labels) >= 1;

// Records count for mini-stat
$rec_cnt = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM health_records WHERE donor_id=$did"))['c'] ?? 0;

$page_title = "Health Records";
$page_sub   = "Track your health metrics";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Health Records — Donor Portal</title>
<?php include 'sidebar.php'; ?>
<style>
/* ── Chart section styles ─────────────────────────────────────── */
.chart-section {
    background: #fff;
    border: 1px solid #e8ecef;
    border-radius: 12px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
    overflow: hidden;
    margin-bottom: 20px;
}
.chart-hdr {
    padding: 14px 20px;
    border-bottom: 1px solid #f0f0f0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 10px;
}
.chart-hdr h3 {
    font-size: 14px;
    font-weight: 700;
    color: #083344;
    display: flex;
    align-items: center;
    gap: 7px;
    margin: 0;
}
.chart-tabs { display: flex; gap: 4px; }
.ctab {
    padding: 5px 13px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 600;
    cursor: pointer;
    border: 1.5px solid #e5e7eb;
    background: #fff;
    color: #6b7280;
    font-family: 'Poppins', sans-serif;
    transition: all .15s;
}
.ctab.on  { background: #0f766e; border-color: #0f766e; color: #fff; }
.ctab:hover:not(.on) { border-color: #0f766e; color: #0f766e; }
.chart-body { padding: 18px 20px 14px; }
.chart-wrap { position: relative; width: 100%; height: 260px; }
.chart-legend {
    display: flex;
    gap: 16px;
    flex-wrap: wrap;
    padding: 10px 20px 14px;
    border-top: 1px solid #f5f5f5;
    align-items: center;
}
.leg-item { display: flex; align-items: center; gap: 6px; font-size: 12px; color: #374151; }
.leg-dot  { width: 10px; height: 10px; border-radius: 50%; flex-shrink: 0; }
.leg-note { font-size: 11px; color: #9ca3af; }
.chart-empty {
    padding: 36px 20px;
    text-align: center;
    color: #9ca3af;
    font-size: 13px;
}
.chart-empty i { font-size: 32px; opacity: .3; display: block; margin-bottom: 10px; }

/* ── Mini stat cards ─────────────────────────────────────────── */
.mini-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 20px;
}
.msc {
    background: #fff;
    border: 1px solid #e8ecef;
    border-radius: 10px;
    padding: 14px 16px;
    border-left: 4px solid #0f766e;
    box-shadow: 0 1px 4px rgba(0,0,0,0.04);
}
.msc.red  { border-left-color: #dc2626; }
.msc.blue { border-left-color: #2563eb; }
.msc.gold { border-left-color: #d97706; }
.msc-val  { font-size: 22px; font-weight: 700; color: #083344; line-height: 1; }
.msc-unit { font-size: 11px; color: #9ca3af; font-weight: 400; margin-left: 2px; }
.msc-lbl  { font-size: 11px; color: #6b7280; margin-top: 4px; }
.msc-st   { font-size: 10px; font-weight: 600; margin-top: 4px; }
.ok   { color: #16a34a; }
.warn { color: #d97706; }
.bad  { color: #dc2626; }

@media(max-width:768px) {
    .mini-stats { grid-template-columns: 1fr 1fr; }
    .chart-wrap { height: 200px; }
}
</style>
</head>

<body>
<div class="main-content">
<?php include 'topbar.php'; ?>
<div class="page-body">

<?php if($msg): ?>
<div class="alert alert-<?=$msg_type?>">
    <i class="fa fa-check-circle"></i><?=$msg?>
</div>
<?php endif; ?>

<!-- ── Original two-col section (unchanged) ───────────────────── -->
<div class="two-col">

<div class="form-card">
    <div class="form-card-head">
        <i class="fa fa-plus-circle"></i> Add Health Record
    </div>
    <div class="form-card-body">
    <form method="POST">
        <div class="row2">
            <div class="form-group">
                <label>Date *</label>
                <input type="date" name="record_date" required value="<?=date('Y-m-d')?>">
            </div>
            <div class="form-group">
                <label>Fitness Status</label>
                <select name="fitness">
                    <option>Fit</option>
                    <option>Review</option>
                    <option>Unfit</option>
                </select>
            </div>
        </div>
        <div class="row2">
            <div class="form-group">
                <label>Blood Pressure</label>
                <input name="bp" placeholder="120/80 mmHg">
            </div>
            <div class="form-group">
                <label>Blood Sugar (mg/dL)</label>
                <input type="number" step="0.1" name="blood_sugar" placeholder="90">
            </div>
        </div>
        <div class="row2">
            <div class="form-group">
                <label>Weight (kg)</label>
                <input type="number" step="0.1" name="weight" placeholder="65.0">
            </div>
            <div class="form-group">
                <label>Height (cm)</label>
                <input type="number" step="0.1" name="height" placeholder="170">
            </div>
        </div>
        <div class="row2">
            <div class="form-group">
                <label>Hemoglobin (g/dL)</label>
                <input type="number" step="0.1" name="hemoglobin" placeholder="14.0">
            </div>
            <div class="form-group">
                <label>Doctor Name</label>
                <input name="doctor_name" placeholder="Dr.****">
            </div>
        </div>
        <div class="form-group">
            <label>Notes</label>
            <textarea name="notes" placeholder="Any observations or notes..."></textarea>
        </div>
        <button type="submit" name="add_record" class="btn btn-primary btn-full">
            <i class="fa fa-plus"></i> Add Record
        </button>
            
         <button type="button" onclick="window.location.href='health_records_pdf.php'" class="btn btn-primary btn-full" style="margin-top: 10px;">
            <i class="fa fa-print"></i> Print
        </button>
    </form>
    </div>
</div>

<?php if($latest): ?>
<div class="table-card">
    <div class="table-header">
        <h3><i class="fa fa-heart-pulse" style="color:#dc2626"></i> Latest Health Check</h3>
        <span class="badge badge-<?=strtolower($latest['fitness'])==='fit'?'approved':(strtolower($latest['fitness'])==='review'?'pending':'rejected')?>"><?=$latest['fitness']?></span>
    </div>
    <div style="padding:20px;">
        <p style="font-size:12px;color:#9ca3af;margin-bottom:16px;">
            <i class="fa fa-calendar"></i> <?=date('d M Y',strtotime($latest['record_date']))?></p>
        <?php
        $bars=[
            ['Blood Pressure',$latest['blood_pressure'],'—',50],
            ['Blood Sugar',$latest['blood_sugar']??0,'mg/dL',min(100,($latest['blood_sugar']??0)/1.8),$latest['blood_sugar']>180?'bad':($latest['blood_sugar']>140?'warn':'ok')],
            ['Hemoglobin',$latest['hemoglobin']??0,'g/dL',min(100,($latest['hemoglobin']??0)/18*100),$latest['hemoglobin']<12?'bad':($latest['hemoglobin']<13?'warn':'ok')],
            ['Weight',$latest['weight']??0,'kg',60,'ok'],
            ['Height',$latest['height']??0,'cm',70,'ok'],
        ];
        ?>
        <?php foreach($bars as $b): ?>
        <div class="h-row">
            <div class="h-lbl"><?=$b[0]?></div>
            <div class="h-track">
                <div class="h-fill <?=$b[4]??'ok'?>" style="width:<?=$b[3]??50?>%"></div>
            </div>
            <div class="h-val"><?=$b[1]?> <small style="font-weight:400;color:#9ca3af;"><?=$b[2]??''?></small></div>
        </div>
        <?php endforeach; ?>
        <?php if($latest['doctor_name']): ?>
        <p style="font-size:12px;color:#6b7280;margin-top:14px;">
            <i class="fa fa-user-doctor"></i> Dr. <?=htmlspecialchars($latest['doctor_name'])?>
        </p>
        <?php endif; ?>
    </div>
</div>
<?php endif; ?>

</div><!-- /two-col -->


<!-- ═══════════════════════════════════════════════════════════
     NEW SECTION: Mini stats + Chart.js trend graphs
     ═══════════════════════════════════════════════════════════ -->

<?php if ($latest): ?>
<!-- Mini stat summary -->
<div class="mini-stats">
<?php
    $bs_v = (float)($latest['blood_sugar'] ?? 0);
    $hb_v = (float)($latest['hemoglobin']  ?? 0);
    $wt_v = (float)($latest['weight']      ?? 0);
    $bs_status = $bs_v > 180 ? ['bad','⚠ High']  : ($bs_v > 140 ? ['warn','~ Elevated'] : ['ok','✓ Normal']);
    $hb_status = $hb_v < 12  ? ['bad','⚠ Low']   : ($hb_v < 13  ? ['warn','~ Borderline'] : ['ok','✓ Normal']);
?>
    <div class="msc red">
        <div class="msc-val"><?=$bs_v>0?$bs_v:'—'?><span class="msc-unit"><?=$bs_v>0?'mg/dL':''?></span></div>
        <div class="msc-lbl">Blood Sugar</div>
        <?php if($bs_v>0): ?><div class="msc-st <?=$bs_status[0]?>"><?=$bs_status[1]?></div><?php endif; ?>
    </div>
    <div class="msc blue">
        <div class="msc-val"><?=$hb_v>0?$hb_v:'—'?><span class="msc-unit"><?=$hb_v>0?'g/dL':''?></span></div>
        <div class="msc-lbl">Hemoglobin</div>
        <?php if($hb_v>0): ?><div class="msc-st <?=$hb_status[0]?>"><?=$hb_status[1]?></div><?php endif; ?>
    </div>
    <div class="msc gold">
        <div class="msc-val"><?=$wt_v>0?$wt_v:'—'?><span class="msc-unit"><?=$wt_v>0?'kg':''?></span></div>
        <div class="msc-lbl">Weight</div>
    </div>
    <div class="msc">
        <div class="msc-val"><?=$rec_cnt?></div>
        <div class="msc-lbl">Records logged</div>
        <div class="msc-st ok">Total entries</div>
    </div>
</div>
<?php endif; ?>

<!-- Chart card -->
<div class="chart-section">
    <div class="chart-hdr">
        <h3><i class="fa fa-chart-line" style="color:#0f766e;"></i> Health Trends Over Time</h3>
        <div class="chart-tabs">
            <button class="ctab on"  id="tab-all"    onclick="switchTab('all')">All</button>
            <button class="ctab"     id="tab-sugar"  onclick="switchTab('sugar')">Blood Sugar</button>
            <button class="ctab"     id="tab-hemo"   onclick="switchTab('hemo')">Hemoglobin</button>
            <button class="ctab"     id="tab-weight" onclick="switchTab('weight')">Weight</button>
        </div>
    </div>

    <?php if ($has_data): ?>
    <div class="chart-body">
        <div class="chart-wrap">
            <canvas id="hchart"></canvas>
        </div>
    </div>
    <div class="chart-legend">
        <div class="leg-item"><div class="leg-dot" style="background:#dc2626;"></div>Blood Sugar<span class="leg-note" style="margin-left:4px;">Normal: 70–100 mg/dL</span></div>
        <div class="leg-item"><div class="leg-dot" style="background:#2563eb;"></div>Hemoglobin<span class="leg-note" style="margin-left:4px;">Normal: 12–17 g/dL</span></div>
        <div class="leg-item"><div class="leg-dot" style="background:#d97706;"></div>Weight<span class="leg-note" style="margin-left:4px;">kg</span></div>
        <span class="leg-note" style="margin-left:auto;">Showing last <?=count($c_labels)?> record<?=count($c_labels)!==1?'s':''?></span>
    </div>
    <?php else: ?>
    <div class="chart-empty">
        <i class="fa fa-chart-line"></i>
        <p>Add at least one health record with blood sugar or hemoglobin values to see your trend chart here.</p>
    </div>
    <?php endif; ?>
</div>

<!-- ── Original history table (unchanged) ─────────────────── -->
<div class="table-card">
    <div class="table-header">
        <h3><i class="fa fa-clock-rotate-left" style="color:#0f766e"></i> Health Record History</h3>
    </div>
    <table>
        <thead>
            <tr>
                <th>Date</th><th>BP</th><th>Blood Sugar</th>
                <th>Hemoglobin</th><th>Weight</th><th>Fitness</th><th>Doctor</th>
            </tr>
        </thead>
        <tbody>
        <?php if(mysqli_num_rows($records)===0): ?>
        <tr><td colspan="7">
            <div class="empty-state">
                <i class="fa fa-heart-pulse"></i>
                <p>No health records yet. Add your first record!</p>
            </div>
        </td></tr>
        <?php else: while($r=mysqli_fetch_assoc($records)): ?>
        <tr>
            <td><?=date('d M Y',strtotime($r['record_date']))?></td>
            <td><?=$r['blood_pressure']??'—'?></td>
            <td><?=$r['blood_sugar']?> <small style="color:#9ca3af;">mg/dL</small></td>
            <td><?=$r['hemoglobin']?> <small style="color:#9ca3af;">g/dL</small></td>
            <td><?=$r['weight']?> <small style="color:#9ca3af;">kg</small></td>
            <td><span class="badge badge-<?=strtolower($r['fitness'])==='fit'?'approved':(strtolower($r['fitness'])==='review'?'pending':'rejected')?>"><?=$r['fitness']?></span></td>
            <td><?=$r['doctor_name']?:'-'?></td>
        </tr>
        <?php endwhile; endif; ?>
        </tbody>
    </table>
</div>

</div><!-- /page-body -->
</div><!-- /main-content -->

<?php if ($has_data): ?>
<script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.1/chart.umd.js"></script>
<script>
/* ── Raw data from PHP ──────────────────────────────────── */
const LABELS = <?= json_encode($c_labels) ?>;
const BS     = <?= json_encode($c_bs) ?>;   // blood sugar
const HB     = <?= json_encode($c_hb) ?>;   // hemoglobin
const WT     = <?= json_encode($c_wt) ?>;   // weight

/* ── Normal range band arrays ───────────────────────────── */
const BS_HI  = LABELS.map(() => 100);
const BS_LO  = LABELS.map(() => 70);
const HB_HI  = LABELS.map(() => 17);
const HB_LO  = LABELS.map(() => 12);

/* ── Helpers ────────────────────────────────────────────── */
function lineDset(label, data, color, unit) {
    return {
        label, data,
        _unit: unit,
        borderColor: color,
        backgroundColor: color + '18',
        borderWidth: 2.5,
        pointBackgroundColor: color,
        pointBorderColor: '#fff',
        pointBorderWidth: 2,
        pointRadius: 5,
        pointHoverRadius: 7,
        tension: 0.38,
        spanGaps: true,
        fill: false,
        order: 1
    };
}

function bandDset(hiArr, loArr, color) {
    return [
        {
            data: hiArr,
            borderColor: 'transparent',
            backgroundColor: color,
            fill: '+1',
            pointRadius: 0,
            tension: 0,
            order: 10,
            label: ''
        },
        {
            data: loArr,
            borderColor: 'transparent',
            backgroundColor: 'transparent',
            fill: false,
            pointRadius: 0,
            tension: 0,
            order: 11,
            label: ''
        }
    ];
}

function baseOptions(yAxisLabel, yMin, ySugMax) {
    return {
        responsive: true,
        maintainAspectRatio: false,
        interaction: { mode: 'index', intersect: false },
        plugins: {
            legend: { display: false },
            tooltip: {
                backgroundColor: '#083344',
                titleColor: '#fff',
                bodyColor: 'rgba(255,255,255,.8)',
                padding: 10,
                cornerRadius: 8,
                callbacks: {
                    label(ctx) {
                        if (!ctx.dataset.label || ctx.raw === null) return null;
                        const u = ctx.dataset._unit || '';
                        return '  ' + ctx.dataset.label + ': ' + ctx.raw + (u ? ' ' + u : '');
                    }
                }
            }
        },
        scales: {
            x: {
                grid:  { color: 'rgba(0,0,0,0.04)', drawBorder: false },
                ticks: { font: { family: 'Poppins', size: 11 }, color: '#9ca3af' },
                border: { dash: [4, 4] }
            },
            y: {
                min: yMin,
                suggestedMax: ySugMax,
                grid:  { color: 'rgba(0,0,0,0.04)', drawBorder: false },
                ticks: { font: { family: 'Poppins', size: 11 }, color: '#9ca3af' },
                title: { display: true, text: yAxisLabel, font: { family: 'Poppins', size: 11 }, color: '#9ca3af' },
                border: { dash: [4, 4] }
            }
        }
    };
}

/* ── Chart configurations per tab ───────────────────────── */
const CFGS = {
    all: {
        datasets: [
            ...bandDset(BS_HI, BS_LO, 'rgba(220,38,38,0.07)'),
            ...bandDset(HB_HI, HB_LO, 'rgba(37,99,235,0.07)'),
            lineDset('Blood Sugar', BS, '#dc2626', 'mg/dL'),
            lineDset('Hemoglobin',  HB, '#2563eb', 'g/dL'),
            lineDset('Weight',      WT, '#d97706', 'kg'),
        ],
        opts: baseOptions('Value', 0, 210)
    },
    sugar: {
        datasets: [
            ...bandDset(BS_HI, BS_LO, 'rgba(220,38,38,0.1)'),
            lineDset('Blood Sugar', BS, '#dc2626', 'mg/dL'),
        ],
        opts: baseOptions('Blood Sugar (mg/dL)', 50, 200)
    },
    hemo: {
        datasets: [
            ...bandDset(HB_HI, HB_LO, 'rgba(37,99,235,0.1)'),
            lineDset('Hemoglobin', HB, '#2563eb', 'g/dL'),
        ],
        opts: baseOptions('Hemoglobin (g/dL)', 5, 19)
    },
    weight: {
        datasets: [ lineDset('Weight', WT, '#d97706', 'kg') ],
        opts: baseOptions('Weight (kg)', 30, null)
    }
};

/* ── Instance management ────────────────────────────────── */
let chart = null;

function renderChart(key) {
    const ctx = document.getElementById('hchart').getContext('2d');
    if (chart) chart.destroy();
    chart = new Chart(ctx, {
        type: 'line',
        data: { labels: LABELS, datasets: CFGS[key].datasets },
        options: CFGS[key].opts
    });
}

function switchTab(key) {
    document.querySelectorAll('.ctab').forEach(b => b.classList.remove('on'));
    document.getElementById('tab-' + key).classList.add('on');
    renderChart(key);
}

renderChart('all');
</script>
<?php endif; ?>

</body>
</html>
