<?php
include '../db.php';
session_start();

/* LOGIN CHECK */

if(!isset($_SESSION['donor_id'])){
    header("Location: login.php");
    exit();
}

if($_SESSION['donor_status'] != "Approved"){
    header("Location: pending.php");
    exit();
}

/* DONOR ID */

$did = $_SESSION['donor_id'];

/* GET DONOR DETAILS */

$sql = "SELECT * FROM donors WHERE donor_id='$did'";
$result = mysqli_query($conn,$sql);
$donor = mysqli_fetch_assoc($result);

/* NOTIFICATION COUNT */

$sql2 = "SELECT COUNT(*) AS c FROM notifications 
WHERE donor_id='$did' AND status='Unread'";

$result2 = mysqli_query($conn,$sql2);
$row2 = mysqli_fetch_assoc($result2);

if($row2){
    $nc = $row2['c'];
}else{
    $nc = 0;
}

/* CHECK CERTIFICATE */

$sql3 = "SELECT * FROM certificates WHERE donor_id='$did'";
$result3 = mysqli_query($conn,$sql3);
$cert = mysqli_fetch_assoc($result3);

/* CREATE CERTIFICATE IF NOT EXISTS */

if(!$cert){

    $year = date("Y");

    $num = str_pad($did,5,"0",STR_PAD_LEFT);

    $hash = strtoupper(substr(md5($did),0,4));

    $cert_no = "ODS-".$year."-".$num."-".$hash;

    $today = date("Y-m-d");

    $insert_sql = "INSERT INTO certificates(donor_id,cert_no,issued_date)
                   VALUES('$did','$cert_no','$today')";

    mysqli_query($conn,$insert_sql);

    /* GET CERTIFICATE AGAIN */

    $result3 = mysqli_query($conn,$sql3);
    $cert = mysqli_fetch_assoc($result3);

}

$page_title = "Pledge Certificate";
$page_sub = "Your organ donation pledge certificate";
?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">
<title>Certificate</title>

<?php include 'sidebar.php'; ?>

<style>
        .cert-wrap {
            border: 3px solid #083344;
            border-radius: 14px;
            padding: 48px;
            text-align: center;
            max-width: 660px;
            margin: 0 auto;
            background: linear-gradient(135deg, #f0fdf4, #fff);
            position: relative;
        }

        .cert-wrap::before {
            content: '';
            position: absolute;
            inset: 10px;
            border: 1.5px solid rgba(15, 118, 110, 0.18);
            border-radius: 8px;
            pointer-events: none;
        }

        .cert-seal {
            width: 80px;
            height: 80px;
            background: linear-gradient(135deg, #0f766e, #14b8a6);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            font-size: 32px;
            box-shadow: 0 6px 20px rgba(15, 118, 110, 0.3);
        }

        .cert-title {
            font-size: 13px;
            letter-spacing: 4px;
            text-transform: uppercase;
            color: #6b7280;
            margin-bottom: 10px;
        }

        .cert-heading {
            font-size: 26px;
            font-weight: 700;
            color: #083344;
            margin-bottom: 20px;
        }

        .cert-name {
            font-size: 28px;
            font-weight: 700;
            color: #0f766e;
            border-bottom: 2px solid #0f766e;
            display: inline-block;
            padding-bottom: 5px;
            margin: 10px 0 20px;
        }

        .cert-text {
            font-size: 14px;
            color: #374151;
            line-height: 1.7;
            max-width: 480px;
            margin: 0 auto 24px;
        }

        .cert-organs {
            display: flex;
            flex-wrap: wrap;
            gap: 6px;
            justify-content: center;
            margin-bottom: 24px;
        }

        .cert-organ {
            background: #d1fae5;
            border: 1px solid #a7f3d0;
            border-radius: 6px;
            padding: 4px 12px;
            font-size: 12px;
            font-weight: 600;
            color: #065f46;
        }

        .cert-footer {
            display: flex;
            justify-content: space-around;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid rgba(15, 118, 110, 0.15);
        }

        .cert-foot-item {
            text-align: center;
        }

        .cert-foot-val {
            font-size: 12px;
            font-weight: 700;
            color: #083344;
        }

        .cert-foot-lbl {
            font-size: 10px;
            color: #9ca3af;
            margin-top: 2px;
        }

        .cert-no {
            font-size: 11px;
            color: #9ca3af;
            letter-spacing: 2px;
            margin-top: 16px;
        }
    </style>

</head>

<body>

<div class="main-content">

<?php include 'topbar.php'; ?>

<div class="page-body">

<div class="cert-wrap">

<div class="cert-seal">
🏅
</div>

<div class="cert-title">
Organ Donation System — Sri Lanka
</div>

<div class="cert-heading">
Certificate of Pledge
</div>

<p>This is to certify that</p>

<div class="cert-name">

<?php echo htmlspecialchars($donor['full_name']); ?>

</div>

<p class="cert-text">

has voluntarily registered as an organ donor and pledged to donate organs to save lives.

</p>

<div class="cert-organs">

<?php

$organs = $donor['organs'];

$list = explode(",",$organs);

foreach($list as $o){

$o = trim($o);

if($o!=""){

?>

<span class="cert-organ">

✓ <?php echo htmlspecialchars($o); ?>

</span>

<?php

}

}

?>

</div>

<div class="cert-footer">

<div class="cert-foot-item">

<div class="cert-foot-val">

<?php echo $donor['blood_type']; ?>

</div>

<div class="cert-foot-lbl">
Blood Type
</div>

</div>

<div class="cert-foot-item">

<div class="cert-foot-val">

<?php echo date("d M Y",strtotime($cert['issued_date'])); ?>

</div>

<div class="cert-foot-lbl">
Issued Date
</div>

</div>

<div class="cert-foot-item">

<div class="cert-foot-val">

<?php echo $donor['nic']; ?>

</div>

<div class="cert-foot-lbl">
NIC Number
</div>

</div>

</div>



<!-- SIGNATURE -->

<div style="margin-top:40px;display:flex;justify-content:space-between;align-items:center;">

<!-- LEFT SIGNATURE -->

<div style="text-align:center;">

<img src="../image/Medical Director .png" style="width:130px;"><br>

<span style="font-size:12px;font-weight:600;">Medical Director</span><br>

<span style="font-size:11px;color:#6b7280;">Organ Donation Unit</span>

</div>


<!-- RIGHT SIGNATURE -->

<div style="text-align:center;">

<img src="../image/Authorized Signature .png" style="width:130px;"><br>

<span style="font-size:12px;font-weight:600;">Authorized Signature</span><br>

<span style="font-size:11px;color:#6b7280;">Organ Donation System</span>

<br><br>
</div>

</div>

<!-- CERTIFICATE NUMBER -->

<div class="cert-no">

Certificate No : <?php echo $cert['cert_no']; ?>

</div>

</div>

<div style="text-align:center;margin-top:20px;">

<button onclick="window.print()" class="btn btn-primary">
<i class="fa fa-print"></i> Print Certificate
</button>


</div>

</div>

</div>

</body>

</html>