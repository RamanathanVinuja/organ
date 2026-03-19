<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

$msg = ""; $msg_type = "";

// Approve
if (isset($_GET['approve'])) {
    $id  = (int)$_GET['approve'];
    $now = date('Y-m-d H:i:s');
    mysqli_query($conn,"UPDATE organ_requests SET status='Approved', admin_decision_time='$now' WHERE request_id=$id");
    // Notify both donor and hospital
    $req = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM organ_requests WHERE request_id=$id"));
    if ($req) {
        mysqli_query($conn,"INSERT INTO notifications (donor_id,hospital_id,message,status)
            VALUES ({$req['donor_id']},{$req['hospital_id']},'Admin APPROVED the organ request for {$req['organ']}. Operation can now be scheduled.','Unread')");
    }
    $msg = "Request approved! Hospital can now proceed."; $msg_type = "success";
}

// Reject
if (isset($_GET['reject'])) {
    $id  = (int)$_GET['reject'];
    $now = date('Y-m-d H:i:s');
    mysqli_query($conn,"UPDATE organ_requests SET status='Rejected', admin_decision_time='$now' WHERE request_id=$id");
    $req = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM organ_requests WHERE request_id=$id"));
    if ($req) {
        mysqli_query($conn,"INSERT INTO notifications (donor_id,hospital_id,message,status)
            VALUES ({$req['donor_id']},{$req['hospital_id']},'Admin rejected the organ request for {$req['organ']}.','Unread')");
    }
    $msg = "Request rejected."; $msg_type = "error";
}

// Delete
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn,"DELETE FROM operations    WHERE request_id=$id");
    mysqli_query($conn,"DELETE FROM organ_requests WHERE request_id=$id");
    $msg = "Request deleted."; $msg_type = "error";
}

$filter = $_GET['filter'] ?? 'All';
$wsql   = $filter !== 'All' ? "WHERE r.status='".mysqli_real_escape_string($conn,$filter)."'" : '';

// JOIN: organ_requests → donors (donor_id) → hospitals (hospital_id)
$requests = mysqli_query($conn,
    "SELECT
        r.request_id, r.organ, r.patient_name, r.blood_type,
        r.reason, r.status, r.request_date, r.donor_response,
        r.donor_response_time, r.admin_decision_time,
        d.donor_id, d.full_name AS donor_name, d.blood_type AS donor_blood, d.city AS donor_city,
        h.hospital_id, h.hospital_name
     FROM organ_requests r
     JOIN donors    d ON r.donor_id    = d.donor_id
     JOIN hospitals h ON r.hospital_id = h.hospital_id
     $wsql
     ORDER BY r.request_date DESC");
$total = mysqli_num_rows($requests);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Organ Requests</title>
<?php include 'sidebar.php'; ?>
</head>
<body>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title"><h1>Organ Requests</h1><p>Admin must approve before hospital can schedule operation</p></div>
  </div>
  <div class="page-body">
    <?php if($msg): ?><div class="alert alert-<?=$msg_type?>"><i class="fa fa-<?=$msg_type==='success'?'check-circle':'exclamation-circle'?>"></i> <?=$msg?></div><?php endif; ?>

    <div style="display:flex;gap:8px;margin-bottom:22px;flex-wrap:wrap;align-items:center;">
      <?php foreach(['All','Pending','Approved','Rejected'] as $f): ?>
      <a href="?filter=<?=$f?>" class="btn <?=$filter===$f?'btn-primary':'btn-view'?>"><?=$f?></a>
      <?php endforeach; ?>
      <span style="margin-left:auto;color:var(--text-muted);font-size:13px;"><?=$total?> requests</span>
    </div>

    <div class="table-card">
      <div class="table-header">
        <div><h3><i class="fa fa-heart-pulse" style="color:var(--orange)"></i> Organ Request List</h3>
          <p>Only Admin-approved requests can proceed to operation</p></div>
      </div>
      <table>
        <thead>
          <tr><th>#</th><th>Donor</th><th>Hospital</th><th>Organ</th><th>Patient</th><th>Blood Match</th><th>Donor Response</th><th>Status</th><th>Date</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php if($total===0): ?>
          <tr><td colspan="10"><div class="empty-state"><i class="fa fa-file-medical"></i><p>No requests found</p></div></td></tr>
        <?php else: $i=1; while($r=mysqli_fetch_assoc($requests)): ?>
          <tr>
            <td><?=$i++?></td>
            <td>
              <strong><?=htmlspecialchars($r['donor_name'])?></strong><br>
              <small style="color:var(--text-muted)"><?=htmlspecialchars($r['donor_city'])?></small>
            </td>
            <td><?=htmlspecialchars($r['hospital_name'])?></td>
            <td><strong style="color:var(--crimson-light)"><?=htmlspecialchars($r['organ'])?></strong></td>
            <td><?=htmlspecialchars($r['patient_name'])?></td>
            <td>
              <span class="badge badge-active"><?=$r['blood_type']?></span>
              <?php if($r['blood_type']===$r['donor_blood']): ?>
              <span style="font-size:10px;color:var(--green);display:block;margin-top:2px;"><i class="fa fa-check"></i> Blood Match</span>
              <?php else: ?>
              <span style="font-size:10px;color:var(--accent);display:block;margin-top:2px;"><i class="fa fa-warning"></i> Mismatch</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if($r['donor_response']): ?>
              <?php $dc=$r['donor_response']==='Accepted'?'badge-approved':'badge-rejected'; ?>
              <span class="badge <?=$dc?>"><?=$r['donor_response']?></span>
              <?php else: ?>
              <span class="badge badge-pending">Awaiting</span>
              <?php endif; ?>
            </td>
            <td>
              <?php $sc=['Pending'=>'badge-pending','Approved'=>'badge-approved','Rejected'=>'badge-rejected'];
              echo '<span class="badge '.($sc[$r['status']]??'badge-pending').'">'.$r['status'].'</span>'; ?>
            </td>
            <td style="font-size:12px"><?=date('d M Y',strtotime($r['request_date']))?></td>
            <td>
              <div style="display:flex;gap:4px;flex-wrap:wrap;">
                <?php if($r['status']==='Pending'): ?>
                  <a href="?approve=<?=$r['request_id']?>&filter=<?=$filter?>" class="btn btn-approve" onclick="return confirm('Approve this organ request?')"><i class="fa fa-check"></i> Approve</a>
                  <a href="?reject=<?=$r['request_id']?>&filter=<?=$filter?>"  class="btn btn-reject"  onclick="return confirm('Reject?')"><i class="fa fa-times"></i></a>
                <?php elseif($r['status']==='Approved'): ?>
                  <a href="manage_operations.php?from=<?=$r['request_id']?>" class="btn btn-primary" style="font-size:11px"><i class="fa fa-calendar"></i> Schedule Op</a>
                <?php elseif($r['status']==='Rejected'): ?>
                  <a href="?approve=<?=$r['request_id']?>&filter=<?=$filter?>" class="btn btn-approve" onclick="return confirm('Re-approve?')"><i class="fa fa-rotate-left"></i></a>
                <?php endif; ?>
                <a href="?delete=<?=$r['request_id']?>&filter=<?=$filter?>" class="btn btn-delete" onclick="return confirm('Delete permanently?')"><i class="fa fa-trash"></i></a>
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
