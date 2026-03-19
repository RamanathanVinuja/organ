<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

$msg = ""; $msg_type = "";

// Approve — update donors.status
if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    mysqli_query($conn,"UPDATE donors SET status='Approved' WHERE donor_id=$id");
    // Notify donor via notifications table (donor_id, hospital_id, message, status)
    mysqli_query($conn,"INSERT INTO notifications (donor_id,message,status)
        VALUES ($id,'Congratulations! Your donor registration has been APPROVED by Admin. You can now access your dashboard.','Unread')");
    $msg = "Donor approved!"; $msg_type = "success";
}

// Reject
if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    mysqli_query($conn,"UPDATE donors SET status='Rejected' WHERE donor_id=$id");
    mysqli_query($conn,"INSERT INTO notifications (donor_id,message,status)
        VALUES ($id,'Your donor registration was rejected by Admin. Please contact support.','Unread')");
    $msg = "Donor rejected."; $msg_type = "error";
}

// Delete — remove all related rows via FK tables
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Delete child rows first (no ON DELETE CASCADE assumed)
    mysqli_query($conn,"DELETE FROM emergency_contacts WHERE donor_id=$id");
    mysqli_query($conn,"DELETE FROM witness_contacts   WHERE donor_id=$id");
    mysqli_query($conn,"DELETE FROM donor_organs       WHERE donor_id=$id");
    mysqli_query($conn,"DELETE FROM organ_requests     WHERE donor_id=$id");
    mysqli_query($conn,"DELETE FROM notifications      WHERE donor_id=$id");
    mysqli_query($conn,"DELETE FROM blood_alerts       WHERE donor_id=$id");
    mysqli_query($conn,"DELETE FROM donation_history   WHERE donor_id=$id");
    mysqli_query($conn,"DELETE FROM donors             WHERE donor_id=$id");
    $msg = "Donor and all related data deleted."; $msg_type = "error";
}

$filter = $_GET['filter'] ?? 'All';
$search = trim($_GET['search'] ?? '');
$where  = [];
if ($filter !== 'All') $where[] = "status='".mysqli_real_escape_string($conn,$filter)."'";
if ($search) {
    $s = mysqli_real_escape_string($conn,$search);
    $where[] = "(full_name LIKE '%$s%' OR email LIKE '%$s%' OR city LIKE '%$s%' OR blood_type LIKE '%$s%' OR nic LIKE '%$s%')";
}
$wsql  = $where ? 'WHERE '.implode(' AND ',$where) : '';
$donors = mysqli_query($conn,"SELECT * FROM donors $wsql ORDER BY created_at DESC");
$total  = mysqli_num_rows($donors);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Manage Donors</title>
<?php include 'sidebar.php'; ?>
</head>
<body>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title"><h1>Manage Donors</h1><p>Approve · Reject · Delete donor registrations</p></div>
  </div>
  <div class="page-body">
    <?php if($msg): ?><div class="alert alert-<?=$msg_type?>"><i class="fa fa-<?=$msg_type==='success'?'check-circle':'exclamation-circle'?>"></i> <?=$msg?></div><?php endif; ?>

    <div style="display:flex;gap:10px;margin-bottom:22px;flex-wrap:wrap;align-items:center;">
      <form method="GET" style="display:flex;gap:8px;flex:1;min-width:240px;">
        <input type="hidden" name="filter" value="<?=htmlspecialchars($filter)?>">
        <input class="search-bar" type="text" name="search" value="<?=htmlspecialchars($search)?>" placeholder="Search name, NIC, email, city, blood type…">
        <button type="submit" class="btn btn-primary"><i class="fa fa-magnifying-glass"></i></button>
      </form>
      <div style="display:flex;gap:6px;flex-wrap:wrap;">
        <?php foreach(['All','Pending','Approved','Rejected'] as $f): ?>
        <a href="?filter=<?=$f?>&search=<?=urlencode($search)?>" class="btn <?=$filter===$f?'btn-primary':'btn-view'?>"><?=$f?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="table-card">
      <div class="table-header">
        <div><h3><i class="fa fa-users" style="color:var(--crimson-light)"></i> Donor List</h3><p><?=$total?> donors found</p></div>
      </div>
      <table>
        <thead><tr><th>#</th><th>Name / NIC</th><th>Blood</th><th>City</th><th>Phone</th><th>Organs</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if($total===0): ?>
          <tr><td colspan="9"><div class="empty-state"><i class="fa fa-users-slash"></i><p>No donors found</p></div></td></tr>
        <?php else: $i=1; while($d=mysqli_fetch_assoc($donors)): ?>
          <tr>
            <td><?=$i++?></td>
            <td>
              <strong><?=htmlspecialchars($d['full_name'])?></strong><br>
              <small style="color:var(--text-muted)"><?=htmlspecialchars($d['nic'])?> &bull; <?=htmlspecialchars($d['email'])?></small>
            </td>
            <td><span class="badge badge-active"><?=$d['blood_type']?></span></td>
            <td><?=htmlspecialchars($d['city'])?></td>
            <td><?=htmlspecialchars($d['phone'])?></td>
            <td style="font-size:11px;color:var(--text-muted);max-width:130px"><?=htmlspecialchars($d['organs'])?></td>
            <td>
              <?php $sc=['Pending'=>'badge-pending','Approved'=>'badge-approved','Rejected'=>'badge-rejected'];
              echo '<span class="badge '.($sc[$d['status']]??'badge-pending').'">'.$d['status'].'</span>'; ?>
            </td>
            <td style="font-size:12px"><?=date('d M Y',strtotime($d['created_at']))?></td>
            <td>
              <div style="display:flex;gap:4px;flex-wrap:wrap;">
                <?php if($d['status']==='Pending'): ?>
                  <a href="?approve=<?=$d['donor_id']?>&filter=<?=$filter?>" class="btn btn-approve" onclick="return confirm('Approve <?=htmlspecialchars($d['full_name'])?>?')"><i class="fa fa-check"></i> Approve</a>
                  <a href="?reject=<?=$d['donor_id']?>&filter=<?=$filter?>"  class="btn btn-reject"  onclick="return confirm('Reject?')"><i class="fa fa-times"></i></a>
                <?php elseif($d['status']==='Approved'): ?>
                  <a href="?reject=<?=$d['donor_id']?>&filter=<?=$filter?>"  class="btn btn-reject"  onclick="return confirm('Revoke approval?')"><i class="fa fa-ban"></i> Revoke</a>
                <?php elseif($d['status']==='Rejected'): ?>
                  <a href="?approve=<?=$d['donor_id']?>&filter=<?=$filter?>" class="btn btn-approve" onclick="return confirm('Re-approve?')"><i class="fa fa-rotate-left"></i></a>
                <?php endif; ?>
                <a href="donor_detail.php?id=<?=$d['donor_id']?>" class="btn btn-view"><i class="fa fa-eye"></i></a>
                <a href="?delete=<?=$d['donor_id']?>&filter=<?=$filter?>" class="btn btn-delete" onclick="return confirm('Delete ALL data for this donor permanently?')"><i class="fa fa-trash"></i></a>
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
