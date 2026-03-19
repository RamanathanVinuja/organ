<?php
include "../db.php";

$id=$_GET['id'];

mysqli_query($conn,
"UPDATE organ_requests
SET status='Donor Accepted',
donor_response_time=NOW()
WHERE request_id='$id'");

header("Location:donor_dashboard.php");
?>