<?php
include '../db.php';
session_start();

/* LOGIN CHECK */
if(!isset($_SESSION['donor_id'])){
    header("Location: login.php");
    exit();
}

if($_SESSION['donor_status']!='Approved'){
    header("Location: pending.php");
    exit();
}

/* DONOR ID */
$did = $_SESSION['donor_id'];

/* GET DONOR BLOOD TYPE */
$sql = "SELECT blood_type FROM donors WHERE donor_id='$did'";
$result = mysqli_query($conn,$sql);
$donor = mysqli_fetch_assoc($result);

/* NOTIFICATION COUNT */
$sql2 = "SELECT COUNT(*) AS c FROM notifications 
WHERE donor_id='$did' AND status='Unread'";
$res2 = mysqli_query($conn,$sql2);
$row2 = mysqli_fetch_assoc($res2);

if($row2){
$nc = $row2['c'];
}else{
$nc = 0;
}

/* MESSAGE VARIABLES */
$msg="";
$msg_type="";

/* RESPOND TO ALERT */
if(isset($_GET['respond'])){

$aid = $_GET['respond'];

if(isset($_GET['resp'])){
$resp = $_GET['resp'];
}else{
$resp = "Accepted";
}

$resp = mysqli_real_escape_string($conn,$resp);

/* CHECK IF ALREADY RESPONDED */
$check_sql = "SELECT resp_id FROM blood_alert_responses 
WHERE alert_id='$aid' AND donor_id='$did'";
$check_res = mysqli_query($conn,$check_sql);
$chk = mysqli_fetch_assoc($check_res);

if(!$chk){

$insert = "INSERT INTO blood_alert_responses(alert_id,donor_id,response)
VALUES('$aid','$did','$resp')";
mysqli_query($conn,$insert);

$msg="Response submitted!";
$msg_type="success";

}else{

$msg="You already responded to this alert.";
$msg_type="warning";

}

}

/* GET ALERTS */

$blood = $donor['blood_type'];

$alerts_sql = "
SELECT ba.*,h.hospital_name
FROM blood_alerts ba
JOIN hospitals h ON ba.hospital_id=h.hospital_id
WHERE ba.blood_type='$blood'
ORDER BY ba.date DESC
";

$alerts = mysqli_query($conn,$alerts_sql);

$total = mysqli_num_rows($alerts);

$page_title="Blood Alerts";
$page_sub="Active blood requests matching your blood type ".$blood;
?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">
<title>Blood Alerts</title>

<?php include 'sidebar.php'; ?>

</head>

<body>

<div class="main-content">

<?php include 'topbar.php'; ?>

<div class="page-body">

<?php
if($msg!=""){
?>
<div class="alert">
<?php echo $msg; ?>
</div>
<?php
}
?>

<div class="table-card">

<div class="table-header">

<div>
<h3>
<i class="fa fa-droplet" style="color:#dc2626"></i>
Blood Alerts — <?php echo $blood; ?>
</h3>

<p>Hospitals urgently requesting your blood type</p>

</div>

</div>

<div>

<?php

if($total==0){

?>

<div class="empty-state">
<i class="fa fa-droplet"></i>
<p>No active blood alerts for your blood type</p>
</div>

<?php

}else{

while($a = mysqli_fetch_assoc($alerts)){

$alert_id = $a['alert_id'];

/* CHECK RESPONSE */

$resp_sql = "SELECT response FROM blood_alert_responses 
WHERE alert_id='$alert_id' AND donor_id='$did'";

$resp_res = mysqli_query($conn,$resp_sql);
$resp_row = mysqli_fetch_assoc($resp_res);

?>

<div style="display:flex;gap:14px;padding:16px 20px;border-bottom:1px solid #f5f5f5;align-items:flex-start;">

<div style="width:50px;height:50px;background:linear-gradient(135deg,#dc2626,#ef4444);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:14px;font-weight:800;color:#fff;flex-shrink:0;">

<?php echo $a['blood_type']; ?>

</div>

<div style="flex:1;">

<div style="font-size:14px;font-weight:700;color:#083344;">

<?php echo htmlspecialchars($a['hospital_name']); ?>

</div>

<div style="font-size:13px;color:#374151;margin-top:4px;">

<?php echo htmlspecialchars($a['message']); ?>

</div>

<div style="display:flex;gap:10px;margin-top:8px;flex-wrap:wrap;align-items:center;">

 <span class="badge badge-<?=$a['status']==='Active'?'approved':'normal'?>">
    <?php echo $a['status']; ?>
</span>

<span class="badge badge-<?=strtolower($a['urgency']??'urgent')?>">
    <?php echo $a['urgency']??'Urgent'?>
</span>






<span style="font-size:12px;color:#9ca3af;">

<i class="fa fa-clock"></i>

<?php echo date('d M Y',strtotime($a['date'])); ?>

</span>

</div>

</div>

<div style="flex-shrink:0;">

<?php

if($resp_row){

echo "<span class='badge'>Your Response : ".$resp_row['response']."</span>";

}else{

if($a['status']=="Active"){

?>

<div style="display:flex;flex-direction:column;gap:5px;">

<a href="?respond=<?php echo $alert_id; ?>&resp=Accepted" 
class="btn btn-approve btn-sm"
onclick="return confirm('Confirm you can donate blood?')">

<i class="fa fa-check"></i>
I Can Donate

</a>

<a href="?respond=<?php echo $alert_id; ?>&resp=Rejected"
class="btn btn-reject btn-sm">

<i class="fa fa-times"></i>
Cannot

</a>

</div>

<?php

}else{

echo "<span style='font-size:12px;color:#9ca3af;'>Closed</span>";

}

}

?>

</div>

</div>

<?php
}

}
?>

</div>

</div>

</div>

</div>

</body>

</html>
