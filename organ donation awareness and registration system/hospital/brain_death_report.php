<?php
session_start();
include "../db.php";

if(!isset($_SESSION['hospital_id'])){
header("location:../homepage.php");
}

$hospital_id = $_SESSION['hospital_id'];

if(isset($_POST['submit'])){

$nic = $_POST['nic'];
$reason = $_POST['reason'];

$check = mysqli_query($conn,"SELECT * FROM donors WHERE nic='$nic'");

if(mysqli_num_rows($check)==0){

echo "<script>alert('Donor not registered');</script>";

}else{

$row = mysqli_fetch_assoc($check);

$donor_id = $row['donor_id'];
$donor_name = $row['full_name'];

mysqli_query($conn,"INSERT INTO brain_death_cases
(donor_id,hospital_id,donor_nic,donor_name,reason)
VALUES
('$donor_id','$hospital_id','$nic','$donor_name','$reason')");

echo "<script>alert('Brain Death Case Submitted');</script>";

}

}
?>

<!DOCTYPE html>
<html>
<head>

<title>Report Brain Death</title>

<link rel="stylesheet" href="brain_death.css">

</head>

<body>

<div class="container">

<h2>Report Brain Death Case</h2>

<form method="POST">

<label>Donor NIC</label>
<input type="text" name="nic" required>

<label>Reason for Brain Death</label>
<textarea name="reason" required></textarea>

<button type="submit" name="submit">Submit Case</button>

</form>

</div>

</body>
</html>