<?php
session_start();
include "../db.php";

if(!isset($_SESSION['hospital_name'])){
header("Location:../hospital login.php");
}
$hospital_name = $_SESSION['hospital_name'];

if(!isset($_SESSION['hospital_id'])){
header("Location: ../homepage.php");
exit();
}

?>

<!DOCTYPE html>
<html>
<head>

<title>View Donors</title>

<link rel="stylesheet" href="dashboard.css">


<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>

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

<h1>Donor List</h1>

<div class="search-box">

<form method="GET">

<input type="text" name="search" placeholder="Search by NIC or blood group">

<button type="submit">Search</button>

</form>

</div>



<table>

<tr>
<th>ID</th>
<th>Name</th>
<th>NIC</th>
<th>Blood</th>
<th>Gender</th>
<th>Organs</th>
<th>Action</th>
</tr>

<?php

if(isset($_GET['search'])){

$search=$_GET['search'];

$sql="SELECT * FROM donors 
WHERE nic LIKE '%$search%' 
OR blood_type LIKE '%$search%'";

}else{

$sql="SELECT * FROM donors";

}

$result=mysqli_query($conn,$sql);

while($row=mysqli_fetch_assoc($result)){

?>

<tr>

<td><?php echo $row['donor_id']; ?></td>

<td><?php echo $row['full_name']; ?></td>

<td><?php echo $row['nic']; ?></td>

<td><?php echo $row['blood_type']; ?></td>

<td><?php echo $row['gender']; ?></td>

<td><?php echo $row['organs']; ?></td>

<td>

<button type="button" class="view-btn" onclick="location.href='donor_details.php?id=<?php echo $row['donor_id']; ?>'">
View
</button>

</td>

</tr>

<?php } ?>

</table>

</div>

</body>
</html>