<?php
session_start();
include "../db.php";

if(!isset($_SESSION['hospital_id'])){
header("Location:../hospital_login.php");
exit();
}

$hospital_id=$_SESSION['hospital_id'];

$query="SELECT organ_requests.*, donors.full_name 
FROM organ_requests 
JOIN donors ON organ_requests.donor_id = donors.donor_id
WHERE organ_requests.hospital_id='$hospital_id'
ORDER BY organ_requests.request_id DESC";

$result=mysqli_query($conn,$query);
?>

<!DOCTYPE html>
<html>
<head>

<title>Organ Request Tracking</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

body{
font-family:Arial;
background:#f1f5f9;
margin:0;
}

.container{
width:95%;
margin:auto;
margin-top:30px;
}

h1{
margin-bottom:15px;
}

table{
width:100%;
border-collapse:collapse;
background:white;
box-shadow:0 5px 15px rgba(0,0,0,0.1);
}

th,td{
padding:12px;
border-bottom:1px solid #ddd;
text-align:center;
}

th{
background:#0ea5e9;
color:white;
}

.status{
padding:6px 12px;
border-radius:6px;
font-size:12px;
color:white;
}

.pending{background:orange;}
.accepted{background:green;}
.rejected{background:red;}
.adminapproved{background:#2563eb;}
.adminrejected{background:#7f1d1d;}

.btn{
padding:6px 10px;
border-radius:5px;
text-decoration:none;
color:white;
font-size:12px;
margin-left: 10px;
}

.view{background:#6366f1;}
.edit{background:#10b981;}
.delete{background:#ef4444;}


.back-btn{
display:inline-block;
margin-bottom:20px;
background:#0ea5e9;
color:white;
padding:8px 15px;
border-radius:6px;
text-decoration:none;
}

.modal{
display:none;
position:fixed;
top:0;
left:0;
width:100%;
height:100%;
background:rgba(0,0,0,0.5);
}

.modal-content{
background:white;
width:400px;
margin:120px auto;
padding:20px;
border-radius:10px;
}

</style>

<script>

function openModal(id){
document.getElementById("modal-"+id).style.display="block";
}

function closeModal(id){
document.getElementById("modal-"+id).style.display="none";
}

function confirmDelete(){
return confirm("Are you sure to delete this request?");
}

</script>

</head>

<body>

<div class="container">

<h1><i class="fa fa-heart"></i> Organ Request Tracking</h1>

<a href="hospitaldashboard.php" class="back-btn">
<i class="fa fa-arrow-left"></i> Back to Dashboard
</a>

<table>

<tr>

<th>ID</th>
<th>Donor</th>
<th>Patient</th>
<th>Organ</th>
<th>Status</th>
<th>Request Date</th>
<th>Donor Response</th>
<th>Admin Decision</th>
<th>Action</th>

</tr>

<?php while($row=mysqli_fetch_assoc($result)){ ?>

<tr>

<td><?php echo $row['request_id']; ?></td>

<td><?php echo $row['full_name']; ?></td>

<td><?php echo $row['patient_name']; ?></td>

<td><?php echo $row['organ']; ?></td>

<td>

<?php

$status=$row['status'];

if($status=="Pending"){
echo "<span class='status pending'>Pending</span>";
}

elseif($status=="Donor Approved"){
echo "<span class='status accepted'>Donor Approved</span>";
}

elseif($status=="Donor Rejected"){
echo "<span class='status rejected'>Donor Rejected</span>";
}

elseif($status=="Admin Approved"){
echo "<span class='status adminapproved'>Admin Approved</span>";
}

elseif($status=="Admin Rejected"){
echo "<span class='status adminrejected'>Admin Rejected</span>";
}

?>

</td>

<td><?php echo $row['request_date']; ?></td>

<td><?php echo $row['donor_response_time']; ?></td>

<td><?php echo $row['admin_decision_time']; ?></td>

<td>

<a class="btn view"
onclick="openModal(<?php echo $row['request_id']; ?>)">
<i class="fa fa-eye"></i>
</a>

<?php if($row['status']=="Pending"){ ?>

<a class="btn edit"
href="edit_request.php?id=<?php echo $row['request_id']; ?>">
<i class="fa fa-edit"></i>
</a>

<a class="btn delete"
onclick="return confirmDelete()"
href="delete_request.php?id=<?php echo $row['request_id']; ?>">
<i class="fa fa-trash"></i>
</a>

<?php } ?>

</td>

</tr>

<div class="modal" id="modal-<?php echo $row['request_id']; ?>">

<div class="modal-content">

<h3>Request Details</h3>

<p><b>Patient:</b> <?php echo $row['patient_name']; ?></p>

<p><b>Blood Group:</b> <?php echo $row['blood_type']; ?></p>

<p><b>Organ:</b> <?php echo $row['organ']; ?></p>

<p><b>Reason:</b> <?php echo $row['reason']; ?></p>

<br>

<button onclick="closeModal(<?php echo $row['request_id']; ?>)">
Close
</button>

</div>

</div>

<?php } ?>

</table>

</div>

</body>
</html>