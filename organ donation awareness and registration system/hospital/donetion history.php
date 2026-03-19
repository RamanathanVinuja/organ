<?php
session_start();
include "../db.php";

if(!isset($_SESSION['hospital_name'])){
header("Location:../hospital_login.php");
exit();
}

$hospital_name = $_SESSION['hospital_name'];

$donor = null;

/* SEARCH DONOR BY NIC */

if(isset($_GET['nic'])){

$nic = $_GET['nic'];

$query = "SELECT * FROM donors WHERE nic='$nic'";
$result = mysqli_query($conn,$query);

if(mysqli_num_rows($result) > 0){
$donor = mysqli_fetch_assoc($result);
}
}

/* ADD DONATION HISTORY */

if(isset($_POST['add_history'])){

$donor_id = $_POST['donor_id'];
$hospital = $_POST['hospital_name'];
$type = $_POST['donation_type'];
$organ = $_POST['organ'];
$date = $_POST['donation_date'];
$status = $_POST['status'];

$sql="INSERT INTO donation_history
(donor_id,hospital_name,donation_type,organ,donation_date,status)
VALUES
('$donor_id','$hospital','$type','$organ','$date','$status')";

mysqli_query($conn,$sql);

echo "<script>alert('Donation History Added Successfully');</script>";
}
?>

<!DOCTYPE html>
<html>
<head>

<title>Donation History</title>
<link rel="stylesheet" href="dashboard.css">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>


<style>








.main{
margin-left:250px;
padding:20px;
}

input,select{
padding:8px;
width:100%;
margin:5px 0;
}




.card{
background:white;
padding:20px;
margin-top:20px;
width:400px;
border-radius:6px;
}

</style>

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

<h2>Search Donor by NIC</h2>

<form method="GET">

<input type="text" name="nic" placeholder="Enter Donor NIC" required>

<button type="submit">Search</button>

</form>


<?php if($donor){ ?>

<div class="card">

<h3>Donor Details</h3>

<p><b>Name:</b> <?php echo $donor['full_name']; ?></p>

<p><b>NIC:</b> <?php echo $donor['nic']; ?></p>

<p><b>Blood Group:</b> <?php echo $donor['blood_type']; ?></p>

<p><b>City:</b> <?php echo $donor['city']; ?></p>


<h3>Add Donation History</h3>

<form method="POST">

<input type="hidden" name="donor_id" value="<?php echo $donor['donor_id']; ?>">

<label>Hospital Name</label>

<input type="text" name="hospital_name" value="<?php echo $hospital_name; ?>" required>

<label>Donation Type</label>

<select name="donation_type">
<option>Blood Donation</option>
<option>Organ Donation</option>
<option>Tissues Donation</option>
</select>

<label>Organ</label>

<select name="organ">

<option value="">Select Organ</option>
<option>Kidney</option>
<option>Liver</option>
<option>Heart</option>
<option>Eyes</option>
<option>Lungs</option>
<option>Pancreas</option>
<option>Bowels</option>
<option>Bone Marrow</option>
<option>Blood</option>
<option>Platelets</option>
<option>All Tissues</option>
<option>All Organs</option>

</select>

<label>Date</label>

<input type="date" name="donation_date" required>

<label>Status</label>

<select name="status">
<option>Completed</option>
<option>Pending</option>
</select>

<button type="submit" name="add_history">Add Donation</button>

</form>

</div>

<?php } ?>


<h2>Donation History</h2>

<table>

<tr>

<th>ID</th>
<th>Name</th>
<th>NIC</th>
<th>Hospital</th>
<th>Type</th>
<th>Organ</th>
<th>Date</th>
<th>Status</th>

</tr>

<?php

$sql="SELECT 
dh.history_id,
d.full_name,
d.nic,
dh.hospital_name,
dh.donation_type,
dh.organ,
dh.donation_date,
dh.status
FROM donation_history dh
JOIN donors d
ON dh.donor_id=d.donor_id
ORDER BY dh.history_id DESC";

$result=mysqli_query($conn,$sql);

while($row=mysqli_fetch_assoc($result)){

?>

<tr>

<td><?php echo $row['history_id']; ?></td>

<td><?php echo $row['full_name']; ?></td>

<td><?php echo $row['nic']; ?></td>

<td><?php echo $row['hospital_name']; ?></td>

<td><?php echo $row['donation_type']; ?></td>

<td><?php echo $row['organ']; ?></td>

<td><?php echo $row['donation_date']; ?></td>

<td><?php echo $row['status']; ?></td>

</tr>

<?php } ?>

</table>

</div>

</body>
</html>
