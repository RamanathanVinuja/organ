<?php
session_start();
include "../db.php";

if(!isset($_SESSION['hospital_id'])){
header("Location:../hospital_login.php");
exit();
}

$hospital_id=$_SESSION['hospital_id'];

if(isset($_POST['send'])){

$blood=$_POST['blood_type'];
$message=$_POST['message'];

/* find donors */

$donors=mysqli_query($conn,
"SELECT * FROM donors 
WHERE blood_type='$blood'");

$count=0;

while($row=mysqli_fetch_assoc($donors)){

$donor_id=$row['donor_id'];

mysqli_query($conn,
"INSERT INTO blood_alerts
(hospital_id,donor_id,blood_type,message)
VALUES
('$hospital_id','$donor_id','$blood','$message')");

$count++;

}

$success="$count donors received your blood request";

}

/* IMPORTANT - ALWAYS LOAD ALERTS */

$alerts=mysqli_query($conn,
"SELECT * FROM blood_alerts
WHERE hospital_id='$hospital_id'
GROUP BY message,date
ORDER BY alert_id DESC");

?>

<!DOCTYPE html>
<html>
<head>

<title>Blood Request</title>

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>

body{
font-family:Arial;
background: white;
}

.container{
width:500px;
margin:auto;
margin-top:50px;
}

.card{
background:white;
padding:30px;
border-radius:10px;
box-shadow:0 15px 25px rgba(0,0,0,0.1);
border:1px solid black;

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
background:#dc2626;
color:white;
padding:10px;
border:none;
border-radius:6px;
width:100%;
cursor:pointer;
}

button:hover{
background:#b91c1c;
}

.success{
background:#dcfce7;
padding:10px;
border-radius:6px;
color:#166534;
margin-bottom:15px;
}

/* ALERT TABLE */

table{
width:100%;
border-collapse:collapse;
margin-top:20px;
}

th{
background:#0ea5e9;
color:white;
padding:10px;
}

td{
padding:10px;
border-bottom:1px solid #ddd;
text-align:center;
}

.btn{
padding:6px 10px;
border-radius:5px;
color:white;
text-decoration:none;
font-size:15px;
margin-left: 5px;
}

.view{background:skyblue;}
.delete{background:#ef4444;}

.topbar{
width:100%;
padding:15px;
}

.back-btn{
font-size:20px;
}




</style>

</head>

<body>


<div class="container">

<div class="card">

<a href="hospitaldashboard.php" class="back-btn">
<i class="fa fa-arrow-left"></i> 
</a>

<h2><i class="fa fa-tint"></i> Emergency Blood Request</h2>

<?php if(isset($success)){ ?>
<div class="success"><?php echo $success; ?></div>
<?php } ?>

<form method="POST">

<label>Select Blood Type</label>

<select name="blood_type" required>

<option value="">Select</option>
<option>A+</option>
<option>A-</option>
<option>B+</option>
<option>B-</option>
<option>O+</option>
<option>O-</option>
<option>AB+</option>
<option>AB-</option>

</select>

<label>Hospital Message</label>

<textarea name="message" placeholder="Example: Our hospital urgently needs  blood donors. Please contact us." required></textarea>

<button name="send">

<i class="fa fa-bolt"></i> Send Blood Alert

</button><br><br>


</form>
<a href="view_blood_alerts.php">

<button class="view">

<i class="fa fa-eye"></i> View Sent Alerts

</button>

</a>
</div>




</table>



</div>

</body>
</html>