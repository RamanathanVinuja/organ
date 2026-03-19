<?php
session_start();
include '../../db.php';

if (isset($_SESSION['admin_id'])) {
    header("Location: admin_dashboard.php");
    exit();
}

$error = "";

if (isset($_POST['login'])) {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);

    if (empty($username) || empty($password)) {
        $error = "All fields are required.";
    } else {
        $result = mysqli_query($conn, "SELECT * FROM admins WHERE username='$username'");
        $admin = mysqli_fetch_assoc($result);

        if ($admin && password_verify($password, $admin['password'])) {
            $_SESSION['admin_id'] = $admin['admin_id'];
            $_SESSION['admin_name'] = $admin['username'];
            header("Location: admin_dashboard.php");
            exit();
        } else {
            $error = "Invalid username or password.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Admin Login — Organ Donation System</title>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700;900&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
:root {
  --crimson: #C0392B;
  --crimson-dark: #922B21;
  --crimson-light: #E74C3C;
  --cream: #FDF6EC;
  --charcoal: #1C1C1E;
  --slate: #3A3A3C;
  --muted: #8E8E93;
  --white: #FFFFFF;
  --shadow: 0 25px 60px rgba(192,57,43,0.15);
}

* { margin: 0; padding: 0; box-sizing: border-box; }

body {
  font-family: 'DM Sans', sans-serif;
  min-height: 100vh;
  background: var(--charcoal);
  display: flex;
  align-items: center;
  justify-content: center;
  overflow: hidden;
  position: relative;
}

/* animated bg orbs */
body::before {
  content: '';
  position: fixed;
  width: 600px; height: 600px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(192,57,43,0.25) 0%, transparent 70%);
  top: -200px; left: -200px;
  animation: float1 8s ease-in-out infinite;
  pointer-events: none;
}
body::after {
  content: '';
  position: fixed;
  width: 400px; height: 400px;
  border-radius: 50%;
  background: radial-gradient(circle, rgba(231,76,60,0.15) 0%, transparent 70%);
  bottom: -100px; right: -100px;
  animation: float2 10s ease-in-out infinite;
  pointer-events: none;
}

@keyframes float1 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(40px,30px)} }
@keyframes float2 { 0%,100%{transform:translate(0,0)} 50%{transform:translate(-30px,-40px)} }

.login-card {
  background: rgba(255,255,255,0.03);
  backdrop-filter: blur(20px);
  border: 1px solid rgba(255,255,255,0.08);
  border-radius: 24px;
  padding: 52px 48px;
  width: 440px;
  position: relative;
  z-index: 10;
  animation: slideUp 0.6s ease forwards;
}

@keyframes slideUp {
  from { opacity: 0; transform: translateY(30px); }
  to   { opacity: 1; transform: translateY(0); }
}

.brand {
  text-align: center;
  margin-bottom: 40px;
}
.brand-icon {
  width: 68px; height: 68px;
  background: linear-gradient(135deg, var(--crimson), var(--crimson-light));
  border-radius: 18px;
  display: inline-flex;
  align-items: center;
  justify-content: center;
  font-size: 28px;
  color: white;
  margin-bottom: 16px;
  box-shadow: 0 8px 24px rgba(192,57,43,0.4);
}
.brand h1 {
  font-family: 'Playfair Display', serif;
  font-size: 26px;
  color: var(--white);
  letter-spacing: -0.5px;
}
.brand p {
  font-size: 13px;
  color: var(--muted);
  margin-top: 4px;
  letter-spacing: 2px;
  text-transform: uppercase;
}

.error-box {
  background: rgba(192,57,43,0.15);
  border: 1px solid rgba(192,57,43,0.4);
  border-radius: 10px;
  padding: 12px 16px;
  color: #FF6B6B;
  font-size: 13.5px;
  margin-bottom: 20px;
  display: flex;
  align-items: center;
  gap: 8px;
}

.form-group {
  margin-bottom: 20px;
}
.form-group label {
  display: block;
  font-size: 12px;
  font-weight: 600;
  color: var(--muted);
  text-transform: uppercase;
  letter-spacing: 1.5px;
  margin-bottom: 8px;
}
.input-wrap {
  position: relative;
}
.input-wrap i {
  position: absolute;
  left: 14px;
  top: 50%;
  transform: translateY(-50%);
  color: var(--muted);
  font-size: 15px;
}
.form-group input {
  width: 100%;
  padding: 14px 14px 14px 42px;
  background: rgba(255,255,255,0.06);
  border: 1px solid rgba(255,255,255,0.1);
  border-radius: 12px;
  color: var(--white);
  font-size: 15px;
  font-family: 'DM Sans', sans-serif;
  transition: all 0.2s;
  outline: none;
}
.form-group input:focus {
  border-color: var(--crimson-light);
  background: rgba(255,255,255,0.09);
  box-shadow: 0 0 0 3px rgba(231,76,60,0.15);
}
.form-group input::placeholder { color: rgba(255,255,255,0.25); }

.login-btn {
  width: 100%;
  padding: 15px;
  background: linear-gradient(135deg, var(--crimson), var(--crimson-light));
  border: none;
  border-radius: 12px;
  color: white;
  font-size: 15px;
  font-weight: 600;
  font-family: 'DM Sans', sans-serif;
  letter-spacing: 0.5px;
  cursor: pointer;
  transition: all 0.2s;
  box-shadow: 0 6px 20px rgba(192,57,43,0.4);
  margin-top: 8px;
}
.login-btn:hover {
  transform: translateY(-2px);
  box-shadow: 0 10px 28px rgba(192,57,43,0.5);
}
.login-btn:active { transform: translateY(0); }

.footer-note {
  text-align: center;
  margin-top: 28px;
  font-size: 12px;
  color: rgba(255,255,255,0.25);
}
</style>
</head>
<body>
<div class="login-card">
  <div class="brand">
    <div class="brand-icon"><i class="fa fa-shield-heart"></i></div>
    <h1>Admin Portal</h1>
    <p>Organ Donation Management</p>
  </div>

  <?php if ($error): ?>
  <div class="error-box"><i class="fa fa-circle-exclamation"></i><?php echo $error; ?></div>
  <?php endif; ?>

  <form method="POST">
    <div class="form-group">
      <label>Username</label>
      <div class="input-wrap">
        <i class="fa fa-user"></i>
        <input type="text" name="username" placeholder="Enter admin username" required>
      </div>
    </div>
    <div class="form-group">
      <label>Password</label>
      <div class="input-wrap">
        <i class="fa fa-lock"></i>
        <input type="password" name="password" placeholder="Enter password" required>
      </div>
    </div>
    <button class="login-btn" name="login" type="submit">
      <i class="fa fa-right-to-bracket"></i> Sign In to Admin Panel
    </button>
  </form>

  <div class="footer-note">Restricted access — Authorized personnel only</div>
</div>
</body>
</html>
