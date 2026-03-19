<?php
include '../db.php';
 session_start();

if (!isset($_SESSION['donor_id'])) 
    { header("Location: login.php"); exit(); }

if ($_SESSION['donor_status']!=='Approved') 
    { header("Location: pending.php"); exit(); }

$did=(int)$_SESSION['donor_id'];
$nc=0; 


mysqli_query($conn,"UPDATE notifications SET status='Read' WHERE donor_id=$did AND status='Unread'");

$notifs=mysqli_query($conn,"SELECT * FROM notifications WHERE donor_id=$did ORDER BY created_at DESC");
$total=mysqli_num_rows($notifs);
$page_title="Notifications"; $page_sub="All your notifications";
?>


<!DOCTYPE html>
<html lang="en">
    <head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">

<title>
    Notifications — Donor Portal
</title>
<?php include 'sidebar.php'; ?>
</head>

<body>
<div class="main-content">
<?php include 'topbar.php'; ?>

<div class="page-body">

    <div class="table-card">
    <div class="table-header">
        <h3><i class="fa fa-bell" style="color:#2563eb"></i> All Notifications</h3>
        <span style="font-size:13px;color:#6b7280;"><?=$total?> total</span>
    </div>
    <div>
    <?php if($total===0): ?>

    <div class="empty-state">
        <i class="fa fa-bell-slash"></i><p>No notifications yet</p>
    </div>
    <?php else: while($n=mysqli_fetch_assoc($notifs)): ?>

    <div class="notif-row">
        <div class="notif-icon-wrap">📋</div>
        <div>
            <div class="notif-msg"><?=htmlspecialchars($n['message'])?>
        </div>
            <div class="notif-time"><i class="fa fa-clock"></i> <?=date('d M Y, h:i A',strtotime($n['created_at']))?>
        </div>
        </div>
    </div>
    <?php endwhile; endif; ?>
    </div>
</div>
</div>
</div>

</body>
</html>
