<?php
// donor/sidebar.php

$current = basename($_SERVER['PHP_SELF']);
$did = $_SESSION['donor_id'];

/* Notifications Count */
$sql1 = "SELECT COUNT(*) AS c FROM notifications WHERE donor_id='$did' AND status='Unread'";
$result1 = mysqli_query($conn,$sql1);
$row1 = mysqli_fetch_assoc($result1);
$nc = $row1['c'];

/* Organ Request Count */
$sql2 = "SELECT COUNT(*) AS c FROM organ_requests 
        WHERE donor_id='$did' 
        AND donor_response IS NULL 
        AND status='Pending'";
$result2 = mysqli_query($conn,$sql2);
$row2 = mysqli_fetch_assoc($result2);
$pr = $row2['c'];
?>

<link rel="stylesheet" href="portal.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<aside class="sidebar">

<!-- Logo -->
<div class="sidebar-brand">
<img src="../image/logos.png" alt="Logo">
<h2>Organ Donation System</h2>

</div>

<!-- Menu -->
<div class="menu">

<p class="title">MAIN</p>

<a href="dashboard.php" class="menu-item <?php if($current=='dashboard.php'){echo 'active';} ?>">
<i class="fa fa-grid"></i> Dashboard
</a>

<p class="title">DONATIONS</p>

<a href="organ_requests.php" class="menu-item <?php if($current=='organ_requests.php'){echo 'active';} ?>">
<i class="fa fa-file-medical"></i> Organ Requests
<?php
if($pr > 0){
echo "<span class='badge'>$pr</span>";
}
?>
</a>

<a href="blood_alerts.php" class="menu-item <?php if($current=='blood_alerts.php'){echo 'active';} ?>">
<i class="fa fa-droplet"></i> Blood Alerts
</a>

<a href="donation_history.php" class="menu-item <?php if($current=='donation_history.php'){echo 'active';} ?>">
<i class="fa fa-clock-rotate-left"></i> Donation History
</a>

<p class="title">HEALTH</p>

<a href="health_records.php" class="menu-item <?php if($current=='health_records.php'){echo 'active';} ?>">
<i class="fa fa-heart-pulse"></i> Health Records
</a>

<a href="certificate.php" class="menu-item <?php if($current=='certificate.php'){echo 'active';} ?>">
<i class="fa fa-certificate"></i> My Certificate
</a>

<a href="donor_card.php" class="menu-item <?php if($current=='donor_card.php'){echo 'active';} ?>">
<i class="fa fa-id-card"></i> My donor card
</a>

<p class="title">MORE</p>

<a href="quiz.php" class="menu-item <?php if($current=='quiz.php'){echo 'active';} ?>">
<i class="fa fa-question-circle"></i> Awareness Quiz
</a>

<a href="donor_messages.php" class="menu-item <?php if($current=='donor_messages.php'){echo 'active';} ?>">
<i class="fa fa-envelope"></i> Messages
</a>
<a href="organ_tracking.php" class="menu-item <?php if($current=='organ_tracking.php'){echo 'active';} ?>">
<i class="fa fa-location-dot"></i> Organ Tracking
<?php
$active_tracks = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS c FROM organ_tracking ot
     JOIN operations op ON ot.operation_id = op.operation_id
     WHERE op.donor_id='$did' AND ot.current_status != 'Completed'"));
if($active_tracks && $active_tracks['c'] > 0){
    echo "<span class='badge' style='background:#2563eb;color:#fff;margin-left:auto;'>" . $active_tracks['c'] . "</span>";
}
?>
</a>

<a href="notifications.php" class="menu-item <?php if($current=='notifications.php'){echo 'active';} ?>">
<i class="fa fa-bell"></i> Notifications
<?php
if($nc > 0){
echo "<span class='badge'>$nc</span>";
}
?>
</a>

<a href="profile.php" class="menu-item <?php if($current=='profile.php'){echo 'active';} ?>">
<i class="fa fa-user"></i> My Profile
</a>

</div>

<!-- User -->
<div class="user-box">

<div class="avatar">
<i class="fa fa-user"></i>
</div>

<div class="user-info">
<h4><?php echo $_SESSION['donor_name']; ?></h4>
<p>Donor</p>
</div>

</div>

<a href="logout.php" class="logout-btn">
<i class="fa fa-right-from-bracket"></i> Logout
</a>

</aside>
