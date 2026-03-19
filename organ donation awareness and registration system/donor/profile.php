<?php
include '../db.php'; 
session_start();

if (!isset($_SESSION['donor_id']))
     { header("Location: login.php"); exit(); }

if ($_SESSION['donor_status']!=='Approved')
     { header("Location: pending.php"); exit(); }

$did=(int)$_SESSION['donor_id'];

$nc=mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM notifications WHERE donor_id=$did AND status='Unread'"))['c']??0;
$donor=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM donors WHERE donor_id=$did"));
$ec=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM emergency_contacts WHERE donor_id=$did"));
$wit=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM witness_contacts WHERE donor_id=$did"));
$msg=""; $msg_type="";

if (isset($_POST['update'])) {
    $ph=mysqli_real_escape_string($conn,trim($_POST['phone']));
    $cy=mysqli_real_escape_string($conn,trim($_POST['city']));
    $ad=mysqli_real_escape_string($conn,trim($_POST['address']));
    $med=mysqli_real_escape_string($conn,trim($_POST['medical_conditions']));
    $og=isset($_POST['organs'])?implode(', ',$_POST['organs']):'';
    mysqli_query($conn,"UPDATE donors SET phone='$ph',city='$cy',address='$ad',medical_conditions='$med',organs='$og' WHERE donor_id=$did");
    if(!empty($_POST['new_password'])) {
        if($_POST['new_password']===$_POST['confirm_password']) {
            $h=password_hash($_POST['new_password'],PASSWORD_BCRYPT);
            mysqli_query($conn,"UPDATE donors SET password='$h' WHERE donor_id=$did");
        } else { $msg="Passwords do not match."; $msg_type="error"; }
    }
    if(!$msg) { $msg="Profile updated!"; $msg_type="success"; }
    $donor=mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM donors WHERE donor_id=$did"));
}
$page_title="My Profile"; $page_sub="Update your personal information";
?>




<!DOCTYPE html>
<html lang="en">
    <head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>
    Profile — Donor Portal
</title>

<?php include 'sidebar.php'; ?>
</head>
<body>
<div class="main-content">
<?php include 'topbar.php'; ?>

<div class="page-body">
<?php if($msg): ?>
    <div class="alert alert-<?=$msg_type?>"><i class="fa fa-circle-info"></i><?=$msg?>
</div>
<?php endif; ?>
<form method="POST">
<div class="two-col">
<div>
<div class="form-card">
    <div class="form-card-head">
        <i class="fa fa-user"></i> Personal Details</div>

    <div class="form-card-body">
        <div class="form-group">
            <label>Full Name</label>
            <input value="<?=htmlspecialchars($donor['full_name'])?>" disabled style="background:#f9fafb;color:#9ca3af;">
        </div>
        <div class="form-group">
            <label>NIC</label>
            <input value="<?=htmlspecialchars($donor['nic'])?>" disabled style="background:#f9fafb;color:#9ca3af;">
        </div>
        <div class="form-group">
            <label>Email</label>
            <input value="<?=htmlspecialchars($donor['email'])?>" disabled style="background:#f9fafb;color:#9ca3af;">
        </div>
        <div class="row2">
            <div class="form-group">
                <label>Phone</label>
                <input name="phone" value="<?=htmlspecialchars($donor['phone'])?>">
            </div>
            <div class="form-group">
                <label>City</label>
                <input name="city" value="<?=htmlspecialchars($donor['city'])?>">
            </div>
        </div>
        <div class="form-group">
            <label>Address</label>
            <input name="address" value="<?=htmlspecialchars($donor['address'])?>">
        </div>
        <div class="form-group">
            <label>Medical Conditions</label>
            <textarea name="medical_conditions"><?=htmlspecialchars($donor['medical_conditions'])?></textarea>
        </div>
    </div>
</div>

<div class="form-card">
    <div class="form-card-head">
        <i class="fa fa-lock"></i> Change Password</div>

    <div class="form-card-body">
        <div class="form-group">
            <label>New Password</label>
            <input type="password" name="new_password" placeholder="Leave blank to keep current">
        </div>
        <div class="form-group">
            <label>Confirm Password</label>
            <input type="password" name="confirm_password" placeholder="Repeat new password">
        </div>
    </div>
</div>
</div>
<div>

<div class="form-card">
    <div class="form-card-head">
        <i class="fa fa-heart-pulse"></i> Organs Pledged</div>

    <div class="form-card-body">
        <div style="display:flex;
                    flex-wrap:wrap;
                    gap:9px;">
        <?php foreach(['Kidney','Liver','Heart','Lungs','Pancreas','Cornea','Intestine','Skin','Bone','Bone Marrow','Hair'] as $o): ?>
        <label style="display:flex;
                    align-items:center;
                    gap:6px;
                    background:#f9fafb;
                    border:1.5px solid #e5e7eb;
                    border-radius:8px;
                    padding:8px 13px;
                    cursor:pointer;
                    font-size:13px;
                    transition:.18s;">

            <input type="checkbox" name="organs[]" value="<?=$o?>" accent-color="#0f766e" <?=strpos($donor['organs']??'',$o)!==false?'checked':''?>> <?=$o?>
        </label>
        <?php endforeach; ?>
        </div>
    </div>
</div>
<?php if($ec): ?>
<div class="table-card">
    <div class="table-header">
        <h3><i class="fa fa-phone"></i> Emergency Contact</h3>
    </div>
    <div style="padding:16px 20px;
                font-size:13px;
                color:#374151;">
        <p><strong><?=htmlspecialchars($ec['contact_name'])?></strong> (<?=$ec['relationship']?>)</p>
        <p style="color:#6b7280;margin-top:4px;"><?=$ec['phone']?> &bull; <?=$ec['contact_nic']?></p>
    </div>
</div>
<?php endif; ?>
</div>
</div>
<button type="submit" name="update" class="btn btn-primary" style="margin-top:4px;">
    <i class="fa fa-save"></i> Save Changes
</button>
</form>
</div>
</div>
</body>
</html>
