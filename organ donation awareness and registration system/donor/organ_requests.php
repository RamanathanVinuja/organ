 <?php
include '../db.php';
session_start();

if (!isset($_SESSION['donor_id'])) {
    header("Location: login.php");
    exit();
}

if ($_SESSION['donor_status'] !== 'Approved') {
    header("Location: pending.php");
    exit();
}

$did = (int)$_SESSION['donor_id'];
$nc  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) c FROM notifications WHERE donor_id=$did AND status='Unread'"))['c'] ?? 0;
$msg = "";
$msg_type = "";

if (isset($_GET['accept'])) {
    $id = (int)$_GET['accept'];
    $now = date('Y-m-d H:i:s');
    mysqli_query($conn, "UPDATE organ_requests SET donor_response='Accepted',donor_response_time='$now' WHERE request_id=$id AND donor_id=$did");
    $req = mysqli_fetch_assoc(mysqli_query($conn, "SELECT r.*,h.hospital_name FROM organ_requests r JOIN hospitals h ON r.hospital_id=h.hospital_id WHERE r.request_id=$id"));
    if ($req) mysqli_query($conn, "INSERT INTO notifications(donor_id,hospital_id,message,status)VALUES($did,{$req['hospital_id']},'Donor has ACCEPTED the organ request for {$req['organ']}.','Unread')");
    $msg = "Request accepted! Hospital and admin have been notified.";
    $msg_type = "success";
}
if (isset($_GET['decline'])) {
    $id = (int)$_GET['decline'];
    $now = date('Y-m-d H:i:s');
    mysqli_query($conn, "UPDATE organ_requests SET donor_response='Rejected',donor_response_time='$now' WHERE request_id=$id AND donor_id=$did");
    $req = mysqli_fetch_assoc(mysqli_query($conn, "SELECT hospital_id,organ FROM organ_requests WHERE request_id=$id"));
    if ($req) mysqli_query($conn, "INSERT INTO notifications(donor_id,hospital_id,message,status)VALUES($did,{$req['hospital_id']},'Donor has declined the organ request for {$req['organ']}.','Unread')");
    $msg = "Request declined.";
    $msg_type = "error";
}

$filter = $_GET['filter'] ?? 'All';
$wsql = $filter !== 'All' ? "WHERE r.donor_id=$did AND r.status='" . mysqli_real_escape_string($conn, $filter) . "'" : " WHERE r.donor_id=$did";
$reqs = mysqli_query($conn, "SELECT r.*,h.hospital_name FROM organ_requests r JOIN hospitals h ON r.hospital_id=h.hospital_id $wsql ORDER BY r.request_date DESC");
$total = mysqli_num_rows($reqs);
$page_title = "Organ Requests";
$page_sub = "Requests from hospitals for your organs";
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Organ Requests — Donor Portal</title>
    <?php include 'sidebar.php'; ?>
</head>

<body>
    <div class="main-content">
    <?php include 'topbar.php'; ?>
    <div class="page-body">
    <?php if ($msg): ?><div class="alert alert-<?= $msg_type ?>"><i class="fa fa-<?= $msg_type === 'success' ? 'check-circle' : 'exclamation-circle' ?>"></i><?= $msg ?></div><?php endif; ?>

        <div style="display:flex;gap:8px;margin-bottom:20px;flex-wrap:wrap;align-items:center;">
        <?php foreach (['All', 'Pending', 'Approved', 'Rejected'] as $f): ?>
        <a href="?filter=<?= $f ?>" class="btn <?= $filter === $f ? 'btn-primary' : 'btn-outline' ?> btn-sm"><?= $f ?></a>
        <?php endforeach; ?>
        <span style="margin-left:auto;font-size:13px;color:#6b7280;"><?= $total ?> requests</span>
        </div>

            <div class="table-card">
            <div class="table-header">
            <h3><i class="fa fa-file-medical" style="color:#0f766e"></i> Organ Requests</h3>
            </div>
            <table>
                <thead>
                    <tr>
                        <th>#</th>
                        <th>Hospital</th>
                        <th>Organ</th>
                        <th>Patient</th>
                        <th>Blood Type</th>
                        <th>Urgency</th>
                        <th>Your Response</th>
                        <th>Admin Decision</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($total === 0): ?>
                    <tr>
                    <td colspan="10">
                    <div class="empty-state"><i class="fa fa-file-medical"></i>
                        <p>No organ requests found</p>
                    </div>
                    </td>
                    </tr>
                     <?php else: $i = 1;
                    while ($r = mysqli_fetch_assoc($reqs)): ?>
                    <tr>
                    <td><?= $i++ ?></td>
                    <td><strong><?= htmlspecialchars($r['hospital_name']) ?></strong></td>
                    <td><strong style="color:#0f766e"><?= htmlspecialchars($r['organ']) ?></strong></td>
                    <td><?= htmlspecialchars($r['patient_name']) ?></td>
                    <td><span class="badge badge-blood"><?= $r['blood_type'] ?></span></td>
                    <td><span class="badge badge-<?= strtolower($r['urgency'] ?? 'normal') ?>"><?= $r['urgency'] ?? 'Normal' ?></span></td>
                    <td>
                    <?php if ($r['donor_response']): ?>
                        <span class="badge badge-<?= $r['donor_response'] === 'Accepted' ? 'accepted' : 'rejected' ?>"><?= $r['donor_response'] ?></span>
                        <?php else: ?><span class="badge badge-normal">Pending</span><?php endif; ?>
                    </td>
                    <td>
                        <?php $sc = ['Pending' => 'badge-pending', 'Approved' => 'badge-approved', 'Rejected' => 'badge-rejected']; ?>
                         <span class="badge <?= $sc[$r['status']] ?? 'badge-pending' ?>"><?= $r['status'] ?></span>
                    </td>
                        <td style="font-size:12px;color:#6b7280;"><?= date('d M Y', strtotime($r['request_date'])) ?></td>
                    <td>
                        <?php if (!$r['donor_response'] && $r['status'] === 'Pending'): ?>
                        <div style="display:flex;gap:4px;">
                         <a href="?accept=<?= $r['request_id'] ?>&filter=<?= $filter ?>" class="btn btn-approve btn-sm" onclick="return confirm('Accept this request?')"><i class="fa fa-check"></i> Accept</a>
                        <a href="?decline=<?= $r['request_id'] ?>&filter=<?= $filter ?>" class="btn btn-reject btn-sm" onclick="return confirm('Decline?')"><i class="fa fa-times"></i>Cancel</a>
                        </div>
                        <?php else: ?><span style="font-size:12px;color:#9ca3af;">—</span><?php endif; ?>
                        </td>
                        </tr>
                        <?php endwhile;
                        endif; ?>
             </tbody>
         </table>
    </div>
    </div>
    </div>
</body>

