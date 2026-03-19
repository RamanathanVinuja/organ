<?php include '../db.php'; 
session_start();

if (!isset($_SESSION['donor_id'])||$_SERVER['REQUEST_METHOD']!=='POST') { exit(); }
$did=(int)$_SESSION['donor_id'];
$score=(int)$_POST['score']; $total=(int)$_POST['total']; $passed=(int)$_POST['passed'];
mysqli_query($conn,"INSERT INTO quiz_results(donor_id,score,total,passed)VALUES($did,$score,$total,$passed)");
header("Location: quiz.php"); exit();
