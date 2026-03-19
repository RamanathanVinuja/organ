<?php
include '../db.php';
session_start();

/* -------- LOGIN CHECK -------- */

if(!isset($_SESSION['donor_id'])){
    header("Location: login.php");
    exit();
}

if($_SESSION['donor_status'] != "Approved"){
    header("Location: pending.php");
    exit();
}

$did = $_SESSION['donor_id'];


/* -------- GET DONOR DETAILS -------- */

$sql = "SELECT * FROM donors WHERE donor_id='$did'";
$result = mysqli_query($conn,$sql);
$donor = mysqli_fetch_assoc($result);


/* -------- UNREAD NOTIFICATIONS -------- */

$sql = "SELECT COUNT(*) as total FROM notifications 
        WHERE donor_id='$did' AND status='Unread'";
$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_assoc($result);
$nc = $row['total'];


/* -------- TOTAL ORGAN REQUESTS -------- */

$sql = "SELECT COUNT(*) as total FROM organ_requests 
        WHERE donor_id='$did'";
$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_assoc($result);
$req_total = $row['total'];


/* -------- DONATION HISTORY -------- */

$sql = "SELECT COUNT(*) as total FROM donation_history 
        WHERE donor_id='$did'";
$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_assoc($result);
$hist_total = $row['total'];


/* -------- BLOOD ALERTS -------- */

$blood = $donor['blood_type'];

$sql = "SELECT COUNT(*) as total FROM blood_alerts
        WHERE blood_type='$blood' AND status='Active'";
$result = mysqli_query($conn,$sql);
$row = mysqli_fetch_assoc($result);
$alert_total = $row['total'];


/* -------- CERTIFICATE -------- */

$sql = "SELECT cert_no FROM certificates WHERE donor_id='$did'";
$result = mysqli_query($conn,$sql);
$cert = mysqli_fetch_assoc($result);


/* -------- PENDING REQUESTS -------- */

$sql = "SELECT r.*, h.hospital_name 
        FROM organ_requests r
        JOIN hospitals h ON r.hospital_id = h.hospital_id
        WHERE r.donor_id='$did'
        AND r.donor_response IS NULL
        AND r.status='Pending'
        ORDER BY r.request_date DESC
        LIMIT 5";

$pending_req = mysqli_query($conn,$sql);

$pr = mysqli_num_rows($pending_req);

/* ════════════════════════════════════════════════════════
   JOURNEY TIMELINE — pull every milestone date from DB
   ════════════════════════════════════════════════════════ */
$reg_date     = $donor['created_at'] ?? null;
$cert_full    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT cert_no,issued_date FROM certificates WHERE donor_id='$did'"));
$first_req    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT r.request_date,r.organ,h.hospital_name FROM organ_requests r JOIN hospitals h ON r.hospital_id=h.hospital_id WHERE r.donor_id='$did' ORDER BY request_date ASC LIMIT 1"));
$first_accept = mysqli_fetch_assoc(mysqli_query($conn,"SELECT r.donor_response_time,r.organ,h.hospital_name FROM organ_requests r JOIN hospitals h ON r.hospital_id=h.hospital_id WHERE r.donor_id='$did' AND r.donor_response='Accepted' ORDER BY donor_response_time ASC LIMIT 1"));
$first_op     = mysqli_fetch_assoc(mysqli_query($conn,"SELECT op.operation_date,op.organ,h.hospital_name FROM operations op JOIN hospitals h ON op.hospital_id=h.hospital_id WHERE op.donor_id='$did' ORDER BY op.created_at ASC LIMIT 1"));
$first_don    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT donation_date,organ,hospital_name FROM donation_history WHERE donor_id='$did' ORDER BY donation_date ASC LIMIT 1"));
$alert_resp   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT bar.responded_at,ba.blood_type,h.hospital_name FROM blood_alert_responses bar JOIN blood_alerts ba ON bar.alert_id=ba.alert_id JOIN hospitals h ON ba.hospital_id=h.hospital_id WHERE bar.donor_id='$did' AND bar.response='Accepted' ORDER BY responded_at DESC LIMIT 1"));
$quiz_pass    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT taken_at,score,total FROM quiz_results WHERE donor_id='$did' AND passed=1 ORDER BY taken_at ASC LIMIT 1"));
$first_health = mysqli_fetch_assoc(mysqli_query($conn,"SELECT record_date FROM health_records WHERE donor_id='$did' ORDER BY record_date ASC LIMIT 1"));

/* Build milestones array */
$milestones = [
    [
        'done'   => true,
        'date'   => $reg_date ? date('d M Y',strtotime($reg_date)) : '—',
        'title'  => 'Registered as Donor',
        'detail' => 'Profile created · Organs pledged: '.(trim($donor['organs']??'')?:'—'),
        'icon'   => 'fa-user-plus', 'color' => 'teal', 'link' => '',
    ],
    [
        'done'   => ($donor['status']==='Approved'),
        'date'   => $reg_date ? date('d M Y',strtotime($reg_date)) : '—',
        'title'  => 'Account Approved by Admin',
        'detail' => 'Your donor application was reviewed and approved.',
        'icon'   => 'fa-shield-check', 'color' => 'green', 'link' => '',
    ],
    [
        'done'   => (bool)$cert_full,
        'date'   => $cert_full ? date('d M Y',strtotime($cert_full['issued_date'])) : '—',
        'title'  => 'Pledge Certificate Issued',
        'detail' => $cert_full ? 'Certificate: '.$cert_full['cert_no'] : 'Not yet issued.',
        'icon'   => 'fa-certificate', 'color' => 'gold', 'link' => 'certificate.php',
    ],
    [
        'done'   => (bool)$first_health,
        'date'   => $first_health ? date('d M Y',strtotime($first_health['record_date'])) : '—',
        'title'  => 'First Health Record Added',
        'detail' => $first_health ? 'Health metrics logged on '.date('d M Y',strtotime($first_health['record_date'])) : 'No health records yet.',
        'icon'   => 'fa-heart-pulse', 'color' => 'blue', 'link' => 'health_records.php',
    ],
    [
        'done'   => (bool)$quiz_pass,
        'date'   => $quiz_pass ? date('d M Y',strtotime($quiz_pass['taken_at'])) : '—',
        'title'  => 'Awareness Quiz Passed',
        'detail' => $quiz_pass ? 'Scored '.$quiz_pass['score'].'/'.$quiz_pass['total'].' on first pass.' : 'Take the quiz to unlock this milestone.',
        'icon'   => 'fa-graduation-cap', 'color' => 'purple', 'link' => 'quiz.php',
    ],
    [
        'done'   => (bool)$first_req,
        'date'   => $first_req ? date('d M Y',strtotime($first_req['request_date'])) : '—',
        'title'  => 'First Organ Request Received',
        'detail' => $first_req ? htmlspecialchars($first_req['hospital_name']).' requested your '.htmlspecialchars($first_req['organ']) : 'No organ requests yet.',
        'icon'   => 'fa-file-medical', 'color' => 'blue', 'link' => 'organ_requests.php',
    ],
    [
        'done'   => (bool)$first_accept,
        'date'   => ($first_accept&&$first_accept['donor_response_time']) ? date('d M Y',strtotime($first_accept['donor_response_time'])) : '—',
        'title'  => 'First Organ Request Accepted',
        'detail' => $first_accept ? 'Accepted '.htmlspecialchars($first_accept['organ']).' request from '.htmlspecialchars($first_accept['hospital_name']) : 'No accepted requests yet.',
        'icon'   => 'fa-handshake', 'color' => 'teal', 'link' => 'organ_requests.php',
    ],
    [
        'done'   => (bool)$alert_resp,
        'date'   => $alert_resp ? date('d M Y',strtotime($alert_resp['responded_at'])) : '—',
        'title'  => 'Responded to Blood Alert',
        'detail' => $alert_resp ? 'Offered '.$alert_resp['blood_type'].' blood to '.htmlspecialchars($alert_resp['hospital_name']) : 'No blood alert responses yet.',
        'icon'   => 'fa-droplet', 'color' => 'red', 'link' => 'blood_alerts.php',
    ],
    [
        'done'   => (bool)$first_op,
        'date'   => ($first_op&&$first_op['operation_date']) ? date('d M Y',strtotime($first_op['operation_date'])) : '—',
        'title'  => 'Operation Scheduled',
        'detail' => $first_op ? htmlspecialchars($first_op['organ']).' operation at '.htmlspecialchars($first_op['hospital_name']) : 'No operations scheduled yet.',
        'icon'   => 'fa-calendar-check', 'color' => 'gold', 'link' => '',
    ],
    [
        'done'   => (bool)$first_don,
        'date'   => $first_don ? date('d M Y',strtotime($first_don['donation_date'])) : '—',
        'title'  => 'First Organ Donated 🎉',
        'detail' => $first_don ? htmlspecialchars($first_don['organ']).' donated to '.htmlspecialchars($first_don['hospital_name']) : 'Your greatest milestone — save a life.',
        'icon'   => 'fa-heart', 'color' => 'red', 'link' => 'donation_history.php',
    ],
];

$done_count  = count(array_filter($milestones, fn($m) => $m['done']));
$total_miles = count($milestones);
$pct         = round($done_count / $total_miles * 100);

/* -------- PAGE TITLE -------- */

$page_title = "Dashboard";
$page_sub = "Welcome, ".$donor['full_name'];

?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link rel="stylesheet" href="portal.css">

<title>Dashboard — Donor Portal</title>

<?php include 'sidebar.php'; ?>

</head>
<body>

<div class="main-content">

<?php include 'topbar.php'; ?>

<div class="page-body">

<div class="stats-grid">

<div class="stat-card teal">
<span class="stat-icon">📋</span>
<div class="stat-value"><?php echo $req_total; ?></div>
<div class="stat-label">Organ Requests</div>
</div>

<div class="stat-card red">
<span class="stat-icon">🩸</span>
<div class="stat-value"><?php echo $alert_total; ?></div>
<div class="stat-label">Blood Alerts</div>
</div>

<div class="stat-card green">
<span class="stat-icon">✅</span>
<div class="stat-value"><?php echo $hist_total; ?></div>
<div class="stat-label">Donations Done</div>
</div>

<div class="stat-card gold">
<span class="stat-icon">🏅</span>
<div class="stat-value">
<?php 
if($cert){
echo "1";
}else{
echo "0";
}
?>
</div>
<div class="stat-label">Certificate</div>
</div>

</div>

<div class="two-col">

<!-- Profile Card -->
<div class="table-card">

<div class="table-header">
<h3>
<i class="fa fa-user" style="color:#0f766e"></i> My Profile
</h3>

<a href="profile.php" class="btn btn-outline btn-sm">
<i class="fa fa-pen"></i> Edit
</a>

</div>

<div style="padding:20px;">

<div style="display:flex;align-items:center;gap:14px;margin-bottom:16px;padding-bottom:16px;border-bottom:1px solid #f5f5f5;">

<div style="width:54px;height:54px;background:linear-gradient(135deg,#0f766e,#14b8a6);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:22px;color:white;flex-shrink:0;">
<i class="fa fa-user"></i>
</div>

<div>

<div style="font-size:16px;font-weight:700;color:#083344;">
<?php echo htmlspecialchars($donor['full_name']); ?>
</div>

<div style="font-size:12px;color:#6b7280;margin-top:2px;">
<?php echo htmlspecialchars($donor['email']); ?>
</div>

<div style="margin-top:6px;display:flex;gap:5px;flex-wrap:wrap;">
<span class="badge badge-blood"><?php echo $donor['blood_type']; ?></span>
<span class="badge badge-approved">Approved</span>
</div>

</div>
</div>


<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;font-size:13px;margin-bottom:14px;">

<div>
<div style="color:#9ca3af;font-size:11px;margin-bottom:2px;">NIC</div>
<div style="color:#374151;">
<?php echo htmlspecialchars($donor['nic']); ?>
</div>
</div>

<div>
<div style="color:#9ca3af;font-size:11px;margin-bottom:2px;">Phone</div>
<div style="color:#374151;">
<?php echo htmlspecialchars($donor['phone']); ?>
</div>
</div>

<div>
<div style="color:#9ca3af;font-size:11px;margin-bottom:2px;">City</div>
<div style="color:#374151;">
<?php echo htmlspecialchars($donor['city']); ?>
</div>
</div>

<div>
<div style="color:#9ca3af;font-size:11px;margin-bottom:2px;">Gender</div>
<div style="color:#374151;">
<?php echo $donor['gender']; ?>
</div>
</div>

</div>


<div style="background:#f9fafb;border-radius:8px;padding:12px;">

<div style="font-size:11px;color:#6b7280;font-weight:600;margin-bottom:8px;">
ORGANS PLEDGED
</div>

<div style="display:flex;flex-wrap:wrap;gap:5px;">

<?php

$organs = explode(",", $donor['organs']);

foreach($organs as $o){

$o = trim($o);

if($o != ""){

?>

<span style="background:#f0fdf4;border:1px solid #a7f3d0;border-radius:6px;padding:3px 9px;font-size:12px;color:#065f46;font-weight:600;">
<?php echo htmlspecialchars($o); ?>
</span>

<?php
}
}
?>

</div>
</div>

</div>
</div>

<!-- Quick Actions -->
<div class="table-card">
<div class="table-header">
<h3><i class="fa fa-bolt" style="color:#d97706"></i> Quick Actions</h3>
</div>

<div style="padding:16px;display:flex;flex-direction:column;gap:9px;">

<a href="organ_requests.php" class="btn btn-primary btn-full">
<i class="fa fa-file-medical"></i> Organ Requests

<?php
if($pr > 0){
?>
<span style="margin-left:auto;background:rgba(255,255,255,0.3);border-radius:20px;padding:1px 8px;font-size:11px;">
<?php echo $pr; ?> pending
</span>
<?php
}
?>

</a>


<a href="blood_alerts.php" class="btn btn-full" style="background:#fee2e2;color:#991b1b;border:1px solid #fecaca;">
<i class="fa fa-droplet"></i> Blood Alerts

<?php
if($alert_total > 0){
echo "(".$alert_total." active)";
}
?>

</a>

<a href="health_records.php" class="btn btn-full btn-view">
<i class="fa fa-heart-pulse"></i> Health Records
</a>

<a href="certificate.php" class="btn btn-gold btn-full">
<i class="fa fa-certificate"></i> Pledge Certificate
</a>

<a href="quiz.php" class="btn btn-full" style="background:#fef3c7;color:#92400e;border:1px solid #fde68a;">
<i class="fa fa-question-circle"></i> Awareness Quiz
</a>

<a href="donation_history.php" class="btn btn-outline btn-full">
<i class="fa fa-clock-rotate-left"></i> Donation History
</a>

</div>
</div>

</div>


<!-- Pending Requests Table -->

<?php
if($pr > 0){

mysqli_data_seek($pending_req,0);
?>

<div class="table-card">

<div class="table-header">
<h3><i class="fa fa-clock" style="color:#d97706"></i> Pending Organ Requests Awaiting Your Response</h3>
<a href="organ_requests.php" class="btn btn-view btn-sm">View All</a>
</div>

<table>

<thead>
<tr>
<th>Hospital</th>
<th>Organ Needed</th>
<th>Patient</th>
<th>Blood Type</th>
<th>Urgency</th>
<th>Action</th>
</tr>
</thead>

<tbody>

<?php
while($r = mysqli_fetch_assoc($pending_req)){
?>

<tr>

<td>
<strong><?php echo htmlspecialchars($r['hospital_name']); ?></strong>
</td>

<td>
<strong style="color:#0f766e">
<?php echo htmlspecialchars($r['organ']); ?>
</strong>
</td>

<td>
<?php echo htmlspecialchars($r['patient_name']); ?>
</td>

<td>
<span class="badge badge-blood">
<?php echo $r['blood_type']; ?>
</span>
</td>

<td>

<?php
$urgency = "Normal";

if(isset($r['urgency'])){
$urgency = $r['urgency'];
}
?>

<span class="badge badge-<?php echo strtolower($urgency); ?>">
<?php echo $urgency; ?>
</span>

</td>

<td>

<div style="display:flex;gap:5px;">

<a href="organ_requests.php?accept=<?php echo $r['request_id']; ?>"
class="btn btn-approve btn-sm"
onclick="return confirm('Accept this organ request?')">

<i class="fa fa-check"></i> Accept

</a>

<a href="organ_requests.php?decline=<?php echo $r['request_id']; ?>"
class="btn btn-reject btn-sm"
onclick="return confirm('Decline?')">

<i class="fa fa-times"></i>

</a>

</div>

</td>

</tr>

<?php
}
?>

</tbody>

</table>

</div>

<?php
}
?>


<!-- Recent Notifications -->

<div class="table-card">

<div class="table-header">
<h3><i class="fa fa-bell" style="color:#2563eb"></i> Recent Notifications</h3>
<a href="notifications.php" class="btn btn-view btn-sm">View All</a>
</div>

<div>

<?php

$notifs = mysqli_query($conn,
"SELECT * FROM notifications WHERE donor_id=$did ORDER BY created_at DESC LIMIT 5");

$cnt = 0;

while($n = mysqli_fetch_assoc($notifs)){

$cnt++;

?>

<div class="notif-row <?php if($n['status']=="Unread"){ echo "unread"; } ?>">

<div class="notif-icon-wrap">
<?php
if($n['status']=="Unread"){
echo "🔔";
}else{
echo "📋";
}
?>
</div>

<div>

<div class="notif-msg">
<?php echo htmlspecialchars($n['message']); ?>
</div>

<div class="notif-time">
<i class="fa fa-clock"></i>
<?php echo date("d M Y, h:i A",strtotime($n['created_at'])); ?>
</div>

</div>

</div>

<?php
}
?>

<?php
if($cnt == 0){
?>

<div class="empty-state">
<i class="fa fa-bell-slash"></i>
<p>No notifications yet</p>
</div>

<?php
}
?>

</div>
</div>

</div>
</div>
<!-- ═══════════════════════════════════════
     DONOR JOURNEY TIMELINE
     ═══════════════════════════════════════ -->
<div class="journey-card">

    <!-- Header -->
    <div class="journey-head">
        <div>
            <h3><i class="fa fa-road" style="color:#0f766e;"></i> Your Donor Journey</h3>
            <p><?=$done_count?> of <?=$total_miles?> milestones completed</p>
        </div>
        <div style="text-align:right;">
            <div style="font-size:22px;font-weight:700;color:#0f766e;line-height:1;"><?=$pct?>%</div>
            <div style="font-size:11px;color:#9ca3af;margin-top:2px;">Journey complete</div>
        </div>
    </div>

    <!-- Progress bar -->
    <div class="jp-wrap">
        <div class="jp-top"><span>Registration</span><span>First Donation</span></div>
        <div class="jp-bar"><div class="jp-fill" id="jpFill" style="width:0%;"></div></div>
    </div>

    <!-- Timeline -->
    <div class="jt-outer">
        <div class="jt-vline"><div class="jt-vfill" id="jtVFill" style="height:0%;"></div></div>

        <?php foreach($milestones as $idx => $m):
            $done    = $m['done'];
            $icoCls  = $done ? 'done c-'.$m['color'] : 'pend';
            $titCls  = $done ? '' : 'grey';
            $hasLink = !empty($m['link']);
            $hidCls  = $idx >= 5 ? 'jt-hidden' : '';
        ?>
        <div class="jt-row <?=$hasLink?'has-link':''?> <?=$hidCls?>"
             <?=$hasLink?'onclick="location.href=\''.htmlspecialchars($m['link']).'\'"':''?>>
            <div class="jt-ico <?=$icoCls?>"><i class="fa <?=$m['icon']?>"></i></div>
            <div class="jt-body">
                <div class="jt-title <?=$titCls?>">
                    <?=htmlspecialchars($m['title'])?>
                    <span class="jt-chip <?=$done?'chip-done':'chip-pend'?>"><?=$done?'✓ Done':'Pending'?></span>
                </div>
                <div class="jt-date"><i class="fa fa-clock" style="font-size:10px;"></i> <?=$done?$m['date']:'Not yet reached'?></div>
                <div class="jt-detail"><?=htmlspecialchars($m['detail'])?></div>
                <?php if($hasLink): ?>
                <div class="jt-arrow <?=$done?'done-link':'pend-link'?>">
                    <?=$done?'View details':'Take action'?> <i class="fa fa-arrow-right" style="font-size:10px;"></i>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>

        <div style="padding:8px 0 0 56px;">
            <button class="jt-morebtn" id="jtBtn" onclick="jtToggle()">
                <i class="fa fa-chevron-down"></i> Show all <?=$total_miles?> milestones
            </button>
        </div>
    </div>

</div>


<!-- Recent Notifications -->
<div class="table-card">
<div class="table-header"><h3><i class="fa fa-bell" style="color:#2563eb"></i> Recent Notifications</h3><a href="notifications.php" class="btn btn-view btn-sm">View All</a></div>
<div>
<?php
$notifs=mysqli_query($conn,"SELECT * FROM notifications WHERE donor_id=$did ORDER BY created_at DESC LIMIT 5");
$cnt=0;
while($n=mysqli_fetch_assoc($notifs)){ $cnt++; ?>
<div class="notif-row <?=$n['status']==='Unread'?'unread':''?>">
<div class="notif-icon-wrap"><?=$n['status']==='Unread'?'🔔':'📋'?></div>
<div>
<div class="notif-msg"><?=htmlspecialchars($n['message'])?></div>
<div class="notif-time"><i class="fa fa-clock"></i> <?=date("d M Y, h:i A",strtotime($n['created_at']))?></div>
</div>
</div>
<?php } ?>
<?php if($cnt===0): ?><div class="empty-state"><i class="fa fa-bell-slash"></i><p>No notifications yet</p></div><?php endif; ?>
</div>
</div>

</div>
</div>

<script>
/* animate on load */
window.addEventListener('load',function(){
    var pct=<?=$pct?>, done=<?=$done_count?>, tot=<?=$total_miles?>;
    setTimeout(function(){ document.getElementById('jpFill').style.width=pct+'%'; },200);
    var linePct = tot>1 ? Math.round((done-1)/(tot-1)*100) : (done>0?100:0);
    setTimeout(function(){ document.getElementById('jtVFill').style.height=Math.max(0,Math.min(100,linePct))+'%'; },400);
});

/* show/hide extra milestones */
var jtOpen=false;
function jtToggle(){
    jtOpen=!jtOpen;
    document.querySelectorAll('.jt-hidden').forEach(function(el){
        jtOpen ? el.classList.add('open') : el.classList.remove('open');
    });
    var btn=document.getElementById('jtBtn');
    btn.innerHTML=jtOpen
        ? '<i class="fa fa-chevron-up"></i> Show fewer milestones'
        : '<i class="fa fa-chevron-down"></i> Show all <?=$total_miles?> milestones';
}
</script>
</body>
</html>
