<?php
include '../db.php';
session_start();

if (!isset($_SESSION['donor_id']))            { header("Location: login.php");  exit(); }
if ($_SESSION['donor_status'] !== 'Approved') { header("Location: pending.php"); exit(); }

$did = (int)$_SESSION['donor_id'];

/* sidebar counts */
$sql1    = "SELECT COUNT(*) AS c FROM notifications WHERE donor_id='$did' AND status='Unread'";
$result1 = mysqli_query($conn, $sql1);
$nc      = mysqli_fetch_assoc($result1)['c'];

$sql2    = "SELECT COUNT(*) AS c FROM organ_requests WHERE donor_id='$did' AND donor_response IS NULL AND status='Pending'";
$result2 = mysqli_query($conn, $sql2);
$pr      = mysqli_fetch_assoc($result2)['c'];

$nm = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) AS c FROM messages WHERE to_type='donor' AND to_id='$did' AND is_read=0"))['c'] ?? 0;

/* ── All tracking entries linked to this donor ──────────────────
   Join: organ_tracking → operations → donors
   Also bring hospital name and operation date                  */
$tracks = mysqli_query($conn,
    "SELECT
        ot.*,
        op.operation_id,
        op.operation_date,
        op.operation_time,
        op.surgeon,
        op.operation_room,
        op.status        AS op_status,
        h.hospital_name  AS dest_hospital,
        h.address        AS dest_address
     FROM organ_tracking ot
     JOIN operations  op ON ot.operation_id = op.operation_id
     JOIN hospitals   h  ON op.hospital_id  = h.hospital_id
     WHERE op.donor_id = $did
     ORDER BY ot.last_updated DESC");

/* ── Count active (non-Completed) tracks ─────────────────────── */
$active_count = mysqli_fetch_assoc(mysqli_query($conn,
    "SELECT COUNT(*) c FROM organ_tracking ot
     JOIN operations op ON ot.operation_id = op.operation_id
     WHERE op.donor_id = $did AND ot.current_status != 'Completed'"))['c'] ?? 0;

/* ── Status pipeline definition ─────────────────────────────── */
$pipeline = ['Preparing', 'In Transit', 'Arrived', 'In Surgery', 'Completed'];

$statusColors = [
    'Preparing'  => ['bg' => '#fef3c7', 'text' => '#92400e', 'icon' => 'fa-box-open',       'bar' => '#d97706'],
    'In Transit' => ['bg' => '#dbeafe', 'text' => '#1e40af', 'icon' => 'fa-truck-fast',     'bar' => '#2563eb'],
    'Arrived'    => ['bg' => '#d1fae5', 'text' => '#065f46', 'icon' => 'fa-location-dot',   'bar' => '#0f766e'],
    'In Surgery' => ['bg' => '#fee2e2', 'text' => '#991b1b', 'icon' => 'fa-heart-pulse',    'bar' => '#dc2626'],
    'Completed'  => ['bg' => '#d1fae5', 'text' => '#065f46', 'icon' => 'fa-circle-check',   'bar' => '#16a34a'],
];

$page_title = 'Organ Tracking';
$page_sub   = 'Live status of your donated organs';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Organ Tracking — Donor Portal</title>
<?php include 'sidebar.php'; ?>
<style>
/* ── Banner card ──────────────────────────────────── */
.track-banner {
    border-radius: 14px;
    padding: 22px 24px;
    margin-bottom: 22px;
    display: flex;
    align-items: center;
    gap: 18px;
    flex-wrap: wrap;
    border: 1px solid #e8ecef;
    background: linear-gradient(135deg, #f0fdf4 0%, #fff 100%);
    box-shadow: 0 2px 10px rgba(15,118,110,0.08);
}
.track-banner.has-active {
    background: linear-gradient(135deg, #eff6ff 0%, #f0fdf4 100%);
    border-color: #bfdbfe;
}
.banner-icon {
    width: 56px; height: 56px;
    border-radius: 14px;
    display: flex; align-items: center; justify-content: center;
    font-size: 24px; flex-shrink: 0;
    background: linear-gradient(135deg, #0f766e, #14b8a6);
    color: white;
    box-shadow: 0 4px 12px rgba(15,118,110,0.25);
}
.banner-icon.active { background: linear-gradient(135deg, #1d4ed8, #2563eb); }
.banner-text h2 { font-size: 17px; font-weight: 700; color: #083344; margin-bottom: 3px; }
.banner-text p  { font-size: 13px; color: #6b7280; line-height: 1.5; }
.banner-text strong { color: #0f766e; }

/* ── Track card ───────────────────────────────────── */
.track-card {
    background: #fff;
    border: 1px solid #e8ecef;
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 24px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}
.track-card.active-track {
    border-color: #93c5fd;
    box-shadow: 0 4px 18px rgba(37,99,235,0.10);
}
.track-card.completed-track {
    border-color: #a7f3d0;
    opacity: .92;
}

/* Card top header */
.track-head {
    padding: 16px 22px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
    border-bottom: 1px solid #f0f0f0;
}
.th-organ {
    display: flex;
    align-items: center;
    gap: 12px;
}
.organ-icon-wrap {
    width: 46px; height: 46px;
    border-radius: 12px;
    display: flex; align-items: center; justify-content: center;
    font-size: 22px; flex-shrink: 0;
}
.organ-name {
    font-size: 18px;
    font-weight: 700;
    color: #083344;
    line-height: 1.1;
}
.organ-sub {
    font-size: 12px;
    color: #6b7280;
    margin-top: 2px;
}
.status-pill {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 5px 14px;
    border-radius: 20px;
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 0.3px;
}
.pulse-dot {
    width: 8px; height: 8px;
    border-radius: 50%;
    flex-shrink: 0;
    animation: pulse 2s infinite;
}
@keyframes pulse {
    0%,100% { opacity: 1; transform: scale(1); }
    50%      { opacity: .5; transform: scale(0.8); }
}

/* Progress pipeline */
.pipeline-wrap {
    padding: 20px 22px 8px;
    border-bottom: 1px solid #f5f5f5;
}
.pipeline {
    display: flex;
    align-items: center;
    position: relative;
    overflow-x: auto;
    padding-bottom: 4px;
}
.pipe-step {
    display: flex;
    flex-direction: column;
    align-items: center;
    flex: 1;
    min-width: 70px;
    position: relative;
    z-index: 1;
}
.pipe-circle {
    width: 34px; height: 34px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    font-size: 14px;
    border: 2px solid #e5e7eb;
    background: #fff;
    color: #9ca3af;
    transition: all .3s;
    position: relative;
    z-index: 2;
}
.pipe-circle.done {
    background: #0f766e;
    border-color: #0f766e;
    color: #fff;
}
.pipe-circle.current {
    background: #2563eb;
    border-color: #2563eb;
    color: #fff;
    box-shadow: 0 0 0 5px rgba(37,99,235,0.15);
}
.pipe-circle.completed-all {
    background: #16a34a;
    border-color: #16a34a;
    color: #fff;
}
.pipe-label {
    font-size: 10px;
    font-weight: 600;
    color: #9ca3af;
    margin-top: 6px;
    text-align: center;
    white-space: nowrap;
}
.pipe-label.done    { color: #0f766e; }
.pipe-label.current { color: #2563eb; font-weight: 700; }
.pipe-label.comp    { color: #16a34a; }
/* Connector line */
.pipe-line {
    flex: 1;
    height: 2px;
    background: #e5e7eb;
    margin-bottom: 26px;
    transition: background .3s;
    min-width: 20px;
    z-index: 0;
}
.pipe-line.done { background: #0f766e; }
.pipe-line.comp { background: #16a34a; }

/* Details grid */
.track-details {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(160px, 1fr));
    gap: 0;
    border-bottom: 1px solid #f5f5f5;
}
.td-item {
    padding: 14px 22px;
    border-right: 1px solid #f5f5f5;
}
.td-item:last-child { border-right: none; }
.td-label {
    font-size: 10px;
    font-weight: 700;
    color: #9ca3af;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 4px;
}
.td-value {
    font-size: 13.5px;
    font-weight: 600;
    color: #083344;
    line-height: 1.3;
}
.td-value.temp-ok   { color: #0f766e; }
.td-value.temp-warn { color: #d97706; }
.td-value.temp-bad  { color: #dc2626; }
.td-value.muted     { color: #6b7280; font-weight: 400; }

/* Timeline / update log */
.update-log {
    padding: 16px 22px;
}
.log-title {
    font-size: 12px;
    font-weight: 700;
    color: #6b7280;
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 12px;
}
.log-timeline {
    position: relative;
    padding-left: 22px;
}
.log-timeline::before {
    content: '';
    position: absolute;
    left: 6px; top: 4px; bottom: 4px;
    width: 2px;
    background: #e5e7eb;
    border-radius: 1px;
}
.log-item {
    position: relative;
    margin-bottom: 14px;
}
.log-item:last-child { margin-bottom: 0; }
.log-dot {
    position: absolute;
    left: -18px; top: 4px;
    width: 12px; height: 12px;
    border-radius: 50%;
    background: #e5e7eb;
    border: 2px solid #fff;
    box-shadow: 0 0 0 1px #e5e7eb;
}
.log-dot.latest {
    background: #2563eb;
    box-shadow: 0 0 0 3px rgba(37,99,235,0.18);
}
.log-dot.done { background: #0f766e; }
.log-dot.completed { background: #16a34a; }
.log-status { font-size: 13px; font-weight: 700; color: #083344; }
.log-location { font-size: 12px; color: #6b7280; margin-top: 2px; }
.log-time   { font-size: 11px; color: #9ca3af; margin-top: 2px; }
.log-note   {
    font-size: 12px; color: #374151;
    background: #f9fafb; border-radius: 6px;
    padding: 6px 10px; margin-top: 6px;
    border-left: 3px solid #e5e7eb;
    line-height: 1.5;
}

/* ── Organ icon mapping ──────────────────────────── */
.organ-heart   { background: linear-gradient(135deg,#fecdd3,#fda4af); color: #be123c; }
.organ-kidney  { background: linear-gradient(135deg,#bbf7d0,#86efac); color: #15803d; }
.organ-liver   { background: linear-gradient(135deg,#fef08a,#fde047); color: #a16207; }
.organ-lungs   { background: linear-gradient(135deg,#bae6fd,#7dd3fc); color: #0369a1; }
.organ-default { background: linear-gradient(135deg,#e0e7ff,#c7d2fe); color: #3730a3; }

/* ── No tracking state ────────────────────────────── */
.no-track {
    background: #fff;
    border: 1px solid #e8ecef;
    border-radius: 14px;
    padding: 56px 24px;
    text-align: center;
    color: #9ca3af;
}
.no-track i { font-size: 48px; opacity: .25; display: block; margin-bottom: 14px; }
.no-track h3 { font-size: 17px; font-weight: 700; color: #374151; margin-bottom: 8px; }
.no-track p  { font-size: 14px; line-height: 1.6; max-width: 380px; margin: 0 auto; }
</style>
</head>
<body>
<div class="main-content">
<?php include 'topbar.php'; ?>
<div class="page-body">

<?php
$track_rows = [];
while ($t = mysqli_fetch_assoc($tracks)) $track_rows[] = $t;
$has_active = $active_count > 0;
?>

<!-- ── Banner ─────────────────────────────────────── -->
<div class="track-banner <?= $has_active ? 'has-active' : '' ?>">
    <div class="banner-icon <?= $has_active ? 'active' : '' ?>">
        <i class="fa fa-location-dot"></i>
    </div>
    <div class="banner-text">
        <?php if (empty($track_rows)): ?>
            <h2>No Organ Tracking Yet</h2>
            <p>When admin creates a tracking entry for your organ donation, you will see live status updates here.</p>
        <?php elseif ($has_active): ?>
            <h2>🔵 <?= $active_count ?> Organ<?= $active_count > 1 ? 's' : '' ?> Currently Being Tracked</h2>
            <p>
                <?php
                // Generate summary sentences for active tracks
                $summaries = [];
                foreach ($track_rows as $t) {
                    if ($t['current_status'] !== 'Completed') {
                        $organ = htmlspecialchars($t['organ_name'] ?? $t['organ'] ?? 'Organ');
                        $dest  = htmlspecialchars($t['dest_hospital']);
                        $st    = $t['current_status'];
                        $summaries[] = "Your <strong>$organ</strong> is currently <strong>$st</strong> → $dest";
                    }
                }
                echo implode('<br>', $summaries);
                ?>
            </p>
        <?php else: ?>
            <h2>✅ All Donations Completed</h2>
            <p>All your organ donations have been successfully completed. Thank you for saving lives.</p>
        <?php endif; ?>
    </div>
</div>

<?php if (empty($track_rows)): ?>
<!-- No tracking -->
<div class="no-track">
    <i class="fa fa-truck-fast"></i>
    <h3>Tracking Not Yet Available</h3>
    <p>
        Once your organ donation is approved and an operation is scheduled,
        the admin will create a tracking entry here so you can follow
        the journey of your organ in real time.
    </p>
</div>

<?php else: ?>

<?php foreach ($track_rows as $t):
    $organ     = $t['organ_name'] ?? 'Organ';
    $status    = $t['current_status'];
    $sc        = $statusColors[$status] ?? $statusColors['Preparing'];
    $isActive  = ($status !== 'Completed');
    $isDone    = ($status === 'Completed');

    // Organ icon class
    $orgLower = strtolower($organ);
    if (str_contains($orgLower,'heart'))        $orgClass = 'organ-heart';
    elseif (str_contains($orgLower,'kidney'))   $orgClass = 'organ-kidney';
    elseif (str_contains($orgLower,'liver'))    $orgClass = 'organ-liver';
    elseif (str_contains($orgLower,'lung'))     $orgClass = 'organ-lungs';
    else                                        $orgClass = 'organ-default';

    // Pipeline: find current step index
    $curIdx = array_search($status, $pipeline);

    // Temperature highlight
    $temp    = $t['temperature'];
    $tempCls = 'muted';
    if ($temp !== null) {
        if ($temp >= 0 && $temp <= 6)       $tempCls = 'temp-ok';
        elseif ($temp > 6 && $temp <= 10)   $tempCls = 'temp-warn';
        else                                 $tempCls = 'temp-bad';
    }

    // Organ icons
    $organEmoji = [
        'heart' => '❤️', 'kidney' => '🫘', 'liver' => '🫀',
        'lung'  => '🫁', 'cornea' => '👁️', 'pancreas' => '🩺',
        'bone'  => '🦴', 'skin'   => '🩹', 'intestine' => '🧬',
    ];
    $emoji = '🫀';
    foreach ($organEmoji as $k => $v) {
        if (str_contains($orgLower, $k)) { $emoji = $v; break; }
    }

    // Fetch update log
    $updates = mysqli_query($conn,
        "SELECT * FROM organ_track_updates
         WHERE track_id = {$t['track_id']}
         ORDER BY updated_at DESC LIMIT 10");
    $update_rows = [];
    while ($u = mysqli_fetch_assoc($updates)) $update_rows[] = $u;
?>

<div class="track-card <?= $isActive ? 'active-track' : 'completed-track' ?>">

    <!-- Header -->
    <div class="track-head">
        <div class="th-organ">
            <div class="organ-icon-wrap <?= $orgClass ?>">
                <span style="font-size:20px;"><?= $emoji ?></span>
            </div>
            <div>
                <div class="organ-name"><?= htmlspecialchars($organ) ?> Donation</div>
                <div class="organ-sub">
                    → <?= htmlspecialchars($t['dest_hospital']) ?>
                    <?php if ($t['operation_date']): ?>
                    &nbsp;·&nbsp; Op: <?= date('d M Y', strtotime($t['operation_date'])) ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
            <?php if ($isActive): ?>
            <span style="font-size:11px;color:#9ca3af;">
                <i class="fa fa-clock"></i> Updated <?= date('d M, h:i A', strtotime($t['last_updated'])) ?>
            </span>
            <?php endif; ?>
            <span class="status-pill"
                  style="background:<?= $sc['bg'] ?>;color:<?= $sc['text'] ?>;">
                <?php if ($isActive): ?>
                <span class="pulse-dot" style="background:<?= $sc['bar'] ?>;"></span>
                <?php else: ?>
                <i class="fa fa-circle-check"></i>
                <?php endif; ?>
                <?= $status ?>
            </span>
        </div>
    </div>

    <!-- Pipeline progress bar -->
    <div class="pipeline-wrap">
        <div class="pipeline">
        <?php foreach ($pipeline as $pi => $step):
            $stepDone    = ($curIdx !== false && $pi < $curIdx);
            $stepCurrent = ($pi === $curIdx);
            $allDone     = ($status === 'Completed');

            if ($stepDone || $allDone)      $circClass = $allDone ? 'completed-all' : 'done';
            elseif ($stepCurrent)           $circClass = 'current';
            else                            $circClass = '';

            if ($stepDone || $allDone)      $lblClass = $allDone ? 'comp' : 'done';
            elseif ($stepCurrent)           $lblClass = 'current';
            else                            $lblClass = '';

            $lineClass = ($stepDone || $allDone) ? ($allDone ? 'comp' : 'done') : '';

            $icons = ['Preparing'=>'fa-box-open','In Transit'=>'fa-truck-fast',
                      'Arrived'=>'fa-location-dot','In Surgery'=>'fa-heart-pulse',
                      'Completed'=>'fa-circle-check'];
            $ico = $icons[$step] ?? 'fa-circle';
        ?>
        <div class="pipe-step">
            <div class="pipe-circle <?= $circClass ?>">
                <?php if ($stepDone || ($allDone && $pi < count($pipeline))): ?>
                    <i class="fa fa-check" style="font-size:13px;"></i>
                <?php else: ?>
                    <i class="fa <?= $ico ?>" style="font-size:13px;"></i>
                <?php endif; ?>
            </div>
            <div class="pipe-label <?= $lblClass ?>"><?= $step ?></div>
        </div>
        <?php if ($pi < count($pipeline) - 1): ?>
        <div class="pipe-line <?= $lineClass ?>"></div>
        <?php endif; ?>
        <?php endforeach; ?>
        </div>
    </div>

    <!-- Details grid -->
    <div class="track-details">
        <div class="td-item">
            <div class="td-label">Current Location</div>
            <div class="td-value <?= empty($t['location']) ? 'muted' : '' ?>">
                <?= $t['location'] ? '<i class="fa fa-location-dot" style="color:#dc2626;margin-right:4px;font-size:11px;"></i>' . htmlspecialchars($t['location']) : '—' ?>
            </div>
        </div>
        <div class="td-item">
            <div class="td-label">Destination Hospital</div>
            <div class="td-value">
                <i class="fa fa-hospital" style="color:#0f766e;margin-right:4px;font-size:11px;"></i>
                <?= htmlspecialchars($t['dest_hospital']) ?>
            </div>
        </div>
        <div class="td-item">
            <div class="td-label">Transport Team</div>
            <div class="td-value <?= empty($t['transport_team']) ? 'muted' : '' ?>">
                <?= $t['transport_team'] ? htmlspecialchars($t['transport_team']) : '—' ?>
            </div>
        </div>
        <div class="td-item">
            <div class="td-label">Storage Temp.</div>
            <div class="td-value <?= $tempCls ?>">
                <?php if ($temp !== null): ?>
                    <i class="fa fa-temperature-half" style="margin-right:3px;"></i>
                    <?= $temp ?>°C
                    <?php if ($tempCls === 'temp-ok')   echo ' <small style="font-weight:400;">(Optimal)</small>'; ?>
                    <?php if ($tempCls === 'temp-warn') echo ' <small style="font-weight:400;">(Monitor)</small>'; ?>
                    <?php if ($tempCls === 'temp-bad')  echo ' <small style="font-weight:400;">(⚠ Check)</small>'; ?>
                <?php else: ?>
                    <span style="color:#9ca3af;font-weight:400;">—</span>
                <?php endif; ?>
            </div>
        </div>
        <div class="td-item">
            <div class="td-label">Est. Arrival</div>
            <div class="td-value <?= empty($t['est_arrival']) ? 'muted' : '' ?>">
                <?php if ($t['est_arrival']): ?>
                    <i class="fa fa-clock" style="margin-right:3px;color:#6b7280;font-size:11px;"></i>
                    <?= date('d M Y, h:i A', strtotime($t['est_arrival'])) ?>
                <?php else: ?>
                    —
                <?php endif; ?>
            </div>
        </div>
        <div class="td-item">
            <div class="td-label">Operation Date</div>
            <div class="td-value <?= empty($t['operation_date']) ? 'muted' : '' ?>">
                <?= $t['operation_date'] ? date('d M Y', strtotime($t['operation_date'])) : '—' ?>
                <?php if ($t['surgeon']): ?>
                <div style="font-size:11px;color:#6b7280;font-weight:400;margin-top:2px;">
                    Dr. <?= htmlspecialchars($t['surgeon']) ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Update log / timeline -->
    <div class="update-log">
        <div class="log-title">
            <i class="fa fa-timeline" style="margin-right:5px;"></i>
            Update Log
        </div>

        <?php if (empty($update_rows)): ?>
        <p style="font-size:13px;color:#9ca3af;padding:8px 0;">
            No detailed updates yet. Admin will add checkpoint updates as the organ progresses.
        </p>
        <?php else: ?>
        <div class="log-timeline">
            <?php foreach ($update_rows as $ui => $u):
                $dotCls = $ui === 0 ? 'latest' : ($u['status'] === 'Completed' ? 'completed' : 'done');
            ?>
            <div class="log-item">
                <div class="log-dot <?= $dotCls ?>"></div>
                <div class="log-status">
                    <?= htmlspecialchars($u['status']) ?>
                    <?php if ($u['temperature'] !== null): ?>
                    <span style="font-size:11px;color:#6b7280;font-weight:400;margin-left:8px;">
                        <?= $u['temperature'] ?>°C
                    </span>
                    <?php endif; ?>
                </div>
                <?php if ($u['location']): ?>
                <div class="log-location">
                    <i class="fa fa-location-dot" style="color:#9ca3af;font-size:10px;"></i>
                    <?= htmlspecialchars($u['location']) ?>
                </div>
                <?php endif; ?>
                <div class="log-time">
                    <i class="fa fa-clock" style="font-size:10px;"></i>
                    <?= date('d M Y, h:i A', strtotime($u['updated_at'])) ?>
                </div>
                <?php if (!empty($u['note'])): ?>
                <div class="log-note"><?= htmlspecialchars($u['note']) ?></div>
                <?php endif; ?>
            </div>
            <?php endforeach; ?>
        </div>
        <?php endif; ?>
    </div>

</div><!-- /track-card -->
<?php endforeach; ?>
<?php endif; ?>

</div><!-- /page-body -->
</div><!-- /main-content -->
</body>
</html>
