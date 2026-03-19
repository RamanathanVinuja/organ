<?php
include '../db.php';
session_start();

if (isset($_SESSION['donor_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = "";

if (isset($_POST['login'])) {

    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $pass  = trim($_POST['password']);
    $q = mysqli_query($conn,"SELECT * FROM donors WHERE email='$email'");

if(mysqli_num_rows($q) > 0){
    $d = mysqli_fetch_assoc($q);

if(!empty($d['password']) && password_verify($pass, $d['password'])){

    $_SESSION['donor_id']     = $d['donor_id'];
    $_SESSION['donor_name']   = $d['full_name'];
    $_SESSION['donor_status'] = $d['status'];
    $_SESSION['donor_blood']  = $d['blood_type'];

if ($d['status'] === 'Approved') {
    header("Location: dashboard.php");
    } 
    else {
    header("Location: pending.php");
    }
 exit();
    } 
    else {
    $error = "Incorrect password.";
    }
    }
    else {
        $error = "Email not registered.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Donor Login — Organ Donation System</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
*{margin:0;
padding:0;
box-sizing:border-box;
font-family:'Poppins',sans-serif;}

body{
    min-height:100vh;
    background:#f5f7f9;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
    background: linear-gradient(rgba(8,51,68,0.88),rgba(15,118,110,0.82)), url('../image/ab.jpeg');
    background-size:cover;
    background-position:center;
}
.card{
    background:#fff;
    border-radius:18px;
    padding:44px 40px;
    width:100%;
    max-width:420px;
    box-shadow:0 20px 50px rgba(0,0,0,0.2);
    animation:up .45s ease;
}
@keyframes up{from{opacity:0;transform:translateY(22px)}to{opacity:1;transform:translateY(0)}}
.brand{
    text-align:center;
    margin-bottom:32px;
}
.brand-ico{
    width:64px;
    height:64px;
    background:linear-gradient(135deg,#0f766e,#14b8a6);
    border-radius:16px;
    display:inline-flex;
    align-items:center;
    justify-content:center;
    font-size:26px;
    margin-bottom:14px;
    box-shadow:0 8px 20px rgba(15,118,110,0.3);
}
.brand h1{
    font-size:22px;
    font-weight:700;
    color:#083344;
}
.brand p{
    font-size:12px;
    color:#6b7280;
    margin-top:3px;
}
.err{
    background:#fee2e2;
    border:1px solid #fecaca;
    border-radius:8px;
    padding:11px 14px;
    color:#991b1b;
    font-size:13px;
    margin-bottom:16px;
    display:flex;
    align-items:center;
    gap:8px;
}
.fg{
    margin-bottom:16px;
}
.fg label{
    display:block;
    font-size:12px;
    font-weight:600;
    color:#374151;
    margin-bottom:6px;
}
.inp-wrap{
    position:relative;
}
.inp-wrap i{
    position:absolute;
    left:13px;top:50%;
    transform:translateY(-50%);
    color:#9ca3af;
    font-size:15px;
}
.fg input{
    width:100%;
    padding:12px 13px 12px 40px;
    background:#f9fafb;
    border:1.5px solid #e5e7eb;
    border-radius:9px;
    color:#083344;
    font-size:14px;
    font-family:'Poppins',sans-serif;
    outline:none;
    transition:border .2s;
}
.fg input:focus{
    border-color:#0f766e;
    background:#fff;
    box-shadow:0 0 0 3px rgba(15,118,110,0.1);
}
.btn-login{
    width:100%;
    padding:13px;
    background:#0f766e;
    border:none;
    border-radius:9px;
    color:#fff;
    font-size:14px;
    font-weight:700;
    font-family:'Poppins',sans-serif;
    cursor:pointer;
    transition:.2s;
    box-shadow:0 4px 14px rgba(15,118,110,0.3);
    margin-top:6px;
}
.btn-login:hover{
    background:#0d6960;
    transform:translateY(-2px);
    box-shadow:0 8px 20px rgba(15,118,110,0.4);
}
.links{
    text-align:center;
    margin-top:22px;
    font-size:13px;
    color:#6b7280;
}
.links a{
    color:#0f766e;
    text-decoration:none;
    font-weight:600;
}
.links a:hover{
    text-decoration:underline;
}
.divider{
    border:none;
    border-top:1px solid #f0f0f0;
    margin:18px 0;
    }
</style>
</head>
<body>
<div class="card">
    <div class="brand">
        <div class="brand-ico"><i class="fa fa-heart"></i></div>
        <h1>Donor Login</h1>
        <p>Access your donation portal</p>
    </div>
    <?php if($error): ?><div class="err"><i class="fa fa-circle-exclamation"></i><?=htmlspecialchars($error)?></div><?php endif; ?>
    <form method="POST">
        <div class="fg">
            <label>Email Address</label>
            <div class="inp-wrap"><i class="fa fa-envelope"></i>
                <input type="email" name="email" placeholder="your@email.com" required autofocus>
            </div>
        </div>
        <div class="fg">
            <label>Password</label>
            <div class="inp-wrap"><i class="fa fa-lock"></i>
                <input type="password" name="password" placeholder="Enter password" required>
            </div>
        </div>
        <button class="btn-login" name="login" type="submit"><i class="fa fa-right-to-bracket"></i> Login</button>
        <p style="text-align:center;margin-top:18px;font-size:13px;color:#6b7280;margin-left:40px">
        Forgot Password? <a href="reset_password.php" style="color:#0f766e;font-weight:600;">Click here</a>
        </p>
    </form>
    <hr class="divider">
    <p class="links">New donor? <a href="register.php">Register here</a></p>
    <p class="links" style="margin-top:8px;"><a href="../homepage.php">← Back to Home</a></p>
</div>
</body>
</html>
