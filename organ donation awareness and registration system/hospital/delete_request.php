<?php
include "../db.php";

$id=$_GET['id'];

mysqli_query($conn,
"DELETE FROM organ_requests WHERE request_id='$id'");

header("Location:request_status.php");
?>