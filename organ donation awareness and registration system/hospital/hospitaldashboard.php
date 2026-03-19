<?php
session_start();
include "../db.php";

if(!isset($_SESSION['hospital_name'])){
header("Location:../hospital login.php");
exit();
}

$hospital_name = $_SESSION['hospital_name'];


if(!isset($_SESSION['hospital_id'])){
header("Location: ../homepage.php");
exit();
}

$donor_count = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM donors"));
$donors = $donor_count['total'];

$request_count = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM organ_requests"));
$requests = $request_count['total'];

$emergency_count = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM blood_alerts"));
$emergency = $emergency_count['total'];

$brain_count = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) as total FROM brain_death_cases"));
$brain = $brain_count['total'];
?>

<!DOCTYPE html>
<html>
<head>

<title>Hospital Dashboard</title>

<link rel="stylesheet" href="dashboard.css">

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

</head>

<body>

<div class="sidebar">


<h2><?php echo $hospital_name; ?> Dashboard</h2>

<p style="color: skyblue;">Welcome Sir/Madam</p>


<a href="hospitaldashboard.php"><i class="fa fa-home"></i> Dashboard</a>

<a href="view_donors.php"><i class="fa fa-users"></i> View Donors</a>

<a href="organmatch_request.php"><i class="fa fa-heart"></i> Organ Request</a>

<a href="blood_alert.php"><i class="fa fa-tint"></i> Blood Request</a>

<a href="brain_death_report.php"><i class="fa fa-procedures"></i> Brain Death Case</a>

<a href="donetion history.php"><i class="fa fa-book"></i> Donetion history</a>


<a href="request_status.php"><i class="fa fa-list"></i> Request Status</a>


<a href="../hospital login.php"><i class="fa fa-sign-out-alt"></i> Logout</a>

</div>

<div class="main">

<h1>Hospital Dashboard</h1>

<div class="cards">

<div class="card">
<i class="fa fa-users"></i>
<h3><?php echo $donors; ?></h3>
<p>Total Donors</p>
</div>

<div class="card">
<i class="fa fa-heart"></i>
<h3><?php echo $requests; ?></h3>
<p>Organ Requests</p>
</div>

<div class="card">
<i class="fa fa-tint"></i>
<h3><?php echo $emergency; ?></h3>
<p>Blood Alert</p>
</div>

<div class="card">
<i class="fa fa-procedures"></i>
<h3><?php echo $brain; ?></h3>
<p>Brain Death Cases</p>
</div>

</div>

<h2>System Statistics</h2>

<div class="chart-box">

<canvas id="myChart"></canvas>

</div>

<div class="chart-box">

<canvas id="lineChart"></canvas>

</div>

</div>

<script src="dashboard.js"></script>

</body>
</html>