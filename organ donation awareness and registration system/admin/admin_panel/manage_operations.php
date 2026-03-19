<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

$msg = ""; $msg_type = "";

// operations: operation_id, request_id, donor_id, hospital_id, organ, patient_name,
//             operation_date, operation_notes, status, created_at
// (FK → organ_requests.request_id, donors.donor_id, hospitals.hospital_id)

// Schedule + approve operation
if (isset($_POST['schedule_op'])) {
    $req_id   = (int)$_POST['request_id'];
    $op_date  = mysqli_real_escape_string($conn,$_POST['operation_date']);
    $op_notes = mysqli_real_escape_string($conn,trim($_POST['operation_notes']));

    $req = mysqli_fetch_assoc(mysqli_query($conn,
        "SELECT r.*, d.full_name AS donor_name, h.hospital_name
         FROM organ_requests r
         JOIN donors    d ON r.donor_id    = d.donor_id
         JOIN hospitals h ON r.hospital_id = h.hospital_id
         WHERE r.request_id=$req_id"));
    if ($req) {
        $chk = mysqli_fetch_assoc(mysqli_query($conn,"SELECT operation_id FROM operations WHERE request_id=$req_id"));
        if ($chk) {
            mysqli_query($conn,"UPDATE operations SET operation_date='$op_date',operation_notes='$op_notes',status='Approved'
                WHERE request_id=$req_id");
        } else {
            mysqli_query($conn,"INSERT INTO operations
                (request_id,donor_id,hospital_id,organ,patient_name,operation_date,operation_notes,status)
                VALUES ($req_id,{$req['donor_id']},{$req['hospital_id']},
                '{$req['organ']}','{$req['patient_name']}','$op_date','$op_notes','Approved')");
        }
        // Notify donor and hospital
        mysqli_query($conn,"INSERT INTO notifications (donor_id,hospital_id,message,status)
            VALUES ({$req['donor_id']},{$req['hospital_id']},
            'Operation scheduled for {$req['organ']} on $op_date at {$req['hospital_name']}. Please prepare.','Unread')");
        $msg = "Operation scheduled & approved for ".date('d M Y',strtotime($op_date))."!"; $msg_type = "success";
    }
}

// Mark complete → add to donation_history
if (isset($_GET['complete'])) {
    $id = (int)$_GET['complete'];
    $op = mysqli_fetch_assoc(mysqli_query($conn,"SELECT * FROM operations WHERE operation_id=$id"));
    if ($op) {
        mysqli_query($conn,"UPDATE operations SET status='Completed' WHERE operation_id=$id");
        // donation_history: donor_id, hospital_name, donation_type, organ, donation_date, status
        $hname = mysqli_fetch_assoc(mysqli_query($conn,"SELECT hospital_name FROM hospitals WHERE hospital_id={$op['hospital_id']}"))['hospital_name'];
        mysqli_query($conn,"INSERT INTO donation_history (donor_id,hospital_name,donation_type,organ,donation_date,status)
            VALUES ({$op['donor_id']},'".mysqli_real_escape_string($conn,$hname)."','Organ Donation',
            '".mysqli_real_escape_string($conn,$op['organ'])."','".date('Y-m-d')."','Completed')");
        $msg = "Operation completed & added to donation history!"; $msg_type = "success";
    }
}

if (isset($_GET['cancel'])) {
    $id = (int)$_GET['cancel'];
    mysqli_query($conn,"UPDATE operations SET status='Cancelled' WHERE operation_id=$id");
    $msg = "Operation cancelled."; $msg_type = "error";
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn,"DELETE FROM operations WHERE operation_id=$id");
    $msg = "Operation record deleted."; $msg_type = "error";
}

// Approved requests not yet scheduled — JOIN donors + hospitals
$pending_reqs = mysqli_query($conn,
    "SELECT r.request_id, r.organ, r.patient_name, r.blood_type, r.request_date,
            d.full_name AS donor_name, d.city AS donor_city,
            h.hospital_name
     FROM organ_requests r
     JOIN donors    d ON r.donor_id    = d.donor_id
     JOIN hospitals h ON r.hospital_id = h.hospital_id
     WHERE r.status = 'Approved'
       AND r.request_id NOT IN (SELECT request_id FROM operations WHERE status != 'Cancelled')
     ORDER BY r.request_date ASC");

$filter = $_GET['filter'] ?? 'All';
$wsql   = $filter !== 'All' ? "WHERE op.status='".mysqli_real_escape_string($conn,$filter)."'" : '';

// Load operations — JOIN donors + hospitals + organ_requests
$ops = mysqli_query($conn,
    "SELECT op.*,
            d.full_name   AS donor_name,
            h.hospital_name,
            r.reason
     FROM operations op
     JOIN donors       d ON op.donor_id    = d.donor_id
     JOIN hospitals    h ON op.hospital_id = h.hospital_id
     LEFT JOIN organ_requests r ON op.request_id = r.request_id
     $wsql
     ORDER BY op.created_at DESC");
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Operations Management</title>
<?php include 'sidebar.php'; ?>
</head>
<body>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title"><h1>Operations Management</h1>
      <p>Admin schedules & approves transplant operations — only Admin-approved operations can proceed</p></div>
  </div>
  <div class="page-body">
    <?php if($msg): ?><div class="alert alert-<?=$msg_type?>"><i class="fa fa-<?=$msg_type==='success'?'check-circle':'exclamation-circle'?>"></i> <?=$msg?></div><?php endif; ?>

    <!-- Approved requests needing scheduling -->
    <?php $pend_cnt=mysqli_num_rows($pending_reqs); if($pend_cnt>0): ?>
    <div class="table-card" style="margin-bottom:24px;border-color:rgba(255,159,10,0.3);">
      <div class="table-header">
        <div><h3><i class="fa fa-calendar-plus" style="color:var(--orange)"></i> Ready to Schedule (<?=$pend_cnt?>)</h3>
          <p>These requests are approved — schedule their operations now</p></div>
      </div>
      <table>
        <thead><tr><th>Donor</th><th>City</th><th>Hospital</th><th>Organ</th><th>Patient</th><th>Blood</th><th>Approved</th><th>Action</th></tr></thead>
        <tbody>
        <?php while($r=mysqli_fetch_assoc($pending_reqs)): ?>
          <tr>
            <td><strong><?=htmlspecialchars($r['donor_name'])?></strong></td>
            <td style="font-size:12px;color:var(--text-muted)"><?=htmlspecialchars($r['donor_city'])?></td>
            <td><?=htmlspecialchars($r['hospital_name'])?></td>
            <td><strong style="color:var(--crimson-light)"><?=htmlspecialchars($r['organ'])?></strong></td>
            <td><?=htmlspecialchars($r['patient_name'])?></td>
            <td><span class="badge badge-active"><?=$r['blood_type']?></span></td>
            <td style="font-size:12px"><?=date('d M Y',strtotime($r['request_date']))?></td>
            <td>
              <button class="btn btn-primary" onclick="openSchedule(<?=$r['request_id']?>,'<?=htmlspecialchars($r['donor_name'])?>','<?=htmlspecialchars($r['organ'])?>')">
                <i class="fa fa-calendar"></i> Schedule
              </button>
            </td>
          </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>
    <?php endif; ?>

    <!-- Filter -->
    <div style="display:flex;gap:8px;margin-bottom:16px;flex-wrap:wrap;">
      <?php foreach(['All','Scheduled','Approved','Completed','Cancelled'] as $f): ?>
      <a href="?filter=<?=$f?>" class="btn <?=$filter===$f?'btn-primary':'btn-view'?>"><?=$f?></a>
      <?php endforeach; ?>
    </div>

    <div class="table-card">
      <div class="table-header"><div><h3><i class="fa fa-scalpel" style="color:var(--crimson-light)"></i> All Operations</h3></div></div>
      <table>
        <thead><tr><th>#</th><th>Donor</th><th>Hospital</th><th>Organ</th><th>Patient</th><th>Op. Date</th><th>Notes</th><th>Status</th><th>Actions</th></tr></thead>
        <tbody>
        <?php $tot=mysqli_num_rows($ops); if($tot===0): ?>
          <tr><td colspan="9"><div class="empty-state"><i class="fa fa-scalpel"></i><p>No operations found</p></div></td></tr>
        <?php else: $i=1; while($o=mysqli_fetch_assoc($ops)): ?>
          <tr>
            <td><?=$i++?></td>
            <td><?=htmlspecialchars($o['donor_name'])?></td>
            <td><?=htmlspecialchars($o['hospital_name'])?></td>
            <td><strong style="color:var(--crimson-light)"><?=htmlspecialchars($o['organ'])?></strong></td>
            <td><?=htmlspecialchars($o['patient_name'])?></td>
            <td><?=$o['operation_date']?date('d M Y',strtotime($o['operation_date'])):'<span style="color:var(--text-muted)">—</span>'?></td>
            <td style="font-size:11px;color:var(--text-muted);max-width:120px"><?=htmlspecialchars(substr($o['operation_notes']??'',0,60))?></td>
            <td>
              <?php $sc=['Scheduled'=>'badge-pending','Approved'=>'badge-approved','Completed'=>'badge-completed','Cancelled'=>'badge-rejected'];
              echo '<span class="badge '.($sc[$o['status']]??'badge-pending').'">'.$o['status'].'</span>'; ?>
            </td>
            <td>
              <div style="display:flex;gap:4px;flex-wrap:wrap;">
              <?php if(in_array($o['status'],['Scheduled','Approved'])): ?>
                <a href="?complete=<?=$o['operation_id']?>&filter=<?=$filter?>" class="btn btn-approve" onclick="return confirm('Mark complete? This will record in donation history.')"><i class="fa fa-check-double"></i> Complete</a>
                <a href="?cancel=<?=$o['operation_id']?>&filter=<?=$filter?>"  class="btn btn-reject"  onclick="return confirm('Cancel operation?')"><i class="fa fa-ban"></i></a>
              <?php endif; ?>
                <a href="?delete=<?=$o['operation_id']?>&filter=<?=$filter?>" class="btn btn-delete" onclick="return confirm('Delete record?')"><i class="fa fa-trash"></i></a>
              </div>
            </td>
          </tr>
        <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<!-- Schedule Modal -->
<div class="modal-overlay" id="scheduleModal">
  <div class="modal">
    <h3><i class="fa fa-calendar" style="color:var(--orange)"></i> Schedule Operation</h3>
    <p id="scheduleInfo" style="color:var(--text-muted);font-size:13px;margin-bottom:16px;"></p>
    <form method="POST">
      <input type="hidden" name="request_id" id="scheduleReqId">
      <label>Operation Date</label>
      <input type="date" name="operation_date" required min="<?=date('Y-m-d')?>">
      <label>Pre-Op Notes (optional)</label>
      <textarea name="operation_notes" rows="3" placeholder="Special instructions, preparation notes…"></textarea>
      <div class="modal-actions">
        <button type="button" class="btn btn-reject" onclick="document.getElementById('scheduleModal').classList.remove('show')"><i class="fa fa-times"></i> Cancel</button>
        <button type="submit" name="schedule_op" class="btn btn-primary"><i class="fa fa-calendar-check"></i> Schedule & Approve</button>
      </div>
    </form>
  </div>
</div>
<script>
function openSchedule(reqId,donor,organ){
  document.getElementById('scheduleReqId').value=reqId;
  document.getElementById('scheduleInfo').textContent='Donor: '+donor+' | Organ: '+organ;
  document.getElementById('scheduleModal').classList.add('show');
}
</script>
</body>
</html>
