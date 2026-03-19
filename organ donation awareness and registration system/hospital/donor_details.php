<?php
include "../db.php";

if(isset($_GET['id'])){

$id = $_GET['id'];

$sql = "SELECT * FROM donors WHERE donor_id='$id'";
$result = mysqli_query($conn,$sql);

if(mysqli_num_rows($result)>0){

$row = mysqli_fetch_assoc($result);

$organs = explode(",", $row['organs']);

}else{

echo "Donor Not Found";
exit;

}

}else{

echo "Invalid Request";
exit;

}
?>

<!DOCTYPE html>
<html>
<head>

<title>Donor Profile</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

body{
font-family:'Segoe UI';
background:#f4f6f9;
margin:0;
}

/* Header */

.header{
background:#0d47a1;
color:white;
padding:20px;
font-size:22px;
}

/* Container */

.container{
padding:40px;
display:flex;
justify-content:center;
}

/* Profile Card */

.profile-card{
background:white;
width:750px;
border-radius:12px;
box-shadow:0 5px 15px rgba(0,0,0,0.2);
padding:30px;
}

/* Avatar */

.avatar{
text-align:center;
font-size:80px;
color:#1976d2;
}

/* Name */

.name{
text-align:center;
font-size:26px;
font-weight:bold;
margin-top:10px;
}

/* Grid */

.info{
margin-top:30px;
display:grid;
grid-template-columns:1fr 1fr;
gap:20px;
}

.box{
background:#f9fbff;
padding:15px;
border-radius:8px;
}

.box i{
color:#1565c0;
margin-right:10px;
}

/* Organ Section */

.organs{
margin-top:30px;
}

.organ-list span{
display:inline-block;
background:#e3f2fd;
padding:10px 15px;
border-radius:20px;
margin:5px;
font-size:14px;
}

.organ-list i{
margin-right:6px;
color:#d32f2f;
}

/* Button */

.btn{
margin-top:30px;
text-align:center;
}

.btn button{
background:#2e7d32;
color:white;
border:none;
padding:12px 25px;
border-radius:6px;
cursor:pointer;
font-size:16px;
}

.btn button:hover{
background:#1b5e20;
}

</style>

</head>

<body>

<div class="header">
<i class="fa-solid fa-user"></i> Donor Profile
</div>

<div class="container">

<div class="profile-card">

<div class="avatar">
<i class="fa-solid fa-user-circle"></i>
</div>

<div class="name">
<?php echo $row['full_name']; ?>
</div>

<div class="info">

<div class="box">
<i class="fa-solid fa-id-card"></i>
NIC : <?php echo $row['nic']; ?>
</div>

<div class="box">
<i class="fa-solid fa-calendar"></i>
DOB : <?php echo $row['dob']; ?>
</div>

<div class="box">
<i class="fa-solid fa-droplet"></i>
Blood : <?php echo $row['blood_type']; ?>
</div>

<div class="box">
<i class="fa-solid fa-venus-mars"></i>
Gender : <?php echo $row['gender']; ?>
</div>

<div class="box">
<i class="fa-solid fa-location-dot"></i>
Address : <?php echo $row['address']; ?>
</div>

<div class="box">
<i class="fa-solid fa-city"></i>
City : <?php echo $row['city']; ?>
</div>

<div class="box">
<i class="fa-solid fa-map"></i>
Province : <?php echo $row['province']; ?>
</div>

<div class="box">
<i class="fa-solid fa-phone"></i>
Phone : <?php echo $row['phone']; ?>
</div>

<div class="box">
<i class="fa-solid fa-envelope"></i>
Email : <?php echo $row['email']; ?>
</div>

<div class="box">
<i class="fa-solid fa-heart"></i>
Marital Status : <?php echo $row['marital_status']; ?>
</div>

</div>

<div class="organs">

<h3><i class="fa-solid fa-heart-pulse"></i> Donated Organs</h3>

<div class="organ-list">

<?php

foreach($organs as $organ){

echo "<span><i class='fa-solid fa-heart'></i> $organ </span>";

}

?>

</div>

</div>

<div class="btn">

<button onclick="alert('Organ Request Sent to Donor')">

<a href="organ_request.php?donor_id=<?php echo $row['donor_id']; ?>" class="request-btn">
Send Organ Request
</a>


</button>




</div>

</div>

</div>

</body>
</html>