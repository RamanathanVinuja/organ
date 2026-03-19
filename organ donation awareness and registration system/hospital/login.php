<?php
session_start();
include '../db.php';



/* ---------------- REGISTER VALIDATION ---------------- */

if (isset($_POST['register'])) {

    $hospital_name = trim($_POST['hospital_name']);
    $phone = trim($_POST['phone']);
    $email = trim($_POST['email']);
    $address = trim($_POST['address']);
    $password = trim($_POST['password']);
    $role = trim($_POST['role']);

    /* Empty validation */

    if (empty($hospital_name) || empty($phone) || empty($email) || empty($address) || empty($password) || empty($role)) {
        echo "<script>alert('All fields are required');</script>";
        exit();
    }

    /* Email validation */

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        echo "<script>alert('Invalid email format');</script>";
        exit();
    }

    /* Phone validation */

    if (!preg_match("/^[0-9]{10}$/", $phone)) {
        echo "<script>alert('Phone number must be 10 digits');</script>";
        exit();
    }

    /* Password validation */

    if (strlen($password) < 6) {
        echo "<script>alert('Password must be at least 6 characters');</script>";
        exit();
    }

    /* Duplicate email check */

    $check = mysqli_query($conn, "SELECT * FROM hospitals WHERE email='$email'");

    if (mysqli_num_rows($check) > 0) {
        echo "<script>alert('Email already exists');</script>";
        exit();
    }

    /* Password encrypt */

    $password = md5($password);

    /* Insert Query */

    $sql = "INSERT INTO hospitals
(hospital_name,email,password,phone,address,role)
VALUES
('$hospital_name','$email','$password','$phone','$address','$role')";

    if (mysqli_query($conn, $sql)) {
        echo "<script>alert('Registration Successful');</script>";
    } else {
        echo "<script>alert('Registration Failed');</script>";
    }
}


/* ---------------- LOGIN VALIDATION ---------------- */

if (isset($_POST['login'])) {

    $email = trim($_POST['email']);
    $password = trim($_POST['password']);

    if (empty($email) || empty($password)) {
        echo "<script>alert('Email and Password required'); window.location='homepage.php';</script>";
        exit();
    }

    $password = md5($password);

    $sql = "SELECT * FROM hospitals WHERE email='$email' AND password='$password'";

    $result = mysqli_query($conn, $sql);

    if (mysqli_num_rows($result) == 1) {

        $row = mysqli_fetch_assoc($result);

        $_SESSION['hospital_id'] = $row['hospital_id'];
        $_SESSION['hospital_name'] = $row['hospital_name'];

        header("Location: hospital/hospitaldashboard.php");
        exit();
    } else {

        echo "<script>alert('Invalid Email or Password'); window.location='homepage.php';</script>";
        exit();
    }
}
?>


<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8" />
    <meta http-equiv="X-UA-Compatible" content="IE-edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>Hospital Login Form</title>
    <link rel="stylesheet" href="login.css">
    <link href='https://unpkg.com/boxicons@2.1.4/css/boxicons.min.css' rel='stylesheet'>
</head>

<body>
    <div class="wrapper">
        <span class="bg-animate"></span>
        <span class="bg-animate2"></span>

        <div class="form-box login">
            <h2 class="animation" style="--i:0 --j:21;">Hospital Login</h2>
            <form method="post" action="">
                <div class="input-box animation"
                    style="--i:1; --j:21;">
                    <input type="email" name="email" required>
                    <label>User Email</label>
                    <i class='bx  bxs-envelope'></i>
                </div>
                <div class="input-box animation"
                    style="--i:2; --j:23;">
                    <input type="password" name="password" required>
                    <label>Password</label>
                    <i class='bx  bxs-lock-alt'></i>
                </div>
                <button type="submit" name="login" class="btn animation"
                    style="--i:3; --j:24;">Login</button>
                <div class="logreg-link animation"
                    style="--i:4; --j:25;">
                    <p>Don't have an account? <a href="#"
                            class="register-link">Sign Up </a>
                    </p> <br><br>
                
                    <a href="homepage.php" 
                    style="font-size: 18px;
                    color: #0f766e;
                    padding:10px 20px;
                    text-decoration:none;
                    border: radius 5px;
                    font-family:Arial,sans-serif;
                    font-weight:bold;
                    " >
                         Home Dashboard
                    </a>
                </div>

            </form>
        </div>
        <div class="info-text login">
            <h2 class="animation" style="--i:0; --j:20;">Welcome Back!</h2>
            <p class="animation" style="--i:1; --j:21;">We're happy to see you again. Please log in to continue and access your account securely. Your journey starts right here.</p>
        </div>

        <div class="form-box register">

            <form method="post" action="">
                <div class="input-box animation" style="--i:17; --j:0;">
                    <input type="text" name="hospital_name" required>
                    <label>Hospital Name</label>
                    <i class='bx  bxs-clinic'></i>
                </div>
                <div class="input-box animation" style="--i:18; --j:1;">
                    <input type="text" name="phone" required>
                    <label>Phone Number</label>
                    <i class='bx  bxs-phone'></i>
                </div>
                <div class="input-box animation" style="--i:19; --j:2;">
                    <input type="text" name="email" required>
                    <label>Email</label>
                    <i class='bx  bxs-envelope'></i>
                </div>
                <div class="input-box animation" style="--i:20; --j:3;">
                    <input type="text" name="address" required>
                    <label>Hospital Address</label>
                    <i class='bx  bxs-location-plus'></i>
                </div>
                <div class="input-box animation" style="--i:21; --j:4;">

                    <select name="role" required>
                        <option value="" disabled selected>Select Role</option>
                        <option value="doctor">Doctor</option>
                        <option value="chief">Chief</option>
                    </select>
                    <i class='bx bxs-user'></i>
                </div>
                <div class="input-box animation" style="--i:22; --j:5;">
                    <input type="password" name="password" required>
                    <label>Password</label>
                    <i class='bx  bxs-lock-alt'></i>
                </div>
                <button type="submit" name="register" class="btn animation" style="--i:24; --j:7;">Sign Up</button>


            </form>
        </div>
        <div class="info-text register">
            <h2 class="animation" style="--i:17; --j:0;">Welcome Back!</h2>
            <p class="animation" style="--i:18; --j:1;">We're happy to see you again. Please Sign UP to continue and access your account securely. Your journey starts right here.</p>
            <p class="logreg-link animation" style="--i:19; --j:2;">
                Already have an account?
                <a href="#" style="color:#ffb703;" class="login-link">Login </a>
            </p>
        </div>
    </div>

    <script src="script.js"></script>
</body>

</html>