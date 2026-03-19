<?php
session_start();
include "../db.php";

if (!isset($_SESSION['hospital_id'])) {
    header("Location: ../hospital_login.php");
    exit();
}

$hospital_id = $_SESSION['hospital_id'];

$donor_id = $_GET['donor_id'];

$sql = "SELECT * FROM donors WHERE donor_id='$donor_id'";
$result = mysqli_query($conn, $sql);
$donor = mysqli_fetch_assoc($result);

if (isset($_POST['send_request'])) {

    $patient_name = $_POST['patient_name'];
    $blood_type = $_POST['blood_type'];
    $organ = $_POST['organ'];
    $reason = $_POST['reason'];

    $query = "INSERT INTO organ_requests
    (donor_id,hospital_id,patient_name,blood_type,organ,reason,status)
    VALUES
    ('$donor_id','$hospital_id','$patient_name','$blood_type','$organ','$reason','Pending')";

    mysqli_query($conn, $query);

    echo "<script>
    alert('Organ Request Sent Successfully');
    window.location='hospital_dashboard.php';
    </script>";
}
?>

<!DOCTYPE html>
<html>

<head>

<title>Send Organ Request</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

body{
font-family: Arial;
background:royalblue;
margin:0;
padding:0;
}

/* main container */

.main{

display:flex;
justify-content:center;
align-items:center;
height:100vh;

}

/* request card */

.request-card{

background:white;
padding:30px;
border-radius:12px;
box-shadow:0 8px 20px rgba(0,0,0,0.1);
width:500px;

}

.request-card h2{

margin-bottom:15px;
color:#0f172a;

}

/* donor info */

.donor-info{

background:#f8fafc;
padding:15px;
border-radius:8px;
margin-bottom:20px;

}

.donor-info p{

margin:5px 0;

}

/* form */

.request-card input,
.request-card select,
.request-card textarea{

width:100%;
padding:10px;
margin-bottom:15px;
border:1px solid #ddd;
border-radius:6px;
}

/* buttons */

.btn{

padding:10px 20px;
border:none;
border-radius:6px;
cursor:pointer;
font-size:14px;

}

.send-btn{

background:#0ea5e9;
color:white;

}

.cancel-btn{

background:#ef4444;
color:white;
margin-left:10px;

}

.btn:hover{

opacity:0.9;

}

</style>

</head>

<body>

<div class="main">

<div class="request-card">

<h2><i class="fa fa-heart"></i> Send Organ Request</h2>

<div class="donor-info">

<p><b>Name:</b> <?php echo $donor['full_name']; ?></p>

<p><b>Blood Group:</b> <?php echo $donor['blood_type']; ?></p>

<p><b>City:</b> <?php echo $donor['city']; ?></p>

</div>

<form method="POST">

<label>Patient Name</label>
<input type="text" name="patient_name" required>

<label>Blood Group</label>
<select name="blood_type">

<option>A+</option>
<option>A-</option>
<option>B+</option>
<option>B-</option>
<option>O+</option>
<option>O-</option>
<option>AB+</option>
<option>AB-</option>

</select>

<label>Organ Needed</label>
<select name="organ">

<option>Kidney</option>
<option>Liver</option>
<option>Heart</option>
<option>Eye</option>
<option>Lung</option>
<option>Pancreas</option>
<option>Bowels</option>
<option>Bone Marrow</option>
<option>Platelets</option>
<option>All Tissues</option>
<option>All Organs</option>

</select>

<label>Reason / Medical Notes</label>

<textarea name="reason" rows="4"></textarea>

<button class="btn send-btn" type="submit" name="send_request">
<i class="fa fa-paper-plane"></i> Send Request
</button>

<button type="button" class="btn cancel-btn" onclick="goBack()">
<i class="fa fa-times"></i> Cancel
</button>

</form>

</div>

</div>

<script>

function goBack(){

if(confirm("Cancel request and return to dashboard?")){

window.location="hospitaldashboard.php";

}

}

</script>

</body>
</html>