<?php
$conn = mysqli_connect("localhost", "root", "", "organ_donation_system");

if (!$conn) {
    die("Connection Failed: " . mysqli_connect_error());
}
?>