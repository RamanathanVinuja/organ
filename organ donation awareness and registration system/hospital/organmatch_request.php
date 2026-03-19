<?php
session_start();
include "../db.php";

if(!isset($_SESSION['hospital_id'])){
header("Location:../hospital login.php");
exit();
}

$hospital_name = $_SESSION['hospital_name'];

$blood="";
$organ="";
$city="";

$sql="SELECT * FROM donors WHERE status='Approved'";

if(isset($_GET['search'])){

$blood=$_GET['blood_type'];
$organ=$_GET['organs'];
$city=$_GET['city'];

$conditions=[];

if($blood!=""){
$conditions[]="blood_type='$blood'";
}

if($organ!=""){
$conditions[]="organs LIKE '%$organ%'";
}

if($city!=""){
$conditions[]="city='$city'";
}

if(count($conditions)>0){
$sql="SELECT * FROM donors WHERE ".implode(" AND ",$conditions);
}

}

$result=mysqli_query($conn,$sql);
?>

<!DOCTYPE html>
<html>
<head>

<title>Smart Donor Search</title>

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
margin-bottom:20px;
}

/* search box */

.search-card{
background:white;
padding:20px;
border-radius:10px;
box-shadow:0 5px 15px rgba(0,0,0,0.1);
margin-bottom:20px;
display:flex;
flex-wrap:wrap;
gap:15px;
align-items:center;
}

select{
padding:10px;
border-radius:6px;
border:1px solid #ccc;
min-width:160px;
}

.search-btn{
background:#0ea5e9;
color:white;
padding:10px 20px;
border:none;
border-radius:6px;
cursor:pointer;
}

.search-btn:hover{
background:#0284c7;
}

/* table */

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

/* request button */

.request-btn{
background:#10b981;
color:white;
padding:6px 12px;
border-radius:5px;
text-decoration:none;
font-size:13px;
}

.request-btn:hover{
background:#059669;
}

.back-btn{
display:inline-block;
margin-bottom:15px;
background:#0ea5e9;
color:white;
padding:8px 15px;
border-radius:6px;
text-decoration:none;
}

/* no data message */

.no-data{
background:white;
padding:40px;
text-align:center;
border-radius:10px;
box-shadow:0 5px 15px rgba(0,0,0,0.1);
}

.no-data i{
font-size:40px;
color:#0ea5e9;
margin-bottom:10px;
}

.no-data span{
display:block;
color:#777;
margin-top:5px;
}

</style>

</head>

<body>

<div class="container">
<h1><i class="fa fa-search"></i> Smart Donor Search</h1>

<a href="hospitaldashboard.php" class="back-btn">
<i class="fa fa-arrow-left"></i> Dashboard
</a>

<div class="search-card">

<form method="GET">

<select name="blood_type">
<option value="">Blood Group</option>
<option>A+</option>
<option>A-</option>
<option>B+</option>
<option>B-</option>
<option>O+</option>
<option>O-</option>
<option>AB+</option>
<option>AB-</option>
</select>

<select name="organs">
<option value="">Organ</option>
<option>Kidney</option>
<option>Liver</option>
<option>Heart</option>
<option>Eyes</option>
<option>Lungs</option>
<option>Pancreas</option>
<option>Bowels</option>
<option>Bone Marrow</option>
<option>Platelets</option>
</select>

<select name="city">
<option value="">City</option>
<option>Colombo</option>
<option>Gampaha</option>
<option>Kalutara</option>
<option>Kandy</option>
<option>Matala</option>
<option>Nuwara Eliya</option>
<option>Galle</option>
<option>Matara</option>
<option>Hambantota</option>
<option>Jaffna</option>
<option>Kilinochchi</option>
<option>Mannar</option>
<option>Vavuniya</option>
<option>Mullaitivu</option>
<option>Batticaloa</option>
<option>Ampara</option>
<option>Trincomalee</option>
<option>Kurunegala</option>
<option>Puttalam</option>
<option>Anuradhapura</option>
<option>Polonnaruwa</option>
<option>Badulla</option>
<option>Moneragala</option>
<option>Ratnapura</option>
<option>Kegalle</option>
</select>

<button class="search-btn" name="search">
<i class="fa fa-search"></i> Search
</button>

</form>

</div>

<table>

<tr>
<th>ID</th>
<th>Name</th>
<th>Blood</th>
<th>City</th>
<th>Organ</th>
<th>Action</th>
</tr>

<?php

if(mysqli_num_rows($result) > 0){

while($row=mysqli_fetch_assoc($result)){

?>

<tr>

<td><?php echo $row['donor_id']; ?></td>
<td><?php echo $row['full_name']; ?></td>
<td><?php echo $row['blood_type']; ?></td>
<td><?php echo $row['city']; ?></td>
<td><?php echo $row['organs']; ?></td>

<td>
<a class="request-btn"
href="organ_request.php?donor_id=<?php echo $row['donor_id']; ?>">
<i class="fa fa-paper-plane"></i> Send Request
</a>
</td>

</tr>

<?php
}

}else{
?>

<tr>
<td colspan="6">

<div class="no-data">

<i class="fa fa-search"></i>

<h3>No Donors Found</h3>

<span>Try another Blood Type, Organ or City</span>

</div>

</td>
</tr>

<?php
}
?>

</table>

</div>

</body>
</html>