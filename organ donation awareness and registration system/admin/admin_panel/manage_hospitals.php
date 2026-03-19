<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

$msg = ""; $msg_type = "";

if (isset($_GET['approve'])) {
    $id = (int)$_GET['approve'];
    mysqli_query($conn,"UPDATE hospitals SET status='Approved' WHERE hospital_id=$id");
    $msg = "Hospital approved!"; $msg_type = "success";
}
if (isset($_GET['reject'])) {
    $id = (int)$_GET['reject'];
    mysqli_query($conn,"UPDATE hospitals SET status='Rejected' WHERE hospital_id=$id");
    $msg = "Hospital rejected."; $msg_type = "error";
}
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    mysqli_query($conn,"DELETE FROM organ_requests    WHERE hospital_id=$id");
    mysqli_query($conn,"DELETE FROM blood_alerts      WHERE hospital_id=$id");
    mysqli_query($conn,"DELETE FROM brain_death_cases WHERE hospital_id=$id");
    mysqli_query($conn,"DELETE FROM notifications     WHERE hospital_id=$id");
    mysqli_query($conn,"DELETE FROM operations        WHERE hospital_id=$id");
    mysqli_query($conn,"DELETE FROM hospitals         WHERE hospital_id=$id");
    $msg = "Hospital deleted."; $msg_type = "error";
}

// Add hospital — hospitals: hospital_name, email, password, phone, address, status, role
if (isset($_POST['add_hospital'])) {
    $name  = mysqli_real_escape_string($conn, trim($_POST['hospital_name']));
    $phone = mysqli_real_escape_string($conn, trim($_POST['phone']));
    $email = mysqli_real_escape_string($conn, trim($_POST['email']));
    $addr  = mysqli_real_escape_string($conn, trim($_POST['address']));
    $role  = mysqli_real_escape_string($conn, trim($_POST['role']));
    $pass  = md5(trim($_POST['password']));   // same md5 as existing hospital login
    $chk   = mysqli_fetch_assoc(mysqli_query($conn,"SELECT hospital_id FROM hospitals WHERE email='$email'"));
    if ($chk) {
        $msg = "Email already registered."; $msg_type = "error";
    } else {
        mysqli_query($conn,"INSERT INTO hospitals (hospital_name,email,password,phone,address,role,status)
            VALUES ('$name','$email','$pass','$phone','$addr','$role','Approved')");
        $msg = "Hospital added & approved!"; $msg_type = "success";
    }
}

$filter = $_GET['filter'] ?? 'All';
$search = trim($_GET['search'] ?? '');
$where  = [];
if ($filter !== 'All') $where[] = "status='".mysqli_real_escape_string($conn,$filter)."'";
if ($search) {
    $s = mysqli_real_escape_string($conn,$search);
    $where[] = "(hospital_name LIKE '%$s%' OR email LIKE '%$s%' OR address LIKE '%$s%' OR phone LIKE '%$s%')";
}
$wsql = $where ? 'WHERE '.implode(' AND ',$where) : '';
$hospitals = mysqli_query($conn,"SELECT * FROM hospitals $wsql ORDER BY created_at DESC");
$total = mysqli_num_rows($hospitals);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Manage Hospitals</title>
<?php include 'sidebar.php'; ?>
</head>
<body>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title"><h1>Manage Hospitals</h1><p>Approve · Reject · Add · Delete hospital accounts</p></div>
    <div class="topbar-actions">
      <button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('show')"><i class="fa fa-plus"></i> Add Hospital</button>
    </div>
  </div>
  <div class="page-body">
    <?php if($msg): ?><div class="alert alert-<?=$msg_type?>"><i class="fa fa-<?=$msg_type==='success'?'check-circle':'exclamation-circle'?>"></i> <?=$msg?></div><?php endif; ?>

    <div style="display:flex;gap:10px;margin-bottom:22px;flex-wrap:wrap;align-items:center;">
      <form method="GET" style="display:flex;gap:8px;flex:1;min-width:240px;">
        <input type="hidden" name="filter" value="<?=htmlspecialchars($filter)?>">
        <input class="search-bar" type="text" name="search" value="<?=htmlspecialchars($search)?>" placeholder="Search hospital name, email, address, phone…">
        <button type="submit" class="btn btn-primary"><i class="fa fa-magnifying-glass"></i></button>
      </form>
      <div style="display:flex;gap:6px;">
        <?php foreach(['All','Pending','Approved','Rejected'] as $f): ?>
        <a href="?filter=<?=$f?>&search=<?=urlencode($search)?>" class="btn <?=$filter===$f?'btn-primary':'btn-view'?>"><?=$f?></a>
        <?php endforeach; ?>
      </div>
    </div>

    <div class="table-card">
      <div class="table-header">
        <div><h3><i class="fa fa-hospital" style="color:var(--blue)"></i> Hospital List</h3><p><?=$total?> hospitals</p></div>
      </div>
      <table>
        <thead><tr><th>#</th><th>Hospital</th><th>Phone</th><th>Role</th><th>Address</th><th>Status</th><th>Registered</th><th>Actions</th></tr></thead>
        <tbody>
        <?php if($total===0): ?>
          <tr><td colspan="8"><div class="empty-state"><i class="fa fa-hospital-slash"></i><p>No hospitals found</p></div></td></tr>
        <?php else: $i=1; while($h=mysqli_fetch_assoc($hospitals)): ?>
          <tr>
            <td><?=$i++?></td>
            <td>
              <strong><?=htmlspecialchars($h['hospital_name'])?></strong><br>
              <small style="color:var(--text-muted)"><?=htmlspecialchars($h['email'])?></small>
            </td>
            <td><?=htmlspecialchars($h['phone'])?></td>
            <td><span style="font-size:12px;color:var(--text-muted)"><?=htmlspecialchars($h['role']??'—')?></span></td>
            <td style="font-size:12px"><?=htmlspecialchars($h['address']??'—')?></td>
            <td>
              <?php $sc=['Pending'=>'badge-pending','Approved'=>'badge-approved','Rejected'=>'badge-rejected'];
              echo '<span class="badge '.($sc[$h['status']]??'badge-pending').'">'.$h['status'].'</span>'; ?>
            </td>
            <td style="font-size:12px"><?=date('d M Y',strtotime($h['created_at']))?></td>
            <td>
              <div style="display:flex;gap:4px;flex-wrap:wrap;">
                <?php if($h['status']==='Pending'): ?>
                  <a href="?approve=<?=$h['hospital_id']?>&filter=<?=$filter?>" class="btn btn-approve" onclick="return confirm('Approve?')"><i class="fa fa-check"></i> Approve</a>
                  <a href="?reject=<?=$h['hospital_id']?>&filter=<?=$filter?>"  class="btn btn-reject"  onclick="return confirm('Reject?')"><i class="fa fa-times"></i></a>
                <?php elseif($h['status']==='Approved'): ?>
                  <a href="?reject=<?=$h['hospital_id']?>&filter=<?=$filter?>" class="btn btn-reject" onclick="return confirm('Revoke access?')"><i class="fa fa-ban"></i> Revoke</a>
                <?php elseif($h['status']==='Rejected'): ?>
                  <a href="?approve=<?=$h['hospital_id']?>&filter=<?=$filter?>" class="btn btn-approve" onclick="return confirm('Re-approve?')"><i class="fa fa-rotate-left"></i></a>
                <?php endif; ?>
                <a href="?delete=<?=$h['hospital_id']?>&filter=<?=$filter?>" class="btn btn-delete" onclick="return confirm('Delete hospital and ALL its data permanently?')"><i class="fa fa-trash"></i></a>
              </div>
            </td>
          </tr>
        <?php endwhile; endif; ?>
        </tbody>
      </table>
    </div>
  </div>
</div>

<div class="modal-overlay" id="addModal">
  <div class="modal">
    <h3><i class="fa fa-plus" style="color:var(--crimson-light)"></i> Add New Hospital</h3>
    <form method="POST">
      <label>Hospital Name</label>
      <input type="text" name="hospital_name" placeholder="e.g. National Hospital Colombo" required>
      <label>Phone (10 digits)</label>
      <input type="text" name="phone" maxlength="10" placeholder="0112345678" required>
      <label>Email</label>
      <input type="email" name="email" placeholder="info@hospital.lk" required>
      <label>Address</label>
      <input type="text" name="address" placeholder="Hospital address" required>
      <label>Role / Type</label>
      <select name="role">
        <option value="Government">Government</option>
        <option value="Private">Private</option>
        <option value="Semi-Government">Semi-Government</option>
        <option value="Teaching Hospital">Teaching Hospital</option>
      </select>
      <label>Login Password</label>
      <input type="password" name="password" placeholder="Min 6 characters" required>
      <div class="modal-actions">
        <button type="button" class="btn btn-reject" onclick="document.getElementById('addModal').classList.remove('show')"><i class="fa fa-times"></i> Cancel</button>
        <button type="submit" name="add_hospital" class="btn btn-primary"><i class="fa fa-plus"></i> Add Hospital</button>
      </div>
    </form>
  </div>
</div>
</body>
</html>
