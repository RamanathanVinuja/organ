<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

// ── Stats using your exact tables & columns ──────────────────────────────────
$total_donors    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM donors"))['c'];
$pending_donors  = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM donors WHERE status='Pending'"))['c'];
$approved_donors = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM donors WHERE status='Approved'"))['c'];

$total_hospitals   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM hospitals"))['c'];
$pending_hospitals = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM hospitals WHERE status='Pending'"))['c'];

$total_requests   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM organ_requests"))['c'];
$pending_requests = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM organ_requests WHERE status='Pending'"))['c'];

$brain_pending = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM brain_death_cases WHERE status='Pending'"))['c'];
$blood_count   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(DISTINCT hospital_id,blood_type,message) c FROM blood_alerts"))['c'];

// ── Recent pending donors ─────────────────────────────────────────────────────
// donors: donor_id, nic, full_name, blood_type, city, status, created_at
$recent_donors = mysqli_query($conn,
    "SELECT donor_id, full_name, blood_type, city, status, created_at
     FROM donors
     WHERE status='Pending'
     ORDER BY created_at DESC LIMIT 5");

// ── Recent pending hospitals ──────────────────────────────────────────────────
// hospitals: hospital_id, hospital_name, email, phone, address, status, created_at, role
$recent_hospitals = mysqli_query($conn,
    "SELECT hospital_id, hospital_name, phone, address, status, created_at
     FROM hospitals
     WHERE status='Pending'
     ORDER BY created_at DESC LIMIT 5");

// ── Recent pending organ requests (JOIN donors + hospitals) ───────────────────
// organ_requests: request_id, donor_id, hospital_id, patient_name, blood_type, organ, reason, status, request_date
$recent_requests = mysqli_query($conn,
    "SELECT
        r.request_id, r.organ, r.patient_name, r.blood_type, r.status, r.request_date,
        d.full_name  AS donor_name,
        d.blood_type AS donor_blood,
        h.hospital_name
     FROM organ_requests r
     JOIN donors    d ON r.donor_id    = d.donor_id
     JOIN hospitals h ON r.hospital_id = h.hospital_id
     WHERE r.status = 'Pending'
     ORDER BY r.request_date DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Admin Dashboard — Organ Donation</title>
<?php include 'sidebar.php'; ?>
</head>
<body>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title">
      <h1>Dashboard Overview</h1>
      <p>Welcome back, <?= htmlspecialchars($_SESSION['admin_name']) ?></p>
    </div>
    <div class="topbar-actions">
      <?php $total_pending = $pending_donors+$pending_hospitals+$pending_requests+$brain_pending; ?>
      <?php if($total_pending > 0): ?>
      <div class="topbar-badge"><i class="fa fa-bell"></i> <?= $total_pending ?> Pending Actions</div>
      <?php endif; ?>
    </div>
  </div>

  <div class="page-body">
    <!-- Stats -->
    <div class="stats-grid">
      <div class="stat-card red">
        <div class="stat-icon"><i class="fa fa-users"></i></div>
        <div class="stat-value"><?= $total_donors ?></div>
        <div class="stat-label">Total Donors</div>
        <div class="stat-sub"><i class="fa fa-clock"></i> <?= $pending_donors ?> Pending Approval</div>
      </div>
      <div class="stat-card blue">
        <div class="stat-icon"><i class="fa fa-hospital"></i></div>
        <div class="stat-value"><?= $total_hospitals ?></div>
        <div class="stat-label">Registered Hospitals</div>
        <div class="stat-sub"><i class="fa fa-clock"></i> <?= $pending_hospitals ?> Pending Approval</div>
      </div>
      <div class="stat-card orange">
        <div class="stat-icon"><i class="fa fa-file-medical"></i></div>
        <div class="stat-value"><?= $total_requests ?></div>
        <div class="stat-label">Organ Requests</div>
        <div class="stat-sub"><i class="fa fa-clock"></i> <?= $pending_requests ?> Awaiting Decision</div>
      </div>
      <div class="stat-card green">
        <div class="stat-icon"><i class="fa fa-heart-pulse"></i></div>
        <div class="stat-value"><?= $approved_donors ?></div>
        <div class="stat-label">Approved Donors</div>
        <div class="stat-sub"><i class="fa fa-brain"></i> <?= $brain_pending ?> Brain Death Pending</div>
      </div>
    </div>

    <div class="section-grid">
      <!-- Pending Donors -->
      <div class="table-card">
        <div class="table-header">
          <div><h3><i class="fa fa-users" style="color:var(--crimson-light)"></i> Pending Donors</h3><p>Awaiting your approval</p></div>
          <a href="manage_donors.php" class="btn btn-view"><i class="fa fa-arrow-right"></i> View All</a>
        </div>
        <table>
          <thead><tr><th>Name</th><th>Blood</th><th>City</th><th>Action</th></tr></thead>
          <tbody>
          <?php if(mysqli_num_rows($recent_donors)===0): ?>
            <tr><td colspan="4"><div class="empty-state"><i class="fa fa-check-circle"></i><p>All clear!</p></div></td></tr>
          <?php else: while($d=mysqli_fetch_assoc($recent_donors)): ?>
            <tr>
              <td><strong><?= htmlspecialchars($d['full_name']) ?></strong></td>
              <td><span class="badge badge-active"><?= $d['blood_type'] ?></span></td>
              <td><?= htmlspecialchars($d['city']) ?></td>
              <td style="display:flex;gap:5px;">
                <a href="manage_donors.php?approve=<?= $d['donor_id'] ?>" class="btn btn-approve" onclick="return confirm('Approve?')"><i class="fa fa-check"></i></a>
                <a href="manage_donors.php?reject=<?= $d['donor_id'] ?>"  class="btn btn-reject"  onclick="return confirm('Reject?')"><i class="fa fa-times"></i></a>
              </td>
            </tr>
          <?php endwhile; endif; ?>
          </tbody>
        </table>
      </div>

      <!-- Pending Hospitals -->
      <div class="table-card">
        <div class="table-header">
          <div><h3><i class="fa fa-hospital" style="color:var(--blue)"></i> Pending Hospitals</h3><p>Awaiting activation</p></div>
          <a href="manage_hospitals.php" class="btn btn-view"><i class="fa fa-arrow-right"></i> View All</a>
        </div>
        <table>
          <thead><tr><th>Hospital</th><th>Phone</th><th>Action</th></tr></thead>
          <tbody>
          <?php if(mysqli_num_rows($recent_hospitals)===0): ?>
            <tr><td colspan="3"><div class="empty-state"><i class="fa fa-check-circle"></i><p>All clear!</p></div></td></tr>
          <?php else: while($h=mysqli_fetch_assoc($recent_hospitals)): ?>
            <tr>
              <td><strong><?= htmlspecialchars($h['hospital_name']) ?></strong></td>
              <td><?= htmlspecialchars($h['phone']) ?></td>
              <td style="display:flex;gap:5px;">
                <a href="manage_hospitals.php?approve=<?= $h['hospital_id'] ?>" class="btn btn-approve" onclick="return confirm('Approve?')"><i class="fa fa-check"></i></a>
                <a href="manage_hospitals.php?reject=<?= $h['hospital_id'] ?>"  class="btn btn-reject"  onclick="return confirm('Reject?')"><i class="fa fa-times"></i></a>
              </td>
            </tr>
          <?php endwhile; endif; ?>
          </tbody>
        </table>
      </div>
    </div>

    <!-- Pending Organ Requests -->
    <div class="table-card">
      <div class="table-header">
        <div><h3><i class="fa fa-heart-pulse" style="color:var(--orange)"></i> Pending Organ Requests</h3>
          <p>Admin approval required before hospital can operate</p></div>
        <a href="organ_requests.php" class="btn btn-view"><i class="fa fa-arrow-right"></i> View All</a>
      </div>
      <table>
        <thead><tr><th>Donor</th><th>Hospital</th><th>Organ</th><th>Patient</th><th>Blood</th><th>Date</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if(mysqli_num_rows($recent_requests)===0): ?>
          <tr><td colspan="7"><div class="empty-state"><i class="fa fa-check-circle"></i><p>No pending requests</p></div></td></tr>
        <?php else: while($r=mysqli_fetch_assoc($recent_requests)): ?>
          <tr>
            <td><?= htmlspecialchars($r['donor_name']) ?></td>
            <td><?= htmlspecialchars($r['hospital_name']) ?></td>
            <td><strong style="color:var(--crimson-light)"><?= htmlspecialchars($r['organ']) ?></strong></td>
            <td><?= htmlspecialchars($r['patient_name']) ?></td>
            <td>
              <span class="badge badge-active"><?= $r['blood_type'] ?></span>
              <?php if($r['blood_type']===$r['donor_blood']): ?>
              <span style="font-size:10px;color:var(--green);margin-left:3px;"><i class="fa fa-check"></i>Match</span>
              <?php endif; ?>
            </td>
            <td><?= date('d M Y',strtotime($r['request_date'])) ?></td>
            <td style="display:flex;gap:5px;">
              <a href="organ_requests.php?approve=<?= $r['request_id'] ?>" class="btn btn-approve" onclick="return confirm('Approve this organ request?')"><i class="fa fa-check"></i> Approve</a>
              <a href="organ_requests.php?reject=<?= $r['request_id'] ?>"  class="btn btn-reject"  onclick="return confirm('Reject?')"><i class="fa fa-times"></i></a>
            </td>
          </tr>
        <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
</body>
</html>
