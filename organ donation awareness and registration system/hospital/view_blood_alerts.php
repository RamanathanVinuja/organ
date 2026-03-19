<?php
session_start();
include "../db.php";

if(!isset($_SESSION['hospital_id'])){
header("Location:../hospital_login.php");
exit();
}

$hospital_id=$_SESSION['hospital_id'];

/* DELETE ALERT */

if(isset($_GET['delete'])){

$id=$_GET['delete'];

mysqli_query($conn,
"DELETE FROM blood_alerts 
WHERE alert_id='$id' 
AND hospital_id='$hospital_id'");

header("Location:view_blood_alerts.php");
exit();
}

/* FETCH ALERTS */

$result=mysqli_query($conn,
"SELECT * FROM blood_alerts
WHERE hospital_id='$hospital_id'
ORDER BY alert_id DESC");

?>

<!DOCTYPE html>
<html>
<head>

<title>Blood Alerts</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

body{
font-family:Arial;
background:#f1f5f9;
}

.container{
width:900px;
margin:auto;
margin-top:40px;
}

.card{
background:white;
padding:30px;
border-radius:10px;
box-shadow:0 5px 15px rgba(0,0,0,0.1);
}

h2{
margin-bottom:20px;
}

table{
width:100%;
border-collapse:collapse;
}

th,td{
padding:12px;
text-align:left;
border-bottom:1px solid #ddd;
}

th{
background:#f8fafc;
}

.edit{
color:#2563eb;
text-decoration:none;
margin-right:10px;
}

.delete{
color:#dc2626;
text-decoration:none;
}

.edit:hover{
text-decoration:underline;
}

.delete:hover{
text-decoration:underline;
}

</style>

</head>

<body>

<div class="container">

<div class="card">

<h2><i class="fa fa-list"></i> Blood Alerts</h2>

<a href="blood_alert.php" class="back-btn">
<i class="fa fa-arrow-left"></i> 
</a>

<table>

<tr>
<th>ID</th>
<th>Blood</th>
<th>Message</th>
<th>Date</th>
<th>Action</th>
</tr>

<?php while($row=mysqli_fetch_assoc($result)){ ?>

<tr>

<td><?php echo $row['alert_id']; ?></td>

<td><?php echo $row['blood_type']; ?></td>

<td><?php echo $row['message']; ?></td>

<td><?php echo $row['date']; ?></td>

<td>

<a class="edit"
href="edit_blood_alert.php?id=<?php echo $row['alert_id']; ?>">
<i class="fa fa-edit"></i> Edit
</a>

<a class="delete"
href="view_blood_alerts.php?delete=<?php echo $row['alert_id']; ?>"
onclick="return confirm('Delete this alert?')">

<i class="fa fa-trash"></i> Delete

</a>

</td>

</tr>

<?php } ?>

</table>

</div>

</div>

</body>
</html>