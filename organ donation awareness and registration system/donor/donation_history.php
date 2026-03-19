<?php
include '../db.php'; 
session_start();

if (!isset($_SESSION['donor_id'])) 
    { header("Location: login.php"); exit(); }

if ($_SESSION['donor_status']!=='Approved') 
    { header("Location: pending.php"); exit(); }


$did=(int)$_SESSION['donor_id'];

$nc=mysqli_fetch_assoc(mysqli_query($conn,"SELECT COUNT(*) c FROM notifications WHERE donor_id=$did AND status='Unread'"))['c']??0;

$history=mysqli_query($conn,"SELECT * FROM donation_history WHERE donor_id=$did ORDER BY donation_date DESC");

$total=mysqli_num_rows($history);

$page_title="Donation History"; $page_sub="Your complete donation record";
?>



<!DOCTYPE html>
<html lang="en">
    <head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>
    Donation History — Donor Portal
</title>

<?php include 'sidebar.php'; ?>
</head>

<body>

<div class="main-content">
<?php include 'topbar.php'; ?>

<div class="page-body">
<div class="table-card">
    <div class="table-header">
        <h3><i class="fa fa-clock-rotate-left" style="color:#0f766e"></i> Donation History</h3>
        <span style="font-size:13px;color:#6b7280;"><?=$total?> records</span>
    </div>

    <table>
        <thead>
            <tr>
                <th>#</th>
                <th>Hospital</th>
                <th>Donation Type</th>
                <th>Organ/Component</th>
                <th>Date</th>
                <th>Status</th>
            </tr>
        </thead>

        <tbody>

        <?php if($total===0): ?>
        <tr>
            <td colspan="6">
                <div class="empty-state">
                    <i class="fa fa-clock-rotate-left"></i><p>No donation history yet</p>
                </div>
            </td>
        </tr>
        <?php else: $i=1; while($r=mysqli_fetch_assoc($history)): ?>
        <tr>
            <td><?=$i++?></td>
            <td><strong><?=htmlspecialchars($r['hospital_name'])?></strong></td>
            <td><?=$r['donation_type']?></td>
            <td><strong style="color:#0f766e"><?=htmlspecialchars($r['organ'])?></strong></td>
            <td><?=date('d M Y',strtotime($r['donation_date']))?></td>
            <td><span class="badge badge-completed">Completed</span></td>
        </tr>
        <?php endwhile; endif; ?>
        </tbody>
    </table>
</div>
</div>
</div>
</body>
</html>
