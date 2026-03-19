<?php
include '../db.php';
session_start();
$error = ""; $success = "";
if (isset($_POST['register'])) {
    $fn  = mysqli_real_escape_string($conn,trim($_POST['full_name']));
    $nic = mysqli_real_escape_string($conn,trim($_POST['nic']));
    $dob = trim($_POST['dob']);
    $gen = trim($_POST['gender']);
    $em  = mysqli_real_escape_string($conn,trim($_POST['email']));
    $ph  = mysqli_real_escape_string($conn,trim($_POST['phone']));
    $bl  = trim($_POST['blood_type']);
    $cy  = mysqli_real_escape_string($conn,trim($_POST['city']));
    $ad  = mysqli_real_escape_string($conn,trim($_POST['address']));
    $og  = isset($_POST['organs']) ? implode(', ', $_POST['organs']) : '';
    $med = mysqli_real_escape_string($conn,trim($_POST['medical_conditions']));
    $pw  = $_POST['password'];
    $cp  = $_POST['confirm_password'];

    if (!$og) { $error = "Please select at least one organ to donate."; }
    elseif ($pw !== $cp) { $error = "Passwords do not match."; }
    elseif (strlen($pw) < 6) { $error = "Password must be at least 6 characters."; }
    else {
        $chk = mysqli_query($conn,"SELECT donor_id FROM donors WHERE email='$em' OR nic='$nic'");
        if (mysqli_num_rows($chk)>0) { $error = "Email or NIC is already registered."; }
        else {
            $hash = password_hash($pw, PASSWORD_BCRYPT);
            $ins = mysqli_query($conn,"INSERT INTO donors(full_name,nic,dob,gender,email,phone,blood_type,city,address,organs,medical_conditions,password,status)
                VALUES('$fn','$nic','$dob','$gen','$em','$ph','$bl','$cy','$ad','$og','$med','$hash','Pending')");
            if ($ins) {
                $did = mysqli_insert_id($conn);
                // Emergency contact
                if (!empty($_POST['ec_name'])) {
                    $ecn=mysqli_real_escape_string($conn,$_POST['ec_name']);
                    $ecp=mysqli_real_escape_string($conn,$_POST['ec_phone']);
                    $ecr=mysqli_real_escape_string($conn,$_POST['ec_relation']);
                    $ecni=mysqli_real_escape_string($conn,$_POST['ec_nic']);
                    $eca=mysqli_real_escape_string($conn,$_POST['ec_address']);
                    mysqli_query($conn,"INSERT INTO emergency_contacts(donor_id,contact_name,phone,relationship,contact_nic,address)VALUES($did,'$ecn','$ecp','$ecr','$ecni','$eca')");
                }
                // Witness
                if (!empty($_POST['w_name'])) {
                    $wn=mysqli_real_escape_string($conn,$_POST['w_name']);
                    $wp=mysqli_real_escape_string($conn,$_POST['w_phone']);
                    $wni=mysqli_real_escape_string($conn,$_POST['w_nic']);
                    $wa=mysqli_real_escape_string($conn,$_POST['w_address']);
                    mysqli_query($conn,"INSERT INTO witness_contacts(donor_id,witness_name,phone,witness_nic,address)VALUES($did,'$wn','$wp','$wni','$wa')");
                }
                // Organ links
                foreach (($_POST['organs']??[]) as $oname) {
                    $onm = mysqli_real_escape_string($conn,trim($oname));
                    $oid = mysqli_fetch_assoc(mysqli_query($conn,"SELECT organ_id FROM organs WHERE organ_name='$onm'"));
                    if ($oid) mysqli_query($conn,"INSERT IGNORE INTO donor_organs(donor_id,organ_id)VALUES($did,{$oid['organ_id']})");
                }
                $success = "Registration successful! Your account is pending admin approval.";
            } else { $error = "Registration failed. Please try again."; }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Register as Donor — Organ Donation System</title>
<link rel="stylesheet" href="register.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</head>
<body>

<!-- Header -->
    <header>
        <div class="logo">
            <img src="../image/logos.png" alt="Logo">
            <span>Organ </span>Donation System
        </div>
        <nav>
            <a href="../homepage.php">Home</a>
            <a href="../about.php">About</a>
            <a href="../awareness.php">Awareness</a>
            <a href="register.php" class="active">Register as Donor</a>
            <a href="../hospital /login.php">Hospital Login</a>
        </nav>
    </header>



<!-- Hero Section -->
    <section class="hero">
        <div class="hero-text">
            <h1>Register as an Organ Donor</h1>
            <p>Sign up to become an organ donor and give the gift of life to someone in need.</p>

            <a href="../awareness.php">
                <button class="learn-btn">Learn More</button>
            </a>
        </div>
    </section>


<div class="page-wrap">
    <div class="page-title">
        <h1><i class="fa fa-user-plus" style="color:#0f766e;"></i> Donor Registration</h1>
        <p>Fill in your details to register as an organ donor. Your account will be reviewed by admin.</p>
    </div>

    <?php if($error): ?><div class="alert-err"><i class="fa fa-circle-exclamation"></i><?=htmlspecialchars($error)?></div><?php endif; ?>
    <?php if($success): ?>
        <div class="alert-ok"><i class="fa fa-check-circle"></i><?=htmlspecialchars($success)?> <a href="login.php" style="color:#0f766e;font-weight:600;margin-left:8px;">Login here →</a></div>
    <?php else: ?>

    <form method="POST">
        <!-- Personal Info -->
       <div class="card">
            <div class="card-head"><i class="fa fa-user"></i> Personal Information</div>
                <div class="card-body">
                    <div class="row3">
                        <div class="fg"><label>Full Name *</label><input name="full_name" required placeholder="Your full name" value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>"></div>
                        <div class="fg"><label>NIC Number *</label><input name="nic" required placeholder="Enter NIC/Password" value="<?= htmlspecialchars($_POST['nic'] ?? '') ?>"></div>
                        <div class="fg"><label>Date of Birth</label><input type="date"id="date_of_birth" name="dob" value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>"></div>
                    </div>
                <div class="row4">
                    <div class="fg"><label>Gender</label>
                    <select name="gender">
                        <option>Male</option>
                        <option>Female</option>
                        <option>Other</option>
                    </select></div>

                    <div class="fg"><label>Blood Type *</label>
                    <select name="blood_type" required>
                    <option>A+</option>
                    <option>A-</option>
                    <option>B+</option>
                    <option>B-</option>
                    <option>AB+</option>
                    <option>AB-</option>
                    <option>O+</option>
                    <option>O-</option>
                    </select></div>

                    <div class="fg"><label>Phone *</label><input name="phone" required placeholder="07X XXXXXXX" value="<?=htmlspecialchars($_POST['phone']??'')?>"></div>
                    <div class="fg"><label>City</label><input name="city" placeholder="enter city" value="<?=htmlspecialchars($_POST['city']??'')?>"></div>
                </div>
                <div class="row2">
                    <div class="fg"><label>Email Address *</label><input type="email" name="email" required placeholder="you@email.com" value="<?=htmlspecialchars($_POST['email']??'')?>"></div>
                    <div class="fg"><label>Address</label><input name="address" placeholder="No, Street, City" value="<?=htmlspecialchars($_POST['address']??'')?>"></div>
                </div>
                <div class="fg"><label>Medical Conditions (if any)</label><textarea name="medical_conditions" placeholder="E.g. Diabetes, Hypertension, None"><?=htmlspecialchars($_POST['medical_conditions']??'')?></textarea><p class="form-note">This helps doctors assess suitability at the time of donation.</p></div>
            </div>
        </div>

        <!-- Organs -->
        <div class="card">
            <div class="card-head"><i class="fa fa-heart-pulse"></i> Organs You Wish to Donate *</div>
            <div class="card-body">
                <div class="organ-grid">
                    <?php foreach(['Kidney','Liver','Heart','Lungs','Pancreas','Cornea','Intestine','Skin','Bone','Bone Marrow','Hair','Blood'] as $o): ?>
                    <label class="organ-chip">
                        <input type="checkbox" name="organs[]" value="<?=$o?>" <?=in_array($o,$_POST['organs']??[])?'checked':''?>>
                        <?=$o?>
                    </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <!-- Emergency Contact -->
        <div class="card">
            <div class="card-head"><i class="fa fa-phone"></i> Emergency Contact</div>
            <div class="card-body">
                <div class="row3">
                    <div class="fg"><label>Full Name</label><input name="ec_name" placeholder="Contact's full name" value="<?=htmlspecialchars($_POST['ec_name']??'')?>"></div>
                    <div class="fg"><label>NIC</label><input name="ec_nic" placeholder="NIC number" value="<?=htmlspecialchars($_POST['ec_nic']??'')?>"></div>
                    <div class="fg"><label>Phone</label><input name="ec_phone" placeholder="07X XXXXXXX" value="<?=htmlspecialchars($_POST['ec_phone']??'')?>"></div>
                </div>
                <div class="row2">
                    <div class="fg"><label>Relationship</label>
                    <select name="ec_relation" required>
                        <option value="<?= htmlspecialchars($_POST['ec_relation'] ?? '') ?>">Select Relationship</option>
                            <option>Parent</option>
                            <option>Spouse</option>
                            <option>Child</option>
                            <option>Sibling</option>
                            <option>Friend</option>
                    </select>
                    </div>
                    <div class="fg"><label>Address</label><input name="ec_address" value="<?=htmlspecialchars($_POST['ec_address']??'')?>"></div>
                </div>
            </div>
        </div>

        <!-- Witness -->
        <div class="card">
            <div class="card-head"><i class="fa fa-eye"></i> Witness Details</div>
            <div class="card-body">
                <div class="row3">
                    <div class="fg"><label>Witness Name</label><input name="w_name" value="<?=htmlspecialchars($_POST['w_name']??'')?>"></div>
                    <div class="fg"><label>Witness NIC</label><input name="w_nic" value="<?=htmlspecialchars($_POST['w_nic']??'')?>"></div>
                    <div class="fg"><label>Phone</label><input name="w_phone" value="<?=htmlspecialchars($_POST['w_phone']??'')?>"></div>
                </div>
                <div class="fg"><label>Witness Address</label><input name="w_address" value="<?=htmlspecialchars($_POST['w_address']??'')?>"></div>
            </div>
        </div>

        <!-- Password -->
        <div class="card">
            <div class="card-head"><i class="fa fa-lock"></i> Set Your Password</div>
            <div class="card-body">
                <div class="row2">
                    <div class="fg"><label>Password *</label><input type="password" name="password" required minlength="6" placeholder="Minimum 6 characters"></div>
                    <div class="fg"><label>Confirm Password *</label><input type="password" name="confirm_password" required placeholder="Repeat your password"></div>
                </div>
            </div>
        </div>
        <div style="width:100%; text-align:center; margin-top:20px;">
            <label class="agree">
                <input type="checkbox" required>
                <span>I register here, after clearly understanding the <b> Terms and Conditions/ Privacy Policy</b> where i consent to Donate my organs & tissues in view of Transplantation following my death ( Brain Death )</span>
            </label>

                <button type="submit" name="register" class="btn-submit"><i class="fa fa-user-plus"></i> Register as Donor</button>
        </div>
    </form>
    <?php endif; ?>

    

    <p style="text-align:center;margin-top:18px;font-size:13px;color:#6b7280;margin-left:100px">
    Already registered? <a href="login.php" style="color:#0f766e;font-weight:600;">Login here</a>
    </p>

</div>


 <script>
        let today = new Date();
        let year = today.getFullYear() - 18;
        let month = String(today.getMonth() + 1).padStart(2, '0');
        let day = String(today.getDate()).padStart(2, '0');
        let maxDate = year + "-" + month + "-" + day;
        document.getElementById("date_of_birth").setAttribute("max", maxDate);
 </script>

</body>
</html>
