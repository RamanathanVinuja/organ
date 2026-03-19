<?php
require_once '../config/db.php';
require_once '../config/session.php';
requireLogin('donor');

if ($_SESSION['donor_status'] === 'approved') { header("Location: dashboard.php"); exit(); }

$stmt = $pdo->prepare("SELECT status, rejection_reason FROM donors WHERE donor_id=?");
$stmt->execute([$_SESSION['user_id']]);
$donor = $stmt->fetch();

$pageTitle = "Registration Status";
$depth = '../';
include '../includes/header.php';
?>
<div style="min-height:100vh; background:#f0f2f5; display:flex; align-items:center; justify-content:center; padding:20px;">
  <div class="status-box">
    <?php if ($donor['status'] === 'pending'): ?>
      <div class="status-icon">⏳</div>
      <h3 style="color:#f39c12; font-weight:700; margin-bottom:10px;">Pending Approval</h3>
      <p class="text-muted">Your registration is under review. Please wait for admin approval.<br>You will be able to access your dashboard once approved.</p>
      <div class="alert alert-warning mt-4" style="font-size:14px;">
        <i class="fas fa-info-circle"></i> <strong>Pending for Admin Approval</strong><br>
        Our team will review your application shortly.
      </div>
    <?php elseif ($donor['status'] === 'rejected'): ?>
      <div class="status-icon">❌</div>
      <h3 style="color:#c0392b; font-weight:700; margin-bottom:10px;">Registration Rejected</h3>
      <p class="text-muted">We're sorry, your registration has been rejected by the admin.</p>
      <?php if ($donor['rejection_reason']): ?>
      <div class="alert alert-danger mt-3" style="font-size:14px;">
        <strong>Reason:</strong> <?= htmlspecialchars($donor['rejection_reason']) ?>
      </div>
      <?php endif; ?>
      <p style="font-size:13px; color:#888; margin-top:12px;">Admin Reject: Your Registration</p>
    <?php endif; ?>
    <a href="logout.php" class="btn btn-outline-danger mt-3" style="font-size:14px;">Logout</a>
  </div>
</div>
<?php include '../includes/footer.php'; ?>
