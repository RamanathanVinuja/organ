<?php
session_start();
include "../db.php";

if(!isset($_SESSION['hospital_id'])){
header("Location:../hospital_login.php");
exit();
}

$id=$_GET['id'];

$result=mysqli_query($conn,
"SELECT * FROM blood_alerts WHERE alert_id='$id'");

$row=mysqli_fetch_assoc($result);

if(isset($_POST['update'])){

$blood=$_POST['blood_type'];
$message=$_POST['message'];

mysqli_query($conn,
"UPDATE blood_alerts SET
blood_type='$blood',
message='$message'
WHERE alert_id='$id'");

header("Location:view_blood_alerts.php");
exit();

}

?>

<!DOCTYPE html>
<html>
<head>

<title>Edit Blood Alert</title>

<style>

body{
font-family:Arial;
background:#f1f5f9;
}

.container{
width:500px;
margin:auto;
margin-top:60px;
}

.card{
background:white;
padding:30px;
border-radius:10px;
box-shadow:0 5px 15px rgba(0,0,0,0.1);
}

input,select,textarea{
width:100%;
padding:10px;
margin-top:10px;
margin-bottom:15px;
border-radius:6px;
border:1px solid #ccc;
}

button{
background:#2563eb;
color:white;
padding:10px;
border:none;
border-radius:6px;
width:100%;
}

</style>

</head>

<body>

<div class="container">

<div class="card">

<h2>Edit Blood Alert</h2>

<form method="POST">

<label>Blood Type</label>

<select name="blood_type">

<option><?php echo $row['blood_type']; ?></option>
<option>A+</option>
<option>A-</option>
<option>B+</option>
<option>B-</option>
<option>O+</option>
<option>O-</option>
<option>AB+</option>
<option>AB-</option>

</select>

<label>Message</label>

<textarea name="message"><?php echo $row['message']; ?></textarea>

<button name="update">Update Alert</button>

</form>

</div>

</div>

</body>
</html>