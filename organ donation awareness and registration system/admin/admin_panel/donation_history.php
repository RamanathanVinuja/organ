<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

// donation_history: history_id, donor_id, hospital_name, donation_type, organ, donation_date, status

$search = trim($_GET['search'] ?? '');
$filter = $_GET['filter'] ?? 'All';
$where  = [];
if ($filter !== 'All') $where[] = "dh.donation_type='".mysqli_real_escape_string($conn,$filter)."'";
if ($search) {
    $s = mysqli_real_escape_string($conn,$search);
    $where[] = "(d.full_name LIKE '%$s%' OR dh.hospital_name LIKE '%$s%' OR dh.organ LIKE '%$s%')";
}
$wsql = $where ? 'WHERE '.implode(' AND ',$where) : '';

// JOIN donors to get donor details (donor_id FK)
$history = mysqli_query($conn,
    "SELECT dh.*, d.full_name AS donor_name, d.blood_type, d.city
     FROM donation_history dh
     JOIN donors d ON dh.donor_id = d.donor_id
     $wsql
     ORDER BY dh.donation_date DESC");
$total = mysqli_num_rows($history);

// Summary
$stats = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS total,
     SUM(CASE WHEN donation_type='Organ Donation'   THEN 1 ELSE 0 END) AS organs,
     SUM(CASE WHEN donation_type='Blood Donation'   THEN 1 ELSE 0 END) AS blood,
     SUM(CASE WHEN donation_type='Tissues Donation' THEN 1 ELSE 0 END) AS tissues
     FROM donation_history"));
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Donation History</title>
<?php include 'sidebar.php'; ?>
</head>
<body>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title"><h1>Donation History</h1><p>Complete record of all donations — organ, blood, tissue</p></div>
  </div>
  <div class="page-body">
    <div class="stats-grid" style="margin-bottom:24px;">
      <div class="stat-card red">
        <div class="stat-icon"><i class="fa fa-heart"></i></div>
        <div class="stat-value"><?=$stats['total']??0?></div>
        <div class="stat-label">Total Donations</div>
      </div>
      <div class="stat-card blue">
        <div class="stat-icon"><i class="fa fa-heart-pulse"></i></div>
        <div class="stat-value"><?=$stats['organs']??0?></div>
        <div class="stat-label">Organ Donations</div>
      </div>
      <div class="stat-card red">
        <div class="stat-icon"><i class="fa fa-droplet"></i></div>
        <div class="stat-value"><?=$stats['blood']??0?></div>
        <div class="stat-label">Blood Donations</div>
      </div>
      <div class="stat-card orange">
        <div class="stat-icon"><i class="fa fa-dna"></i></div>
        <div class="stat-value"><?=$stats['tissues']??0?></div>
        <div class="stat-label">Tissue Donations</div>
      </div>
    </div>

    <div style="display:flex;gap:10px;margin-bottom:22px;flex-wrap:wrap;align-items:center;">
      <form method="GET" style="display:flex;gap:8px;flex:1;min-width:240px;">
        <input type="hidden" name="filter" value="<?=htmlspecialchars($filter)?>">
        <input class="search-bar" type="text" name="search" value="<?=htmlspecialchars($search)?>" placeholder="Search donor name, hospital, organ…">
        <button type="submit" class="btn btn-primary"><i class="fa fa-magnifying-glass"></i></button>
      </form>
      <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <?php foreach(['All','Organ Donation','Blood Donation','Tissues Donation'] as $f): ?>
        <a href="?filter=<?=urlencode($f)?>&search=<?=urlencode($search)?>" class="btn <?=$filter===$f?'btn-primary':'btn-view'?>" style="font-size:12px"><?=$f?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="table-card">
      <div class="table-header">
        <div><h3><i class="fa fa-clock-rotate-left" style="color:var(--crimson-light)"></i> Donation Records</h3>
          <p><?=$total?> records found</p></div>
      </div>
      <table>
        <thead><tr><th>#</th><th>Donor</th><th>Blood</th><th>City</th><th>Type</th><th>Organ</th><th>Hospital</th><th>Date</th><th>Status</th></tr></thead>
        <tbody>
        <?php if($total===0): ?>
          <tr><td colspan="9"><div class="empty-state"><i class="fa fa-clock-rotate-left"></i><p>No records found</p></div></td></tr>
        <?php else: $i=1; while($d=mysqli_fetch_assoc($history)): ?>
          <tr>
            <td><?=$i++?></td>
            <td><strong><?=htmlspecialchars($d['donor_name'])?></strong></td>
            <td><span class="badge badge-active"><?=$d['blood_type']?></span></td>
            <td style="font-size:12px;color:var(--text-muted)"><?=htmlspecialchars($d['city'])?></td>
            <td>
              <?php $tc=['Organ Donation'=>'badge-rejected','Blood Donation'=>'badge-pending','Tissues Donation'=>'badge-approved'];
              echo '<span class="badge '.($tc[$d['donation_type']]??'badge-pending').'">'.$d['donation_type'].'</span>'; ?>
            </td>
            <td style="font-weight:600"><?=htmlspecialchars($d['organ']??'—')?></td>
            <td style="font-size:12px"><?=htmlspecialchars($d['hospital_name']??'—')?></td>
            <td style="font-size:12px"><?=$d['donation_date']?date('d M Y',strtotime($d['donation_date'])):'—'?></td>
            <td>
              <?php $ss=['Completed'=>'badge-completed','Pending'=>'badge-pending'];
              $st = $d['status']??'Pending';
              echo '<span class="badge '.($ss[$st]??'badge-pending').'">'.$st.'</span>'; ?>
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
