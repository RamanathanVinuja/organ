<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

$msg = ""; $msg_type = "";

// brain_death_cases: case_id, hospital_id, donor_nic, donor_name, reason, status, created_at
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    mysqli_query($conn,"UPDATE brain_death_cases SET status='Approved' WHERE case_id=$id");
    // Try to notify donor if NIC matches
    $bc = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM brain_death_cases WHERE case_id=$id"));
    if ($bc) {
        $donor = mysqli_fetch_assoc(mysqli_query($conn,"SELECT donor_id FROM donors WHERE nic='".mysqli_real_escape_string($conn,$bc['donor_nic'])."'"));
        if ($donor) {
            mysqli_query($conn,"INSERT INTO notifications (donor_id,message,status)
                VALUES ({$donor['donor_id']},'Brain death case for {$bc['donor_name']} has been APPROVED by Admin.','Unread')");
        }
    }
    $msg = "Brain death case approved."; $msg_type = "success";
}
if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    mysqli_query($conn,"UPDATE brain_death_cases SET status='Rejected' WHERE case_id=$id");
    $msg = "Brain death case rejected."; $msg_type = "error";
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn,"DELETE FROM brain_death_cases WHERE case_id=$id");
    $msg = "Case deleted."; $msg_type = "error";
}

$filter = $_GET['filter'] ?? 'All';
$wsql   = $filter !== 'All' ? "WHERE bc.status='".mysqli_real_escape_string($conn,$filter)."'" : '';

// JOIN hospitals; LEFT JOIN donors ON NIC to get donor details if registered
$cases = mysqli_query($conn,
    "SELECT bc.*,
            h.hospital_name,
            d.donor_id, d.full_name AS registered_name, d.blood_type, d.organs
     FROM brain_death_cases bc
     JOIN hospitals h ON bc.hospital_id = h.hospital_id
     LEFT JOIN donors d ON bc.donor_nic = d.nic
     $wsql
     ORDER BY bc.created_at DESC");
$total = mysqli_num_rows($cases);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Brain Death Cases</title>
<?php include 'sidebar.php'; ?>
</head>
<body>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title"><h1>Brain Death Cases</h1><p>Reported by hospitals — Admin reviews & approves for organ retrieval</p></div>
  </div>
  <div class="page-body">
    <?php if($msg): ?><div class="alert alert-<?=$msg_type?>"><i class="fa fa-<?=$msg_type==='success'?'check-circle':'exclamation-circle'?>"></i> <?=$msg?></div><?php endif; ?>

    <div style="display:flex;gap:8px;margin-bottom:22px;flex-wrap:wrap;">
      <?php foreach(['All','Pending','Approved','Rejected'] as $f): ?>
      <a href="?filter=<?=$f?>" class="btn <?=$filter===$f?'btn-primary':'btn-view'?>"><?=$f?></a>
      <?php endforeach; ?>
      <span style="margin-left:auto;color:var(--text-muted);font-size:13px;"><?=$total?> cases</span>
    </div>

    <div class="table-card">
      <div class="table-header">
        <div><h3><i class="fa fa-brain" style="color:var(--crimson-light)"></i> Brain Death Case Reports</h3>
          <p>LEFT JOIN with donors table — matched cases show registered donor details</p></div>
      </div>
      <table>
        <thead>
          <tr><th>#</th><th>Hospital</th><th>NIC</th><th>Patient Name</th><th>Registered Donor?</th><th>Blood / Organs</th><th>Reason</th><th>Status</th><th>Reported</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if($total===0): ?>
          <tr><td colspan="10"><div class="empty-state"><i class="fa fa-brain"></i><p>No cases found</p></div></td></tr>
        <?php else: $i=1; while($c=mysqli_fetch_assoc($cases)): ?>
          <tr>
            <td><?=$i++?></td>
            <td><?=htmlspecialchars($c['hospital_name'])?></td>
            <td style="font-size:12px;font-weight:600"><?=htmlspecialchars($c['donor_nic'])?></td>
            <td><strong><?=htmlspecialchars($c['donor_name'])?></strong></td>
            <td>
              <?php if($c['donor_id']): ?>
              <span class="badge badge-approved"><i class="fa fa-check"></i> Registered</span>
              <?php else: ?>
              <span class="badge badge-rejected"><i class="fa fa-times"></i> Not Registered</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if($c['blood_type']): ?>
              <span class="badge badge-active"><?=$c['blood_type']?></span><br>
              <small style="font-size:10px;color:var(--text-muted)"><?=htmlspecialchars(substr($c['organs']??'',0,40))?></small>
              <?php else: ?><span style="color:var(--text-muted);font-size:12px">Not in system</span><?php endif; ?>
            </td>
            <td style="font-size:12px;color:var(--text-muted);max-width:160px"><?=htmlspecialchars(substr($c['reason'],0,80))?><?=strlen($c['reason'])>80?'…':''?></td>
            <td>
              <?php $sc=['Pending'=>'badge-pending','Approved'=>'badge-approved','Rejected'=>'badge-rejected'];
              echo '<span class="badge '.($sc[$c['status']]??'badge-pending').'">'.$c['status'].'</span>'; ?>
            </td>
            <td style="font-size:12px"><?=date('d M Y',strtotime($c['created_at']))?></td>
            <td>
              <div style="display:flex;gap:4px;flex-wrap:wrap;">
              <?php if($c['status']==='Pending'): ?>
                <a href="?approve=<?=$c['case_id']?>&filter=<?=$filter?>" class="btn btn-approve" onclick="return confirm('Approve this brain death case?')"><i class="fa fa-check"></i> Approve</a>
                <a href="?reject=<?=$c['case_id']?>&filter=<?=$filter?>"  class="btn btn-reject"  onclick="return confirm('Reject?')"><i class="fa fa-times"></i></a>
              <?php elseif($c['status']==='Rejected'): ?>
                <a href="?approve=<?=$c['case_id']?>&filter=<?=$filter?>" class="btn btn-approve" onclick="return confirm('Re-approve?')"><i class="fa fa-rotate-left"></i></a>
              <?php endif; ?>
                <a href="?delete=<?=$c['case_id']?>&filter=<?=$filter?>" class="btn btn-delete" onclick="return confirm('Delete this case?')"><i class="fa fa-trash"></i></a>
              </div>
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
