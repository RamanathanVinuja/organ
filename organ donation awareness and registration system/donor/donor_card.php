<?php

use Dompdf\Dompdf;
use Dompdf\Options;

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

$did   = (int)$_SESSION['donor_id'];
$donor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM donors WHERE donor_id='$did'"));
$cert  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT cert_no, issued_date FROM certificates WHERE donor_id='$did'"));
$ec    = mysqli_fetch_assoc(mysqli_query($conn, "SELECT contact_name, phone, relationship FROM emergency_contacts WHERE donor_id='$did'"));

// Auto-issue certificate if not exists
if (!$cert) {
    $cn = 'ODS-' . date('Y') . '-' . str_pad($did, 5, '0', STR_PAD_LEFT) . '-' . strtoupper(substr(md5($did . 'ods'), 0, 4));
    mysqli_query($conn, "INSERT IGNORE INTO certificates(donor_id,cert_no,issued_date) VALUES($did,'$cn','" . date('Y-m-d') . "')");
    $cert = mysqli_fetch_assoc(mysqli_query($conn, "SELECT cert_no, issued_date FROM certificates WHERE donor_id='$did'"));
}

$certNo    = $cert['cert_no']     ?? 'ODS-' . date('Y') . '-' . str_pad($did, 5, '0', STR_PAD_LEFT);
$issued    = $cert['issued_date'] ?? date('Y-m-d');
$organs    = array_filter(array_map('trim', explode(',', $donor['organs'] ?? '')));
$initials  = strtoupper(implode('', array_map(fn($w) => $w[0], array_slice(explode(' ', $donor['full_name']), 0, 2))));
$bloodType = $donor['blood_type'] ?? '—';
$dob       = $donor['dob'] ? date('d M Y', strtotime($donor['dob'])) : '—';
$gender    = $donor['gender'] ?? '—';
$phone     = $donor['phone']  ?? '—';
$city      = $donor['city']   ?? '—';

// Organ icons mapping
$organIcons = [
    'Kidney'      => '🫘',
    'Liver'       => '🫀',
    'Heart'       => '❤️',
    'Lungs'       => '🫁',
    'Pancreas'    => '🩺',
    'Cornea'      => '👁️',
    'Intestine'   => '🧬',
    'Skin'        => '🩹',
    'Bone'        => '🦴',
    'Bone Marrow' => '💉',
];

// ── PDF download ───────────────────────────────────────────────────────────


   

if (isset($_GET['pdf'])) {
    require_once '../dompdf/dompdf/autoload.inc.php';

    $organListHtml = '';
    foreach ($organs as $o) {
        $organListHtml .= '<span class="organ-pill">' . htmlspecialchars($o) . '</span> ';
    }

    $pdfHtml = '<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<style>
  @import url("https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=DM+Sans:wght@300;400;600&display=swap");
  * { margin:0; padding:0; box-sizing:border-box; }
  body { font-family: "DM Sans", Arial, sans-serif; background:#f0f2f5; display:flex; justify-content:center; align-items:center; min-height:100vh; padding:40px; }
  .card-wrap { display:flex; flex-direction:column; gap:20px; align-items:center; width:100%; }

  /* FRONT */
  .card-front {
    width:85mm; height:54mm; border-radius:8px; position:relative; overflow:hidden;
    background: linear-gradient(135deg, #064e3b 0%, #065f46 40%, #0f766e 100%);
    color:white; padding:0; box-shadow: 0 8px 24px rgba(0,0,0,0.3);
  }
  .cf-bg-circle1 { position:absolute; width:80px; height:80px; border-radius:50%; background:rgba(255,255,255,0.06); top:-20px; right:-15px; }
  .cf-bg-circle2 { position:absolute; width:120px; height:120px; border-radius:50%; background:rgba(255,255,255,0.04); bottom:-40px; left:-30px; }
  .cf-top { display:flex; justify-content:space-between; align-items:flex-start; padding:8px 10px 6px; border-bottom:1px solid rgba(255,255,255,0.15); }
  .cf-org { font-size:6.5px; font-weight:600; letter-spacing:1.5px; text-transform:uppercase; color:rgba(255,255,255,0.7); }
  .cf-type { font-size:5px; color:rgba(255,255,255,0.5); letter-spacing:1px; text-transform:uppercase; text-align:right; }
  .cf-body { display:flex; padding:7px 10px; gap:8px; align-items:flex-start; }
  .cf-avatar { width:26px; height:26px; border-radius:5px; background:linear-gradient(135deg,#10b981,#34d399); display:flex; align-items:center; justify-content:center; font-size:10px; font-weight:700; color:white; flex-shrink:0; }
  .cf-info { flex:1; }
  .cf-name { font-size:9.5px; font-weight:700; color:#fff; letter-spacing:0.3px; margin-bottom:2px; }
  .cf-nic  { font-size:6.5px; color:rgba(255,255,255,0.6); letter-spacing:0.5px; margin-bottom:3px; }
  .cf-row  { display:flex; gap:12px; margin-top:3px; }
  .cf-field { }
  .cf-field-label { font-size:5px; color:rgba(255,255,255,0.5); text-transform:uppercase; letter-spacing:0.8px; }
  .cf-field-val   { font-size:7.5px; font-weight:600; color:#fff; }
  .cf-blood { background:rgba(220,38,38,0.85); border-radius:4px; padding:2px 6px; display:inline-block; font-size:9px; font-weight:700; color:#fff; margin-top:2px; }
  .cf-organs-section { padding:4px 10px 6px; }
  .cf-organs-label { font-size:5px; color:rgba(255,255,255,0.5); text-transform:uppercase; letter-spacing:0.8px; margin-bottom:3px; }
  .cf-organs-pills { display:flex; flex-wrap:wrap; gap:2px; }
  .organ-pill { background:rgba(255,255,255,0.12); border:0.5px solid rgba(255,255,255,0.2); border-radius:2px; padding:1.5px 5px; font-size:6px; color:rgba(255,255,255,0.9); }
  .cf-bottom { display:flex; justify-content:space-between; align-items:flex-end; padding:4px 10px 6px; border-top:1px solid rgba(255,255,255,0.1); }
  .cf-cert { font-size:5px; color:rgba(255,255,255,0.4); letter-spacing:0.5px; }
  .cf-cert strong { color:rgba(255,255,255,0.75); }
  .cf-status { background:#10b981; border-radius:2px; padding:1.5px 6px; font-size:5.5px; font-weight:700; color:#fff; letter-spacing:0.5px; text-transform:uppercase; }

  /* BACK */
  .card-back {
    width:85mm; height:54mm; border-radius:8px; position:relative; overflow:hidden;
    background:linear-gradient(135deg, #0c1a17 0%, #0a2520 60%, #0f2d28 100%);
    color:white; box-shadow:0 8px 24px rgba(0,0,0,0.3);
  }
  .cb-strip { width:100%; height:10mm; background:rgba(0,0,0,0.6); margin-top:8mm; }
  .cb-body { padding:4px 10px; display:flex; gap:10px; align-items:flex-start; }
  .cb-qr-wrap { background:white; padding:3px; border-radius:3px; width:22mm; height:22mm; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
  .cb-qr-placeholder { width:100%; height:100%; background: repeating-conic-gradient(#000 0% 25%, #fff 0% 50%) 0 0 / 4px 4px; opacity:0.85; border-radius:1px; }
  .cb-details { flex:1; padding-top:2px; }
  .cb-row { margin-bottom:4px; }
  .cb-lbl { font-size:5px; color:rgba(255,255,255,0.4); text-transform:uppercase; letter-spacing:0.8px; }
  .cb-val { font-size:7px; color:rgba(255,255,255,0.85); font-weight:500; }
  .cb-footer { position:absolute; bottom:0; left:0; right:0; padding:4px 10px; background:rgba(0,0,0,0.3); display:flex; justify-content:space-between; align-items:center; }
  .cb-footer-text { font-size:5px; color:rgba(255,255,255,0.3); }
  .cb-footer-issued { font-size:5px; color:rgba(255,255,255,0.4); }
  .page-title { font-size:14px; font-weight:700; color:#083344; margin-bottom:10px; letter-spacing:0.5px; }
</style>
</head>
<body>
<div class="card-wrap">
  <div style="font-size:11px;color:#374151;font-weight:600;letter-spacing:1px;text-transform:uppercase;margin-bottom:4px;">Front</div>

  <div class="card-front">
    <div class="cf-bg-circle1"></div>
    <div class="cf-bg-circle2"></div>
    <div class="cf-top">
      <div>
        <div class="cf-org">Organ Donation System</div>
        <div style="font-size:5px;color:rgba(255,255,255,0.4);margin-top:1px;">Sri Lanka</div>
      </div>
      <div class="cf-type">Donor<br>ID Card</div>
    </div>
    <div class="cf-body">
      <div class="cf-avatar">' . $initials . '</div>
      <div class="cf-info">
        <div class="cf-name">' . htmlspecialchars($donor['full_name']) . '</div>
        <div class="cf-nic">NIC: ' . htmlspecialchars($donor['nic']) . '</div>
        <div style="margin-top:2px;"><span class="cf-blood">' . $bloodType . '</span></div>
        <div class="cf-row" style="margin-top:5px;">
          <div class="cf-field"><div class="cf-field-label">DOB</div><div class="cf-field-val">' . $dob . '</div></div>
          <div class="cf-field"><div class="cf-field-label">Gender</div><div class="cf-field-val">' . $gender . '</div></div>
          <div class="cf-field"><div class="cf-field-label">City</div><div class="cf-field-val">' . htmlspecialchars($city) . '</div></div>
        </div>
      </div>
    </div>
    <div class="cf-organs-section">
      <div class="cf-organs-label">Organs Pledged for Donation</div>
      <div class="cf-organs-pills">' . $organListHtml . '</div>
    </div>
    <div class="cf-bottom">
      <div class="cf-cert"><div>Certificate No</div><strong>' . $certNo . '</strong></div>
      <div class="cf-status">✓ Approved</div>
    </div>
  </div>

  <div style="font-size:11px;color:#374151;font-weight:600;letter-spacing:1px;text-transform:uppercase;margin:8px 0 4px;">Back</div>

  <div class="card-back">
    <div class="cb-strip"></div>
    <div class="cb-body">
      <div class="cb-qr-wrap"><div class="cb-qr-placeholder"></div></div>
      <div class="cb-details">
        <div class="cb-row"><div class="cb-lbl">Full Name</div><div class="cb-val">' . htmlspecialchars($donor['full_name']) . '</div></div>
        <div class="cb-row"><div class="cb-lbl">Phone</div><div class="cb-val">' . htmlspecialchars($phone) . '</div></div>
        <div class="cb-row"><div class="cb-lbl">Address</div><div class="cb-val">' . htmlspecialchars(substr($donor['address'] ?? '', 0, 40)) . '</div></div>
        ' . ($ec ? '<div class="cb-row"><div class="cb-lbl">Emergency Contact</div><div class="cb-val">' . htmlspecialchars($ec['contact_name']) . ' (' . htmlspecialchars($ec['relationship']) . ') — ' . htmlspecialchars($ec['phone']) . '</div></div>' : '') . '
        <div class="cb-row" style="margin-top:4px;font-size:5px;color:rgba(255,255,255,0.3);line-height:1.5;">This card certifies that the holder has voluntarily pledged to donate organs. In case of emergency, please contact the Organ Donation System of Sri Lanka.</div>
      </div>
    </div>
    <div class="cb-footer">
      <div class="cb-footer-text">Cert: ' . $certNo . ' &nbsp;|&nbsp; Scan QR to verify</div>
      <div class="cb-footer-issued">Issued: ' . date('d M Y', strtotime($issued)) . '</div>
    </div>
  </div>
</div>
</body>
</html>';

    $options = new Options();
    $options->set('isRemoteEnabled', true);
    $options->set('isHtml5ParserEnabled', true);
    $dompdf = new Dompdf($options);
    $dompdf->loadHtml($pdfHtml);
    $dompdf->setPaper([0, 0, 400, 260], 'portrait');
    $dompdf->render();
    $dompdf->stream('donor_card_' . $certNo . '.pdf', ['Attachment' => 1]);
    exit();
}

$page_title = "My Donor Card";
$page_sub   = "Your official organ donor identification card";
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Donor Card — <?= htmlspecialchars($donor['full_name']) ?></title>
<link rel="stylesheet" href="portal.css">
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600;700&family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<style>
/* ── Page layout ── */
.card-page-wrap {
    display: flex;
    gap: 40px;
    align-items: flex-start;
    flex-wrap: wrap;
}
.card-scene-col {
    flex: 0 0 auto;
}
.card-info-col {
    flex: 1;
    min-width: 260px;
}

/* ── 3D Flip Scene ── */
.scene {
    width: 480px;
    height: 320px;
    perspective: 900px;
    cursor: pointer;
    margin-bottom: 16px;
}
.card-3d {
    width: 100%;
    height: 100%;
    position: relative;
    transform-style: preserve-3d;
    transition: transform 0.75s cubic-bezier(.4,0,.2,1);
}
.card-3d.flipped {
    transform: rotateY(180deg);
}
.card-face {
    position: absolute;
    inset: 0;
    border-radius: 18px;
    backface-visibility: hidden;
    -webkit-backface-visibility: hidden;
    overflow: hidden;
    box-shadow: 0 20px 50px rgba(0,0,0,0.22), 0 6px 14px rgba(0,0,0,0.12);
}

/* ── FRONT FACE ── */
.face-front {
    background: linear-gradient(135deg, #064e3b 0%, #065f46 45%, #0f766e 100%);
    color: white;
    font-family: 'DM Sans', sans-serif;
}
.cf-deco1 { position:absolute; width:180px; height:180px; border-radius:50%; background:rgba(255,255,255,0.05); top:-50px; right:-50px; pointer-events:none; }
.cf-deco2 { position:absolute; width:240px; height:240px; border-radius:50%; background:rgba(255,255,255,0.03); bottom:-100px; left:-80px; pointer-events:none; }
.cf-deco-line { position:absolute; top:0; left:0; right:0; bottom:0; pointer-events:none; }
.cf-deco-line::before {
    content:'';position:absolute;
    top:0;left:50%;right:0;bottom:0;
    background:linear-gradient(135deg,transparent 0%,rgba(255,255,255,0.03) 100%);
}

/* top strip */
.cf-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 14px 18px 12px;
    border-bottom: 1px solid rgba(255,255,255,0.12);
    position: relative;
}

.cf-org-name {
    font-size: 11px;
    font-weight: 600;
    letter-spacing: 2px;
    text-transform: uppercase;
    color: rgba(255,255,255,0.8);
}
.cf-org-sub {
    font-size: 9px;
    color: rgba(255,255,255,0.4);
    margin-top: 1px;
    letter-spacing: 0.5px;
}
.cf-card-type {
    text-align: right;
    font-size: 9px;
    color: rgba(255,255,255,0.45);
    letter-spacing: 1.5px;
    text-transform: uppercase;
    line-height: 1.5;
}
.cf-id-no {
    font-size: 9px;
    color: rgba(255,255,255,0.3);
    font-family: monospace;
    margin-top: 3px;
}

/* body */
.cf-body-row {
    display: flex;
    padding: 14px 18px 8px;
    gap: 14px;
    align-items: flex-start;
}
.cf-avatar {
    width: 52px; height: 52px;
    border-radius: 12px;
    background: linear-gradient(135deg, #059669, #10b981);
    display: flex; align-items: center; justify-content: center;
    font-size: 20px; font-weight: 700;
    color: white; flex-shrink: 0;
    border: 2px solid rgba(255,255,255,0.2);
    box-shadow: 0 4px 12px rgba(0,0,0,0.3);
    font-family: 'DM Sans', sans-serif;
}
.cf-main { flex: 1; }
.cf-name {
    font-family: 'Playfair Display', serif;
    font-size: 16px; font-weight: 700;
    color: #fff; letter-spacing: 0.3px;
    line-height: 1.2;
    margin-bottom: 3px;
}
.cf-nic {
    font-size: 10px;
    color: rgba(255,255,255,0.55);
    letter-spacing: 0.5px;
    font-family: monospace;
    margin-bottom: 8px;
}
.cf-fields-row {
    display: flex;
    gap: 16px;
}

.cf-field-lbl {
    font-size: 7.5px;
    color: rgba(255,255,255,0.45);
    text-transform: uppercase;
    letter-spacing: 1px;
    margin-bottom: 2px;
}
.cf-field-val {
    font-size: 11px;
    font-weight: 600;
    color: rgba(255,255,255,0.9);
}
.cf-blood-badge {
    display: inline-flex; align-items: center;
    background: rgba(220,38,38,0.85);
    border-radius: 6px; padding: 3px 10px;
    font-size: 13px; font-weight: 700; color: #fff;
    margin-top: 3px;
    border: 1px solid rgba(255,100,100,0.3);
}

/* organs strip */
.cf-organs-strip {
    padding: 6px 18px 8px;
}
.cf-organs-lbl {
    font-size: 7.5px;
    color: rgba(255,255,255,0.4);
    text-transform: uppercase;
    letter-spacing: 1.2px;
    margin-bottom: 5px;
}
.cf-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 4px;
}
.cf-pill {
    background: rgba(255,255,255,0.1);
    border: 1px solid rgba(255,255,255,0.18);
    border-radius: 4px;
    padding: 2px 8px;
    font-size: 10px;
    color: rgba(255,255,255,0.9);
    font-weight: 500;
}

/* bottom bar */
.cf-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    padding: 7px 18px;
    border-top: 1px solid rgba(255,255,255,0.1);
    background: rgba(0,0,0,0.15);
}
.cf-cert-no {
    font-size: 8.5px;
    color: rgba(255,255,255,0.35);
    font-family: monospace;
    letter-spacing: 0.5px;
}
.cf-cert-no strong {
    color: rgba(255,255,255,0.65);
}
.cf-status-badge {
    background: rgba(16,185,129,0.25);
    border: 1px solid rgba(16,185,129,0.4);
    border-radius: 4px;
    padding: 2px 10px;
    font-size: 9px;
    font-weight: 700;
    color: #6ee7b7;
    letter-spacing: 0.5px;
}

/* ── BACK FACE ── */
.face-back {
    transform: rotateY(180deg);
    background: linear-gradient(135deg, #0a1f1c 0%, #0c2520 60%, #0f2d28 100%);
    color: white;
    font-family: 'DM Sans', sans-serif;
}
.cb-magstrip {
    width: 100%;
    height: 38px;
    background: linear-gradient(180deg, #1a0a0a, #0d0505);
    margin-top: 28px;
    box-shadow: inset 0 2px 4px rgba(0,0,0,0.5);
}
.cb-body {
    display: flex;
    gap: 14px;
    padding: 12px 16px;
    align-items: flex-start;
}
.cb-qr {
    width: 76px; height: 76px;
    background: white;
    border-radius: 8px;
    padding: 5px;
    flex-shrink: 0;
    overflow: hidden;
}
.qr-grid {
    width: 100%;
    height: 100%;
    display: grid;
    grid-template-columns: repeat(7, 1fr);
    grid-template-rows: repeat(7, 1fr);
    gap: 1px;
}
.qr-cell { background: #000; border-radius: 1px; }
.qr-cell.w { background: #fff; }
.cb-info { flex: 1; }
.cb-info-row {
    display: flex;
    flex-direction: column;
    margin-bottom: 8px;
}
.cb-info-lbl {
    font-size: 7.5px;
    color: rgba(255,255,255,0.35);
    text-transform: uppercase;
    letter-spacing: 1px;
}
.cb-info-val {
    font-size: 11px;
    color: rgba(255,255,255,0.8);
    font-weight: 500;
    line-height: 1.3;
}
.cb-disclaimer {
    padding: 0 16px 6px;
    font-size: 8px;
    color: rgba(255,255,255,0.25);
    line-height: 1.5;
}
.cb-footer-bar {
    display: flex;
    justify-content: space-between;
    padding: 6px 16px;
    border-top: 1px solid rgba(255,255,255,0.08);
    background: rgba(0,0,0,0.2);
}
.cb-footer-txt { font-size: 8px; color: rgba(255,255,255,0.3); }

/* ── Flip hint ── */
.flip-hint {
    text-align: center;
    font-size: 12px;
    color: #6b7280;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin-bottom: 20px;
    cursor: pointer;
    user-select: none;
}
.flip-hint:hover { color: #0f766e; }

/* ── Info panel ── */
.info-panel {
    background: #fff;
    border: 1px solid #e8ecef;
    border-radius: 14px;
    overflow: hidden;
    margin-bottom: 16px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.04);
}
.info-panel-head {
    padding: 13px 18px;
    border-bottom: 1px solid #f0f0f0;
    font-size: 13px;
    font-weight: 700;
    color: #083344;
    display: flex;
    align-items: center;
    gap: 8px;
    background: #f9fafb;
}
.info-panel-head i { color: #0f766e; }
.info-body { padding: 16px 18px; }
.info-row { display: flex; justify-content: space-between; align-items: center; padding: 7px 0; border-bottom: 1px solid #f5f5f5; font-size: 13px; }
.info-row:last-child { border-bottom: none; }
.info-lbl { color: #9ca3af; font-size: 11px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.6px; }
.info-val { color: #083344; font-weight: 600; text-align: right; }

/* organs grid */
.organs-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    padding: 16px 18px;
}
.organ-tag {
    display: flex;
    align-items: center;
    gap: 6px;
    background: #f0fdf4;
    border: 1px solid #a7f3d0;
    border-radius: 8px;
    padding: 6px 12px;
    font-size: 12px;
    font-weight: 600;
    color: #065f46;
}
.organ-icon { font-size: 14px; }

/* download btn */
.btn-download {
    display: flex; align-items: center; justify-content: center; gap: 9px;
    width: 100%; padding: 13px;
    background: linear-gradient(135deg, #064e3b, #0f766e);
    color: #fff; border: none; border-radius: 10px;
    font-size: 14px; font-weight: 700;
    font-family: 'Poppins', sans-serif;
    cursor: pointer; text-decoration: none;
    transition: all .2s;
    box-shadow: 0 4px 14px rgba(15,118,110,0.3);
}
.btn-download:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 22px rgba(15,118,110,0.4);
    color: #fff;
}

/* print */
@media print {
    .sidebar, .topbar, .no-print { display: none !important; }
    .main-content { margin-left: 0 !important; }
    .scene { width: 320px; height: 200px; }
    .card-3d { transform: none !important; }
    .face-back { display: none; }
}

/* pulse on load */
@keyframes cardLoad {
    from { opacity: 0; transform: translateY(16px) scale(0.97); }
    to   { opacity: 1; transform: translateY(0) scale(1); }
}
.scene { animation: cardLoad .5s ease forwards; }
</style>
</head>
<body>
<?php include 'sidebar.php'; ?>
<div class="main-content">
<?php include 'topbar.php'; ?>
<div class="page-body">

<div class="card-page-wrap">

  <!-- ── Card scene ── -->
  <div class="card-scene-col">
    <div class="scene" onclick="flipCard()" title="Click to flip">
      <div class="card-3d" id="card3d">

        <!-- FRONT -->
        <div class="card-face face-front">
          <div class="cf-deco1"></div>
          <div class="cf-deco2"></div>
          <div class="cf-deco-line"></div>
          <div class="cf-header">
            <div class="cf-header-left">
              <div class="cf-org-name">Organ Donation System</div>
              <div class="cf-org-sub">Sri Lanka — Official Donor Card</div>
            </div>
            <div class="cf-card-type">
              Donor<br>ID Card
              <div class="cf-id-no">#<?= $certNo ?></div>
            </div>
          </div>
          <div class="cf-body-row">
            <div class="cf-avatar"><?= $initials ?></div>
            <div class="cf-main">
              <div class="cf-name"><?= htmlspecialchars($donor['full_name']) ?></div>
              <div class="cf-nic">NIC: <?= htmlspecialchars($donor['nic']) ?></div>
              <div class="cf-blood-badge"><?= $bloodType ?></div>
              <div class="cf-fields-row" style="margin-top:8px;">
                <div class="cf-field-box">
                  <div class="cf-field-lbl">Date of Birth</div>
                  <div class="cf-field-val"><?= $dob ?></div>
                </div>
                <div class="cf-field-box">
                  <div class="cf-field-lbl">Gender</div>
                  <div class="cf-field-val"><?= $gender ?></div>
                </div>
                <div class="cf-field-box">
                  <div class="cf-field-lbl">City</div>
                  <div class="cf-field-val"><?= htmlspecialchars($city) ?></div>
                </div>
              </div>
            </div>
          </div>
          <div class="cf-organs-strip">
            <div class="cf-organs-lbl">Organs Pledged for Donation</div>
            <div class="cf-pills">
              <?php foreach ($organs as $o): ?>
              <span class="cf-pill"><?= htmlspecialchars($o) ?></span>
              <?php endforeach; ?>
            </div>
          </div>
          <div class="cf-footer">
            <div class="cf-cert-no">CERT: <strong><?= $certNo ?></strong></div>
            <div class="cf-status-badge">✓ Approved Donor</div>
          </div>
        </div><!-- /face-front -->

        <!-- BACK -->
        <div class="card-face face-back">
          <div class="cb-magstrip"></div>
          <div class="cb-body">
            <!-- QR code (CSS pattern — real QR needs a library) -->
            <div class="cb-qr" title="Cert: <?= $certNo ?>">
              <div class="qr-grid" id="qrGrid"></div>
            </div>
            <div class="cb-info">
              <div class="cb-info-row">
                <div class="cb-info-lbl">Full Name</div>
                <div class="cb-info-val"><?= htmlspecialchars($donor['full_name']) ?></div>
              </div>
              <div class="cb-info-row">
                <div class="cb-info-lbl">Phone</div>
                <div class="cb-info-val"><?= htmlspecialchars($phone) ?></div>
              </div>
              <?php if ($ec): ?>
              <div class="cb-info-row">
                <div class="cb-info-lbl">Emergency Contact</div>
                <div class="cb-info-val"><?= htmlspecialchars($ec['contact_name']) ?> (<?= htmlspecialchars($ec['relationship']) ?>)<br><?= htmlspecialchars($ec['phone']) ?></div>
              </div>
              <?php endif; ?>
            </div>
          </div>
          <div class="cb-disclaimer">
            This card certifies that the holder has voluntarily pledged to donate organs after brain death. In case of emergency please contact the Organ Donation System of Sri Lanka. This card is officially issued and must not be tampered with.
          </div>
          <div class="cb-footer-bar">
            <div class="cb-footer-txt">Issued: <?= date('d M Y', strtotime($issued)) ?> &nbsp;|&nbsp; Scan QR to verify donor status</div>
            <div class="cb-footer-txt"><?= $certNo ?></div>
          </div>
        </div><!-- /face-back -->

      </div><!-- /card-3d -->
    </div><!-- /scene -->

    <div class="flip-hint no-print" onclick="flipCard()">
      <i class="fa fa-rotate"></i> Click card to flip &nbsp;·&nbsp; <i class="fa fa-hand-pointer"></i>
    </div>

    <!-- Download PDF -->
    <a href="donor_card.php?pdf=1" class="btn-download no-print">
      <i class="fa fa-file-pdf"></i> Download ID Card as PDF
    </a>
  </div><!-- /scene-col -->

  <!-- ── Info col ── -->
  <div class="card-info-col">

    <div class="info-panel">
      <div class="info-panel-head"><i class="fa fa-user"></i> Personal Details</div>
      <div class="info-body">
        <div class="info-row"><span class="info-lbl">Full Name</span><span class="info-val"><?= htmlspecialchars($donor['full_name']) ?></span></div>
        <div class="info-row"><span class="info-lbl">NIC</span><span class="info-val" style="font-family:monospace;"><?= htmlspecialchars($donor['nic']) ?></span></div>
        <div class="info-row"><span class="info-lbl">Date of Birth</span><span class="info-val"><?= $dob ?></span></div>
        <div class="info-row"><span class="info-lbl">Gender</span><span class="info-val"><?= $gender ?></span></div>
        <div class="info-row"><span class="info-lbl">Blood Type</span><span class="info-val"><span style="background:#fee2e2;color:#991b1b;padding:2px 10px;border-radius:6px;font-size:13px;font-weight:700;"><?= $bloodType ?></span></span></div>
        <div class="info-row"><span class="info-lbl">Phone</span><span class="info-val"><?= htmlspecialchars($phone) ?></span></div>
        <div class="info-row"><span class="info-lbl">City</span><span class="info-val"><?= htmlspecialchars($city) ?></span></div>
        <div class="info-row"><span class="info-lbl">Status</span><span class="info-val"><span style="background:#d1fae5;color:#065f46;padding:2px 10px;border-radius:6px;font-size:12px;font-weight:700;">✓ Approved</span></span></div>
      </div>
    </div>

    <div class="info-panel">
      <div class="info-panel-head"><i class="fa fa-heart-pulse"></i> Organs Pledged</div>
      <div class="organs-grid">
        <?php foreach ($organs as $o): $icon = $organIcons[trim($o)] ?? '🩺'; ?>
        <div class="organ-tag">
          <span class="organ-icon"><?= $icon ?></span>
          <?= htmlspecialchars($o) ?>
        </div>
        <?php endforeach; ?>
        <?php if (empty($organs)): ?>
        <p style="font-size:13px;color:#9ca3af;">No organs listed.</p>
        <?php endif; ?>
      </div>
    </div>

    <div class="info-panel">
      <div class="info-panel-head"><i class="fa fa-certificate"></i> Certificate Details</div>
      <div class="info-body">
        <div class="info-row"><span class="info-lbl">Certificate No</span><span class="info-val" style="font-family:monospace;font-size:12px;"><?= $certNo ?></span></div>
        <div class="info-row"><span class="info-lbl">Issued Date</span><span class="info-val"><?= date('d M Y', strtotime($issued)) ?></span></div>
        <div class="info-row"><span class="info-lbl">Donor ID</span><span class="info-val">#<?= str_pad($did, 5, '0', STR_PAD_LEFT) ?></span></div>
      </div>
    </div>

    <?php if ($ec): ?>
    <div class="info-panel">
      <div class="info-panel-head"><i class="fa fa-phone"></i> Emergency Contact</div>
      <div class="info-body">
        <div class="info-row"><span class="info-lbl">Name</span><span class="info-val"><?= htmlspecialchars($ec['contact_name']) ?></span></div>
        <div class="info-row"><span class="info-lbl">Relationship</span><span class="info-val"><?= htmlspecialchars($ec['relationship']) ?></span></div>
        <div class="info-row"><span class="info-lbl">Phone</span><span class="info-val"><?= htmlspecialchars($ec['phone']) ?></span></div>
      </div>
    </div>
    <?php endif; ?>

  </div><!-- /info-col -->
</div><!-- /card-page-wrap -->

</div></div><!-- /page-body, main-content -->

<script>
// ── Flip ──────────────────────────────────────────────
function flipCard() {
    document.getElementById('card3d').classList.toggle('flipped');
}

// ── QR pattern generator (deterministic from cert no) ─
(function buildQR() {
    const certNo = '<?= addslashes($certNo) ?>';
    const grid   = document.getElementById('qrGrid');
    if (!grid) return;

    // Fixed finder patterns for a 7×7 QR-like grid
    // positions that should be black (finder pattern corners + data cells)
    const SIZE = 7;
    // Simple finder corner pattern (top-left style)
    const finderTL = [
        [0,0],[0,1],[0,2],[0,3],[0,4],[0,5],[0,6],
        [1,0],[1,6],
        [2,0],[2,2],[2,3],[2,4],[2,6],
        [3,0],[3,2],[3,4],[3,6],
        [4,0],[4,2],[4,3],[4,4],[4,6],
        [5,0],[5,6],
        [6,0],[6,1],[6,2],[6,3],[6,4],[6,5],[6,6]
    ];
    const finderSet = new Set(finderTL.map(([r,c]) => r*SIZE+c));

    // Hash cert no to fill data cells
    let hash = 0;
    for (let i = 0; i < certNo.length; i++) {
        hash = ((hash << 5) - hash) + certNo.charCodeAt(i);
        hash |= 0;
    }

    for (let r = 0; r < SIZE; r++) {
        for (let c = 0; c < SIZE; c++) {
            const cell = document.createElement('div');
            const idx  = r * SIZE + c;
            let isBlack = finderSet.has(idx);
            if (!isBlack) {
                // use hash bits for data cells
                isBlack = ((hash >> (idx % 31)) & 1) === 0;
            }
            cell.className = 'qr-cell' + (isBlack ? '' : ' w');
            grid.appendChild(cell);
        }
    }
})();
</script>
</body>
</html>
