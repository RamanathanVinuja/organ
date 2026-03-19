<?php
/*
 * donor/reset_password.php
 * 3-step secure password reset:
 *   Step 1 — Verify NIC + Date of Birth
 *   Step 2 — Set new password (only if step 1 passed)
 *   Step 3 — Success screen
 */
include '../db.php';
session_start();

// Clear old reset token on fresh visit (no POST, no step in session)
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !isset($_GET['step'])) {
    unset($_SESSION['reset_donor_id'], $_SESSION['reset_verified']);
}

$error   = '';
$success = '';
$step    = 1;

/* ─────────────── STEP 1: verify NIC + DOB ─────────────── */
if (isset($_POST['verify'])) {
    $nic = mysqli_real_escape_string($conn, trim($_POST['nic']));
    $dob = trim($_POST['dob']);

    if (empty($nic) || empty($dob)) {
        $error = 'Please fill in both fields.';
        $step  = 1;
    } else {
        $q = mysqli_query($conn,
            "SELECT donor_id, full_name, dob FROM donors
             WHERE nic='$nic' AND status != 'Rejected'");
        $donor = mysqli_fetch_assoc($q);

        if (!$donor) {
            $error = 'No registered donor found with that NIC.';
            $step  = 1;
        } elseif (empty($donor['dob'])) {
            // DOB not stored — security fallback
            $error = 'Date of birth not on record. Please contact admin.';
            $step  = 1;
        } elseif ($donor['dob'] !== $dob) {
            $error = 'Date of birth does not match our records.';
            $step  = 1;
        } else {
            // Verification passed — store in session token
            $_SESSION['reset_donor_id'] = $donor['donor_id'];
            $_SESSION['reset_name']     = $donor['full_name'];
            $_SESSION['reset_verified'] = true;
            $step = 2;
        }
    }
}

/* ─────────────── STEP 2: set new password ─────────────── */
if (isset($_POST['change'])) {
    if (empty($_SESSION['reset_verified']) || empty($_SESSION['reset_donor_id'])) {
        $error = 'Session expired. Please start again.';
        $step  = 1;
        unset($_SESSION['reset_donor_id'], $_SESSION['reset_verified']);
    } else {
        $new  = trim($_POST['new_password']);
        $conf = trim($_POST['confirm_password']);
        $rid  = (int)$_SESSION['reset_donor_id'];

        if (strlen($new) < 6) {
            $error = 'Password must be at least 6 characters.';
            $step  = 2;
        } elseif ($new !== $conf) {
            $error = 'Passwords do not match.';
            $step  = 2;
        } else {
            $hash = password_hash($new, PASSWORD_BCRYPT);
            mysqli_query($conn,
                "UPDATE donors SET password='$hash' WHERE donor_id=$rid");
            // Clear session token
            unset($_SESSION['reset_donor_id'], $_SESSION['reset_verified']);
            $step = 3;
        }
    }
}

/* Keep step alive across form re-render after error */
if ($step === 1 && !empty($_SESSION['reset_verified'])) $step = 2;
if ($step === 2 && empty($_SESSION['reset_verified']))  $step = 1;

$resetName = htmlspecialchars($_SESSION['reset_name'] ?? '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Reset Password — Organ Donation System</title>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
*{margin:0;padding:0;box-sizing:border-box;font-family:'Poppins',sans-serif;}

body{
    min-height:100vh;
    display:flex;
    align-items:center;
    justify-content:center;
    padding:20px;
    background:linear-gradient(rgba(8,51,68,0.88),rgba(15,118,110,0.82)),url('../image/ab.jpeg');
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

/* brand */
.brand{text-align:center;margin-bottom:28px;}
.brand-ico{
    width:64px;height:64px;
    background:linear-gradient(135deg,#0f766e,#14b8a6);
    border-radius:16px;
    display:inline-flex;align-items:center;justify-content:center;
    font-size:26px;margin-bottom:14px;
    box-shadow:0 8px 20px rgba(15,118,110,0.3);
}
.brand-ico.step2-ico{background:linear-gradient(135deg,#1d4ed8,#3b82f6);box-shadow:0 8px 20px rgba(29,78,216,0.3);}
.brand-ico.step3-ico{background:linear-gradient(135deg,#16a34a,#22c55e);box-shadow:0 8px 20px rgba(22,163,74,0.3);}
.brand h1{font-size:22px;font-weight:700;color:#083344;}
.brand p{font-size:12px;color:#6b7280;margin-top:3px;}

/* steps indicator */
.steps{
    display:flex;align-items:center;justify-content:center;
    gap:0;margin-bottom:26px;
}
.step-dot{
    width:28px;height:28px;border-radius:50%;
    display:flex;align-items:center;justify-content:center;
    font-size:12px;font-weight:700;
    border:2px solid #e5e7eb;
    color:#9ca3af;background:#fff;
    transition:.2s;
    position:relative;z-index:1;
}
.step-dot.active{border-color:#0f766e;background:#0f766e;color:#fff;}
.step-dot.done{border-color:#0f766e;background:#f0fdf4;color:#0f766e;}
.step-line{flex:1;height:2px;background:#e5e7eb;max-width:40px;}
.step-line.done{background:#0f766e;}
.step-label{text-align:center;font-size:10px;color:#9ca3af;margin-top:3px;}
.step-labels{display:flex;justify-content:space-around;margin-bottom:20px;padding:0 10px;}
.step-lbl{font-size:10px;color:#9ca3af;text-align:center;flex:1;}
.step-lbl.active{color:#0f766e;font-weight:600;}
.step-lbl.done{color:#16a34a;}

/* alert */
.err{
    background:#fee2e2;border:1px solid #fecaca;border-radius:8px;
    padding:11px 14px;color:#991b1b;font-size:13px;
    margin-bottom:16px;display:flex;align-items:center;gap:8px;
}
.info-box{
    background:#f0fdf4;border:1px solid #a7f3d0;border-radius:8px;
    padding:11px 14px;color:#065f46;font-size:13px;
    margin-bottom:18px;display:flex;align-items:center;gap:8px;
}

/* form */
.fg{margin-bottom:16px;}
.fg label{display:block;font-size:12px;font-weight:600;color:#374151;margin-bottom:6px;}
.fg .hint{font-size:11px;color:#9ca3af;margin-top:5px;}
.inp-wrap{position:relative;}
.inp-wrap i.field-icon{
    position:absolute;left:13px;top:50%;
    transform:translateY(-50%);
    color:#9ca3af;font-size:15px;
}
.inp-wrap .toggle-pw{
    position:absolute;right:13px;top:50%;
    transform:translateY(-50%);
    color:#9ca3af;font-size:14px;
    cursor:pointer;background:none;border:none;padding:0;
}
.fg input{
    width:100%;padding:12px 13px 12px 40px;
    background:#f9fafb;border:1.5px solid #e5e7eb;
    border-radius:9px;color:#083344;font-size:14px;
    font-family:'Poppins',sans-serif;outline:none;transition:border .2s;
}
.fg input[type="date"]{color:#083344;}
.fg input:focus{border-color:#0f766e;background:#fff;box-shadow:0 0 0 3px rgba(15,118,110,0.1);}

/* strength meter */
.strength-wrap{margin-top:6px;}
.strength-bar{height:4px;border-radius:2px;background:#f0f0f0;overflow:hidden;}
.strength-fill{height:100%;border-radius:2px;transition:width .3s,background .3s;width:0%;}
.strength-txt{font-size:11px;margin-top:4px;font-weight:600;}

/* verified badge */
.verified-badge{
    display:inline-flex;align-items:center;gap:6px;
    background:#f0fdf4;border:1px solid #a7f3d0;
    border-radius:8px;padding:8px 14px;
    font-size:13px;color:#065f46;font-weight:600;
    margin-bottom:18px;width:100%;
}

/* buttons */
.btn-main{
    width:100%;padding:13px;border:none;border-radius:9px;
    color:#fff;font-size:14px;font-weight:700;
    font-family:'Poppins',sans-serif;cursor:pointer;transition:.2s;margin-top:4px;
    display:flex;align-items:center;justify-content:center;gap:8px;
}
.btn-teal{background:#0f766e;box-shadow:0 4px 14px rgba(15,118,110,0.3);}
.btn-teal:hover{background:#0d6960;transform:translateY(-2px);box-shadow:0 8px 20px rgba(15,118,110,0.4);}
.btn-blue{background:#1d4ed8;box-shadow:0 4px 14px rgba(29,78,216,0.3);}
.btn-blue:hover{background:#1e40af;transform:translateY(-2px);}
.btn-green{background:#16a34a;box-shadow:0 4px 14px rgba(22,163,74,0.3);}
.btn-green:hover{background:#15803d;transform:translateY(-2px);}

/* success */
.success-ico{
    width:72px;height:72px;border-radius:50%;
    background:linear-gradient(135deg,#16a34a,#22c55e);
    display:flex;align-items:center;justify-content:center;
    font-size:30px;margin:0 auto 18px;
    box-shadow:0 8px 20px rgba(22,163,74,0.3);
    animation:pop .4s ease;
}
@keyframes pop{from{transform:scale(0.5);opacity:0}to{transform:scale(1);opacity:1}}

/* divider & links */
hr{border:none;border-top:1px solid #f0f0f0;margin:18px 0;}
.links{text-align:center;font-size:13px;color:#6b7280;margin-top:14px;}
.links a{color:#0f766e;text-decoration:none;font-weight:600;}
.links a:hover{text-decoration:underline;}
</style>
</head>
<body>
<div class="card">

<?php if ($step === 3): ?>
<!-- ══════════════ STEP 3: SUCCESS ══════════════ -->
<div style="text-align:center;">
    <div class="success-ico">✓</div>
    <h2 style="font-size:22px;font-weight:700;color:#083344;margin-bottom:8px;">Password Updated!</h2>
    <p style="font-size:13px;color:#6b7280;line-height:1.6;margin-bottom:24px;">
        Your password has been reset successfully using secure bcrypt encryption. You can now log in with your new password.
    </p>
    <a href="login.php" class="btn-main btn-green" style="text-decoration:none;">
        <i class="fa fa-right-to-bracket"></i> Go to Login
    </a>
</div>

<?php elseif ($step === 2): ?>
<!-- ══════════════ STEP 2: NEW PASSWORD ══════════════ -->
<div class="brand">
    <div class="brand-ico step2-ico"><i class="fa fa-lock" style="color:#fff;"></i></div>
    <h1>Set New Password</h1>
    <p>Identity verified — create your new password</p>
</div>

<!-- Steps indicator -->
<div class="steps">
    <div class="step-dot done">✓</div>
    <div class="step-line done"></div>
    <div class="step-dot active">2</div>
    <div class="step-line"></div>
    <div class="step-dot">3</div>
</div>
<div class="step-labels">
    <div class="step-lbl done">Verify</div>
    <div class="step-lbl active">New Password</div>
    <div class="step-lbl">Done</div>
</div>

<?php if ($error): ?>
<div class="err"><i class="fa fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<!-- Verified badge -->
<div class="verified-badge">
    <i class="fa fa-circle-check" style="color:#16a34a;font-size:16px;"></i>
    Identity verified for <strong style="margin-left:3px;"><?= $resetName ?></strong>
</div>

<form method="POST" id="pwForm">
    <div class="fg">
        <label>New Password</label>
        <div class="inp-wrap">
            <i class="fa fa-lock field-icon"></i>
            <input type="password" id="pw1" name="new_password"
                   placeholder="Minimum 6 characters" required minlength="6"
                   oninput="checkStrength(this.value)" style="padding-right:40px;">
            <button type="button" class="toggle-pw" onclick="togglePw('pw1',this)">
                <i class="fa fa-eye"></i>
            </button>
        </div>
        <div class="strength-wrap">
            <div class="strength-bar"><div class="strength-fill" id="sFill"></div></div>
            <div class="strength-txt" id="sTxt" style="color:#9ca3af;">Enter a password</div>
        </div>
    </div>
    <div class="fg">
        <label>Confirm New Password</label>
        <div class="inp-wrap">
            <i class="fa fa-lock field-icon"></i>
            <input type="password" id="pw2" name="confirm_password"
                   placeholder="Repeat your password" required style="padding-right:40px;">
            <button type="button" class="toggle-pw" onclick="togglePw('pw2',this)">
                <i class="fa fa-eye"></i>
            </button>
        </div>
        <div id="matchMsg" style="font-size:11px;margin-top:5px;"></div>
    </div>
    <button type="submit" name="change" class="btn-main btn-blue" id="submitBtn">
        <i class="fa fa-shield-halved"></i> Update Password
    </button>
</form>

<?php else: ?>
<!-- ══════════════ STEP 1: VERIFY ══════════════ -->
<div class="brand">
    <div class="brand-ico"><i class="fa fa-shield-halved" style="color:#fff;"></i></div>
    <h1>Reset Password</h1>
    <p>Verify your identity to continue</p>
</div>

<!-- Steps indicator -->
<div class="steps">
    <div class="step-dot active">1</div>
    <div class="step-line"></div>
    <div class="step-dot">2</div>
    <div class="step-line"></div>
    <div class="step-dot">3</div>
</div>
<div class="step-labels">
    <div class="step-lbl active">Verify</div>
    <div class="step-lbl">New Password</div>
    <div class="step-lbl">Done</div>
</div>

<div class="info-box">
    <i class="fa fa-circle-info"></i>
    Enter your NIC number and date of birth to verify your identity.
</div>

<?php if ($error): ?>
<div class="err"><i class="fa fa-circle-exclamation"></i> <?= htmlspecialchars($error) ?></div>
<?php endif; ?>

<form method="POST">
    <div class="fg">
        <label>NIC / Passport Number</label>
        <div class="inp-wrap">
            <i class="fa fa-id-card field-icon"></i>
            <input type="text" name="nic"
                   placeholder="e.g. 199823401234 or 982340123V"
                   value="<?= htmlspecialchars($_POST['nic'] ?? '') ?>"
                   required autofocus>
        </div>
        <div class="hint">Enter the NIC used during registration.</div>
    </div>
    <div class="fg">
        <label>Date of Birth</label>
        <div class="inp-wrap">
            <i class="fa fa-calendar field-icon"></i>
            <input type="date" name="dob"
                   value="<?= htmlspecialchars($_POST['dob'] ?? '') ?>"
                   required max="<?= date('Y-m-d') ?>">
        </div>
        <div class="hint">Must match the date of birth in your registration.</div>
    </div>
    <button type="submit" name="verify" class="btn-main btn-teal">
        <i class="fa fa-shield-halved"></i> Verify Identity
    </button>
</form>

<hr>
<p class="links">Remembered it? <a href="login.php">Back to Login</a></p>
<p class="links" style="margin-top:8px;"><a href="../homepage.php">← Back to Home</a></p>

<?php endif; ?>
</div><!-- /card -->

<script>
/* ── Password strength meter ── */
function checkStrength(val) {
    const fill = document.getElementById('sFill');
    const txt  = document.getElementById('sTxt');
    if (!fill) return;
    let score = 0;
    if (val.length >= 6)  score++;
    if (val.length >= 10) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    const levels = [
        { pct:'0%',   color:'#e5e7eb', label:'',        clr:'#9ca3af' },
        { pct:'25%',  color:'#dc2626', label:'Weak',     clr:'#dc2626' },
        { pct:'50%',  color:'#d97706', label:'Fair',     clr:'#d97706' },
        { pct:'75%',  color:'#2563eb', label:'Good',     clr:'#2563eb' },
        { pct:'90%',  color:'#16a34a', label:'Strong',   clr:'#16a34a' },
        { pct:'100%', color:'#0f766e', label:'Very strong', clr:'#0f766e' },
    ];
    const l = levels[score] || levels[0];
    fill.style.width      = l.pct;
    fill.style.background = l.color;
    txt.textContent       = l.label;
    txt.style.color       = l.clr;
}

/* ── Match check ── */
document.addEventListener('DOMContentLoaded', function () {
    const p2 = document.getElementById('pw2');
    if (!p2) return;
    p2.addEventListener('input', function () {
        const p1val = document.getElementById('pw1').value;
        const msg   = document.getElementById('matchMsg');
        if (!this.value) { msg.textContent = ''; return; }
        if (this.value === p1val) {
            msg.textContent = '✓ Passwords match';
            msg.style.color = '#16a34a';
        } else {
            msg.textContent = '✗ Passwords do not match';
            msg.style.color = '#dc2626';
        }
    });
});

/* ── Show/hide password ── */
function togglePw(id, btn) {
    const inp = document.getElementById(id);
    const ico = btn.querySelector('i');
    if (inp.type === 'password') {
        inp.type = 'text';
        ico.className = 'fa fa-eye-slash';
    } else {
        inp.type = 'password';
        ico.className = 'fa fa-eye';
    }
}
</script>
</body>
</html>
