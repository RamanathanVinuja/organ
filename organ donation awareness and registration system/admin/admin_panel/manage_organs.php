<?php
session_start();
include '../../db.php';
if (!isset($_SESSION['admin_id'])) { header("Location: admin_login.php"); exit(); }

$msg = ""; $msg_type = "";

// organs table: organ_id, organ_name (VARCHAR 50, UNIQUE)
// donor_organs table: id, donor_id, organ_id  (junction table)

// Add organ
if (isset($_POST['add_organ'])) {
    $name = mysqli_real_escape_string($conn, trim($_POST['organ_name']));
    if ($name) {
        $chk = mysqli_fetch_assoc(mysqli_query($conn,"SELECT organ_id FROM organs WHERE organ_name='$name'"));
        if ($chk) {
            $msg = "Organ '$name' already exists."; $msg_type = "error";
        } else {
            mysqli_query($conn,"INSERT INTO organs (organ_name) VALUES ('$name')");
            $msg = "Organ '$name' added!"; $msg_type = "success";
        }
    }
}

// Delete organ — also remove from donor_organs junction
if (isset($_GET['delete'])) {
    $id   = (int)$_GET['delete'];
    $o    = mysqli_fetch_assoc(mysqli_query($conn,"SELECT organ_name FROM organs WHERE organ_id=$id"));
    mysqli_query($conn,"DELETE FROM donor_organs WHERE organ_id=$id");
    mysqli_query($conn,"DELETE FROM organs        WHERE organ_id=$id");
    $msg = "Organ '{$o['organ_name']}' deleted."; $msg_type = "error";
}

// Rename organ
if (isset($_POST['rename_organ'])) {
    $id      = (int)$_POST['organ_id'];
    $newname = mysqli_real_escape_string($conn, trim($_POST['new_name']));
    mysqli_query($conn,"UPDATE organs SET organ_name='$newname' WHERE organ_id=$id");
    $msg = "Organ renamed to '$newname'."; $msg_type = "success";
}

// Load organs with usage count (JOIN donor_organs)
$organs = mysqli_query($conn,
    "SELECT o.organ_id, o.organ_name,
            COUNT(do2.donor_id) AS donor_count
     FROM organs o
     LEFT JOIN donor_organs do2 ON o.organ_id = do2.organ_id
     GROUP BY o.organ_id, o.organ_name
     ORDER BY o.organ_name");

// Request counts per organ
$req_stats = [];
$rs = mysqli_query($conn,"SELECT organ, COUNT(*) c FROM organ_requests GROUP BY organ ORDER BY c DESC");
while($row=mysqli_fetch_assoc($rs)) $req_stats[$row['organ']] = $row['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><title>Organ Management</title>
<?php include 'sidebar.php'; ?>
<style>
.organ-grid{display:grid;grid-template-columns:repeat(auto-fill,minmax(250px,1fr));gap:16px;margin-bottom:28px;}
.organ-card{background:var(--surface);border:1px solid rgba(255,255,255,0.06);border-radius:14px;padding:20px;transition:transform .2s;}
.organ-card:hover{transform:translateY(-2px);}
.organ-icon{font-size:30px;margin-bottom:10px;}
.organ-card h4{font-size:16px;font-weight:700;color:var(--white);}
.organ-meta{font-size:12px;color:var(--text-muted);margin-top:4px;}
.organ-actions{display:flex;gap:6px;margin-top:14px;}
</style>
</head>
<body>
<div class="main-content">
  <div class="topbar">
    <div class="topbar-title"><h1>Organ Management</h1><p>Add, rename, or remove organ types — used across donor registration & requests</p></div>
    <button class="btn btn-primary" onclick="document.getElementById('addModal').classList.add('show')"><i class="fa fa-plus"></i> Add Organ</button>
  </div>
  <div class="page-body">
    <?php if($msg): ?><div class="alert alert-<?=$msg_type?>"><i class="fa fa-<?=$msg_type==='success'?'check-circle':'exclamation-circle'?>"></i> <?=$msg?></div><?php endif; ?>

    <?php if(!empty($req_stats)): ?>
    <div class="table-card" style="margin-bottom:24px;">
      <div class="table-header"><div><h3><i class="fa fa-chart-bar" style="color:var(--orange)"></i> Most Requested Organs</h3><p>From hospital organ requests</p></div></div>
      <div style="padding:16px 22px;display:flex;gap:12px;flex-wrap:wrap;">
        <?php foreach(array_slice($req_stats,0,6,true) as $organ=>$count): ?>
        <div style="background:rgba(255,255,255,0.04);border-radius:10px;padding:12px 18px;text-align:center;">
          <div style="font-size:22px;font-weight:800;color:var(--crimson-light)"><?=$count?></div>
          <div style="font-size:11px;color:var(--text-muted);margin-top:2px"><?=htmlspecialchars($organ)?></div>
        </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <div class="organ-grid">
    <?php
    $icons = ['Heart'=>'❤️','Kidney'=>'🫘','Liver'=>'🫁','Lung'=>'🫁','Pancreas'=>'🔬',
              'Intestine'=>'🩺','Cornea'=>'👁️','Eye'=>'👁️','Bone Marrow'=>'🦴','Skin'=>'🩹',
              'Bone'=>'🦴','Heart Valve'=>'❤️'];
    while($o=mysqli_fetch_assoc($organs)):
      $icon = $icons[$o['organ_name']] ?? '🫀';
      $req_count = $req_stats[$o['organ_name']] ?? 0;
    ?>
    <div class="organ-card">
      <div class="organ-icon"><?=$icon?></div>
      <h4><?=htmlspecialchars($o['organ_name'])?></h4>
      <div class="organ-meta">
        <span><i class="fa fa-users"></i> <?=$o['donor_count']?> donors registered</span> &bull;
        <span><i class="fa fa-file-medical"></i> <?=$req_count?> requests</span>
      </div>
      <div class="organ-actions">
        <button class="btn btn-view" onclick="openRename(<?=$o['organ_id']?>,'<?=htmlspecialchars($o['organ_name'])?>')">
          <i class="fa fa-pen"></i> Rename
        </button>
        <?php if($o['donor_count']==0 && $req_count==0): ?>
        <a href="?delete=<?=$o['organ_id']?>" class="btn btn-delete" onclick="return confirm('Delete <?=htmlspecialchars($o['organ_name'])?>?')"><i class="fa fa-trash"></i></a>
        <?php else: ?>
        <span class="btn" style="background:rgba(255,255,255,0.04);color:var(--text-muted);cursor:default;font-size:11px"><i class="fa fa-lock"></i> In use</span>
        <?php endif; ?>
      </div>
    </div>
    <?php endwhile; ?>
    </div>
  </div>
</div>

<!-- Add Modal -->
<div class="modal-overlay" id="addModal">
  <div class="modal">
    <h3><i class="fa fa-plus" style="color:var(--crimson-light)"></i> Add New Organ Type</h3>
    <form method="POST">
      <label>Organ Name</label>
      <input type="text" name="organ_name" placeholder="e.g. Spleen" required>
      <div class="modal-actions">
        <button type="button" class="btn btn-reject" onclick="document.getElementById('addModal').classList.remove('show')"><i class="fa fa-times"></i> Cancel</button>
        <button type="submit" name="add_organ" class="btn btn-primary"><i class="fa fa-plus"></i> Add</button>
      </div>
    </form>
  </div>
</div>

<!-- Rename Modal -->
<div class="modal-overlay" id="renameModal">
  <div class="modal">
    <h3><i class="fa fa-pen" style="color:var(--blue)"></i> Rename Organ</h3>
    <form method="POST">
      <input type="hidden" name="organ_id" id="renameId">
      <label>New Name</label>
      <input type="text" name="new_name" id="renameInput" required>
      <div class="modal-actions">
        <button type="button" class="btn btn-reject" onclick="document.getElementById('renameModal').classList.remove('show')"><i class="fa fa-times"></i> Cancel</button>
        <button type="submit" name="rename_organ" class="btn btn-primary"><i class="fa fa-check"></i> Save</button>
      </div>
    </form>
  </div>
</div>
<script>
function openRename(id,name){
  document.getElementById('renameId').value=id;
  document.getElementById('renameInput').value=name;
  document.getElementById('renameModal').classList.add('show');
}
</script>
</body>
</html>
