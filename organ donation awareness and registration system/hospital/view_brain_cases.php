<?php
session_start();
include "../db.php";

if(!isset($_SESSION['hospital_id'])){
    header("Location:../hospital_login.php");
    exit();
}

$hospital_id = $_SESSION['hospital_id'];

if(isset($_GET['nic'])){

    $nic = $_GET['nic'];

    /* Get donor details */

    $sql = "SELECT * FROM donors WHERE nic='$nic'";
    $result = mysqli_query($conn,$sql);

    if(mysqli_num_rows($result) > 0){

        $row = mysqli_fetch_assoc($result);

        $donor_nic = $row['nic'];
        $donor_name = $row['full_name'];

        $reason = "Brain Death Confirmed by Hospital";

        /* Insert brain death case */

        $insert = "INSERT INTO brain_death_cases
        (hospital_id, donor_nic, donor_name, reason)
        VALUES
        ('$hospital_id','$donor_nic','$donor_name','$reason')";

        if(mysqli_query($conn,$insert)){

            echo "<script>
            alert('Brain Death Case Reported Successfully');
            window.location='donor_list.php';
            </script>";

        }else{

            echo "Error reporting brain death case";

        }

    }else{

        echo "Donor not found";

    }

}
?>