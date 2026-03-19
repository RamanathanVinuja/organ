<?php 
include '../db.php'; 
session_start();

if (!isset($_SESSION['donor_id'])) 
    { header("Location: login.php"); exit(); }
$status = $_SESSION['donor_status'];
if ($status==='Approved')
     { header("Location: dashboard.php"); exit(); }
?>
<!DOCTYPE html><html lang="en"><head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Account Status — Donor Portal</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<style>
*{
    margin:0;
    padding:0;
    box-sizing:border-box;
    font-family:'Poppins',sans-serif;
}
body{
    min-height:100vh;
    background:#f5f7f9;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
}
.card{
    background:#fff;
    border-radius:14px;
    padding:50px 44px;
    text-align:center;
    max-width:460px;
    width:100%;
    box-shadow:0 4px 20px rgba(0,0,0,0.06);
    border:1px solid #e8ecef;
}
.ico{
    font-size:60px;
    margin-bottom:20px;
    display:block;
}
h1{
    font-size:22px;
    font-weight:700;
    color:#083344;
    margin-bottom:10px;
}
p{
    color:#6b7280;
    font-size:14px;
    line-height:1.6;
}
.badge{
    display:inline-block;
    padding:6px 18px;
    border-radius:20px;
    font-size:13px;
    font-weight:700;
    margin:16px 0;
}
.pending{
    background:#fef3c7;
    color:#92400e;
}
.rejected{
    background:#fee2e2;
    color:#991b1b;
}
a.btn{
    display:inline-flex;
    align-items:center;
    gap:6px;
    margin-top:20px;
    padding:11px 24px;
    background:#0f766e;
    color:#fff;
    border-radius:8px;
    text-decoration:none;
    font-weight:600;
    font-size:13px;
    }
</style>

</head>
<body>
<div class="card">
<?php if($status==='Pending'): ?>
    <span class="ico">⏳</span>
    <h1>Account Pending Approval</h1>
    <span class="badge pending">Pending Review</span>
    <p>Your registration has been received. Admin will review and approve your account shortly. You'll be able to login once approved.</p>
<?php else: ?>
    <span class="ico">❌</span>
    <h1>Account Rejected</h1>
    <span class="badge rejected">Rejected</span>
    <p>Your donor registration was rejected. Please contact the admin for more information or re-register with updated details.</p>
<?php endif; ?>
    <a href="logout.php" class="btn"><i class="fa fa-right-from-bracket"></i> Logout</a>
</div>
</body>
</html>
