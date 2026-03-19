<?php
include "../db.php";

$id=$_GET['id'];

mysqli_query($conn,
"DELETE FROM blood_alerts WHERE alert_id='$id'");

header("Location: blood_alerts.php");
?>