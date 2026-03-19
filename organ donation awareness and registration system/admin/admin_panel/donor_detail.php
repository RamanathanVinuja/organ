<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

$id = (int)($_GET['id'] ?? 0);
if (!$id) { header("Location: manage_donors.php"); exit(); }

// donors: all 22 columns
$donor = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM donors WHERE donor_id=$id"));
if (!$donor) { header("Location: manage_donors.php"); exit(); }

// emergency_contacts: id, contact_nic, donor_id, contact_name, address, phone, relationship
$emergency = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM emergency_contacts WHERE donor_id=$id"));

// witness_contacts: witness_id, witness_nic, donor_id, witness_name, address, phone
$witness = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM witness_contacts WHERE donor_id=$id"));

// organ_requests JOIN hospitals
$requests = mysqli_query($conn,
    "SELECT r.*, h.hospital_name
     FROM organ_requests r
     JOIN hospitals h ON r.hospital_id = h.hospital_id
     WHERE r.donor_id=$id
     ORDER BY r.request_date DESC");

// donation_history — donor_id FK
$history = mysqli_query($conn,
    "SELECT * FROM donation_history WHERE donor_id=$id ORDER BY donation_date DESC");

// donor_organs JOIN organs
$organs_reg = mysqli_query($conn,
    "SELECT o.organ_name FROM donor_organs do2
     JOIN organs o ON do2.organ_id = o.organ_id
     WHERE do2.donor_id=$id");
$organ_list = [];
while($or=mysqli_fetch_assoc($organs_reg)) $organ_list[] = $or['organ_name'];
// Fallback: donors.organs text field
if (empty($organ_list) && $donor['organs']) {
    $organ_list = array_map('trim', explode(',', $donor['organs']));
}

// notifications for this donor
$notifs = mysqli_query($conn,
    "SELECT * FROM notifications WHERE donor_id=$id ORDER BY created_at DESC LIMIT 5");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Donor Profile</title>
<?php include 'sidebar.php'; ?>
<style>
.detail-grid{display:grid;grid-template-columns:1fr 1fr;gap:18px;margin-bottom:20px;}
.detail-card{background:var(--surface);border:1px solid rgba(255,255,255,0.06);border-radius:14px;padding:22px;}
.detail-card h3{font-size:15px;font-weight:700;color:var(--white);margin-bottom:14px;}
.dr{display:flex;justify-content:space-between;align-items:flex-start;padding:7px 0;border-bottom:1px solid rgba(255,255,255,0.05);}
.dr:last-child{border-bottom:none;}
.dl{font-size:12px;color:var(--text-muted);}
.dv{font-size:13px;color:var(--white);font-weight:500;text-align:right;max-width:55%;}
.donor-header{display:flex;align-items:center;gap:16px;margin-bottom:26px;}
.donor-av{width:68px;height:68px;background:linear-gradient(135deg,var(--crimson),var(--crimson-light));border-radius:18px;display:flex;align-items:center;justify-content:center;font-size:28px;color:white;box-shadow:0 6px 20px rgba(192,57,43,0.4);flex-shrink:0;}
</style>
</head>
<body>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title"><h1>Donor Profile</h1><p>Full donor information, requests & history</p></div>
    <a href="manage_donors.php" class="btn btn-view"><i class="fa fa-arrow-left"></i> Back</a>
  </div>
  <div class="page-body">

    <!-- Header -->
    <div class="donor-header">
      <div class="donor-av"><i class="fa fa-user"></i></div>
      <div>
        <h2 style="font-family:'Playfair Display',serif;font-size:24px;color:var(--white)"><?=htmlspecialchars($donor['full_name'])?></h2>
        <div style="display:flex;gap:8px;margin-top:6px;flex-wrap:wrap;">
          <span class="badge badge-active"><?=$donor['blood_type']?></span>
          <?php $sc=['Pending'=>'badge-pending','Approved'=>'badge-approved','Rejected'=>'badge-rejected'];
          echo '<span class="badge '.($sc[$donor['status']]??'badge-pending').'">'.$donor['status'].'</span>'; ?>
          <span style="font-size:13px;color:var(--text-muted)"><?=htmlspecialchars($donor['email'])?></span>
        </div>
      </div>
    </div>

    <div class="detail-grid">
      <!-- Personal Info -->
      <div class="detail-card">
        <h3><i class="fa fa-id-card" style="color:var(--crimson-light)"></i> Personal Information</h3>
        <?php foreach([
          'NIC'            => $donor['nic'],
          'Date of Birth'  => $donor['dob'] ? date('d M Y',strtotime($donor['dob'])) : '—',
          'Gender'         => $donor['gender'],
          'Marital Status' => $donor['marital_status'],
          'Phone'          => $donor['phone'],
          'City'           => $donor['city'],
          'Province'       => $donor['province'],
          'Address'        => $donor['address'],
          'Registered'     => date('d M Y',strtotime($donor['created_at'])),
        ] as $l=>$v): ?>
        <div class="dr"><span class="dl"><?=$l?></span><span class="dv"><?=htmlspecialchars($v??'—')?></span></div>
        <?php endforeach; ?>
      </div>

      <!-- Donated Organs (from donor_organs JOIN + organs, fallback donors.organs) -->
      <div class="detail-card">
        <h3><i class="fa fa-heart-pulse" style="color:var(--crimson-light)"></i> Registered Organs</h3>
        <?php foreach($organ_list as $o): ?>
        <span style="display:inline-block;background:rgba(192,57,43,0.15);border:1px solid rgba(192,57,43,0.3);border-radius:8px;padding:6px 12px;margin:4px;font-size:13px;color:var(--crimson-light);font-weight:600;">
          <?=htmlspecialchars(trim($o))?>
        </span>
        <?php endforeach; ?>
        <?php if(empty($organ_list)): ?><p style="color:var(--text-muted);font-size:13px">No organs registered</p><?php endif; ?>

        <?php if($donor['account_locked']): ?>
        <div style="margin-top:14px;"><span class="badge badge-rejected"><i class="fa fa-lock"></i> Account Locked</span></div>
        <?php endif; ?>
      </div>
    </div>

    <?php if($emergency || $witness): ?>
    <div class="detail-grid">
      <?php if($emergency): ?>
      <div class="detail-card">
        <h3><i class="fa fa-phone-volume" style="color:var(--orange)"></i> Emergency Contact</h3>
        <?php foreach([
          'Name'          => $emergency['contact_name'],
          'NIC'           => $emergency['contact_nic'],
          'Phone'         => $emergency['phone'],
          'Relationship'  => $emergency['relationship'],
          'Address'       => $emergency['address'],
        ] as $l=>$v): ?>
        <div class="dr"><span class="dl"><?=$l?></span><span class="dv"><?=htmlspecialchars($v??'—')?></span></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
      <?php if($witness): ?>
      <div class="detail-card">
        <h3><i class="fa fa-user-check" style="color:var(--blue)"></i> Witness</h3>
        <?php foreach([
          'Name'    => $witness['witness_name'],
          'NIC'     => $witness['witness_nic'],
          'Phone'   => $witness['phone'],
          'Address' => $witness['address'],
        ] as $l=>$v): ?>
        <div class="dr"><span class="dl"><?=$l?></span><span class="dv"><?=htmlspecialchars($v??'—')?></span></div>
        <?php endforeach; ?>
      </div>
      <?php endif; ?>
    </div>
    <?php endif; ?>

    <!-- Organ Requests -->
    <div class="table-card" style="margin-bottom:18px;">
      <div class="table-header"><h3><i class="fa fa-file-medical" style="color:var(--orange)"></i> Organ Requests</h3></div>
      <table>
        <thead><tr><th>Hospital</th><th>Organ</th><th>Patient</th><th>Blood</th><th>Donor Response</th><th>Status</th><th>Date</th></tr></thead>
        <tbody>
        <?php if(mysqli_num_rows($requests)===0): ?>
          <tr><td colspan="7"><div class="empty-state" style="padding:22px"><i class="fa fa-file-circle-xmark"></i><p>No requests</p></div></td></tr>
        <?php else: while($r=mysqli_fetch_assoc($requests)):
          $sc=['Pending'=>'badge-pending','Approved'=>'badge-approved','Rejected'=>'badge-rejected']; ?>
          <tr>
            <td><?=htmlspecialchars($r['hospital_name'])?></td>
            <td><strong><?=htmlspecialchars($r['organ'])?></strong></td>
            <td><?=htmlspecialchars($r['patient_name'])?></td>
            <td><span class="badge badge-active"><?=$r['blood_type']?></span></td>
            <td><?php if($r['donor_response']): $dc=$r['donor_response']==='Accepted'?'badge-approved':'badge-rejected'; ?>
              <span class="badge <?=$dc?>"><?=$r['donor_response']?></span>
            <?php else: ?><span class="badge badge-pending">Awaiting</span><?php endif; ?></td>
            <td><span class="badge <?=$sc[$r['status']]??'badge-pending'?>"><?=$r['status']?></span></td>
            <td style="font-size:12px"><?=date('d M Y',strtotime($r['request_date']))?></td>
          </tr>
        <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>

    <!-- Donation History -->
    <div class="table-card">
      <div class="table-header"><h3><i class="fa fa-clock-rotate-left" style="color:var(--green)"></i> Donation History</h3></div>
      <table>
        <thead><tr><th>Type</th><th>Organ</th><th>Hospital</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
        <?php if(mysqli_num_rows($history)===0): ?>
          <tr><td colspan="5"><div class="empty-state" style="padding:22px"><i class="fa fa-clock-rotate-left"></i><p>No history</p></div></td></tr>
        <?php else: while($h=mysqli_fetch_assoc($history)): ?>
          <tr>
            <td><?=htmlspecialchars($h['donation_type'])?></td>
            <td style="font-weight:600"><?=htmlspecialchars($h['organ']??'—')?></td>
            <td><?=htmlspecialchars($h['hospital_name']??'—')?></td>
            <td style="font-size:12px"><?=$h['donation_date']?date('d M Y',strtotime($h['donation_date'])):'—'?></td>
            <td><span class="badge <?=$h['status']==='Completed'?'badge-completed':'badge-pending'?>"><?=$h['status']??'Pending'?></span></td>
          </tr>
        <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>
</body>
</html>
