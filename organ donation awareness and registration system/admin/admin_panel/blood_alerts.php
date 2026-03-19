<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

$msg = ""; $msg_type = "";

// blood_alerts: alert_id, hospital_id, donor_id, blood_type, message, status, date
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn,"DELETE FROM blood_alerts WHERE alert_id=$id");
    $msg = "Blood alert deleted."; $msg_type = "error";
}
if (isset($_GET['delete_group'])) {
    $hid   = (int)$_GET['hid'];
    $btype = mysqli_real_escape_string($conn,$_GET['btype']);
    mysqli_query($conn,"DELETE FROM blood_alerts WHERE hospital_id=$hid AND blood_type='$btype'");
    $msg = "Blood alert group deleted."; $msg_type = "error";
}

// Grouped alerts — JOIN hospitals
$alerts = mysqli_query($conn,
    "SELECT ba.hospital_id, ba.blood_type, ba.message, ba.status,
            MIN(ba.alert_id)  AS alert_id,
            MIN(ba.date)      AS first_date,
            MAX(ba.date)      AS last_date,
            COUNT(*)          AS recipient_count,
            h.hospital_name
     FROM blood_alerts ba
     JOIN hospitals h ON ba.hospital_id = h.hospital_id
     GROUP BY ba.hospital_id, ba.blood_type, ba.message, ba.status
     ORDER BY last_date DESC");
$total = mysqli_num_rows($alerts);

// Blood type distribution
$btypes = mysqli_query($conn,
    "SELECT blood_type, COUNT(DISTINCT hospital_id) AS hospital_count, COUNT(*) AS alert_count
     FROM blood_alerts GROUP BY blood_type ORDER BY alert_count DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Blood Alerts</title>
<?php include 'sidebar.php'; ?>
<style>
.alert-card{background:var(--surface);border:1px solid rgba(255,255,255,0.06);border-radius:14px;padding:18px 22px;margin-bottom:12px;display:flex;align-items:flex-start;gap:16px;transition:transform .2s;}
.alert-card:hover{transform:translateX(3px);}
.blood-icon{width:50px;height:50px;background:linear-gradient(135deg,var(--crimson),var(--crimson-light));border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:800;color:white;flex-shrink:0;box-shadow:0 4px 14px rgba(192,57,43,0.4);}
.alert-body{flex:1;}
.alert-body h4{font-size:15px;font-weight:600;color:var(--white);}
.alert-body p{font-size:13px;color:var(--text-muted);margin-top:3px;}
.alert-chips{display:flex;gap:8px;margin-top:8px;flex-wrap:wrap;}
.chip{font-size:11px;background:rgba(255,255,255,0.05);padding:3px 10px;border-radius:20px;color:var(--text-muted);}
</style>
</head>
<body>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title"><h1>Blood Alerts</h1><p>Emergency blood requests sent by hospitals to matching donors</p></div>
  </div>
  <div class="page-body">
    <?php if($msg): ?><div class="alert alert-<?=$msg_type?>"><i class="fa fa-<?=$msg_type==='success'?'check-circle':'exclamation-circle'?>"></i> <?=$msg?></div><?php endif; ?>

    <!-- Blood type stats -->
    <?php if(mysqli_num_rows($btypes)>0): ?>
    <div style="display:flex;gap:10px;margin-bottom:24px;flex-wrap:wrap;">
      <?php while($bt=mysqli_fetch_assoc($btypes)): ?>
      <div style="background:rgba(192,57,43,0.1);border:1px solid rgba(192,57,43,0.25);border-radius:12px;padding:14px 20px;text-align:center;min-width:85px;">
        <div style="font-size:22px;font-weight:800;color:var(--crimson-light)"><?=htmlspecialchars($bt['blood_type'])?></div>
        <div style="font-size:11px;color:var(--text-muted);margin-top:3px"><?=$bt['alert_count']?> alerts</div>
        <div style="font-size:10px;color:var(--text-muted)"><?=$bt['hospital_count']?> hospitals</div>
      </div>
      <?php endwhile; ?>
    </div>
    <?php endif; ?>

    <h3 style="font-size:15px;color:var(--white);margin-bottom:14px;">
      <i class="fa fa-droplet" style="color:var(--crimson-light)"></i> All Blood Alerts (<?=$total?>)
    </h3>

    <?php if($total===0): ?>
    <div class="empty-state"><i class="fa fa-droplet"></i><p>No blood alerts found</p></div>
    <?php else: while($a=mysqli_fetch_assoc($alerts)): ?>
    <div class="alert-card">
      <div class="blood-icon"><?=htmlspecialchars($a['blood_type'])?></div>
      <div class="alert-body">
        <h4><?=htmlspecialchars($a['hospital_name'])?> — Emergency Blood Request</h4>
        <p><?=htmlspecialchars($a['message'])?></p>
        <div class="alert-chips">
          <span class="chip"><i class="fa fa-users"></i> <?=$a['recipient_count']?> donors notified</span>
          <span class="chip"><i class="fa fa-calendar"></i> <?=date('d M Y H:i',strtotime($a['last_date']))?></span>
          <span class="chip badge-rejected" style="color:var(--accent)"><i class="fa fa-tint"></i> <?=$a['blood_type']?></span>
        </div>
      </div>
      <a href="?delete_group=1&hid=<?=$a['hospital_id']?>&btype=<?=urlencode($a['blood_type'])?>"
         class="btn btn-delete" onclick="return confirm('Delete all alerts for this group?')">
        <i class="fa fa-trash"></i>
      </a>
    </div>
    <?php endwhile; endif; ?>
  </div>
</div>
</body>
</html>
