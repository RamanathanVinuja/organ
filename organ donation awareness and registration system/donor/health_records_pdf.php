<?php
/*
 * donor/health_records_pdf.php
 * Generates a downloadable PDF health report using fpdf
 * Uses fpdf built-in fonts only (Helvetica, Times) — no extra font files needed
 */

include '../db.php';
session_start();

if (!isset($_SESSION['donor_id']))            { header("Location: login.php");  exit(); }
if ($_SESSION['donor_status'] !== 'Approved') { header("Location: pending.php"); exit(); }

$did   = (int)$_SESSION['donor_id'];
$donor = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM donors WHERE donor_id=$did"));
$cert  = mysqli_fetch_assoc(mysqli_query($conn, "SELECT cert_no FROM certificates WHERE donor_id=$did"));

// All records newest first
$records = mysqli_query($conn,
    "SELECT * FROM health_records WHERE donor_id=$did ORDER BY record_date DESC");

// Check if any records exist
if (mysqli_num_rows($records) === 0) {
    // Redirect back with error message
    header("Location: health_records.php?pdf_error=1");
    exit();
}

// Load fpdf
require_once '../fpdf/fpdf.php';

/* ─────────────────────────────────────────────────────────────────
   Custom FPDF class — adds header and footer on every page
───────────────────────────────────────────────────────────────── */
class HealthReport extends FPDF
{
    public $donorName  = '';
    public $donorNIC   = '';
    public $bloodType  = '';
    public $certNo     = '';
    public $genDate    = '';

    function Header()
    {
        // ── Top green bar ──
        $this->SetFillColor(15, 118, 110);   // #0f766e teal
        $this->Rect(0, 0, 210, 22, 'F');

        // System name
        $this->SetFont('Helvetica', 'B', 13);
        $this->SetTextColor(255, 255, 255);
        $this->SetXY(12, 5);
        $this->Cell(120, 8, 'Organ Donation System', 0, 0, 'L');

        // Right: report label
        $this->SetFont('Helvetica', '', 9);
        $this->SetXY(130, 5);
        $this->Cell(70, 4, 'HEALTH RECORDS REPORT', 0, 2, 'R');
        $this->SetFont('Helvetica', '', 8);
        $this->Cell(70, 4, $this->genDate, 0, 0, 'R');

        // ── Donor info strip ──
        $this->SetFillColor(240, 253, 244);  // light green
        $this->Rect(0, 22, 210, 16, 'F');
        $this->SetDrawColor(167, 243, 208);
        $this->Line(0, 22, 210, 22);
        $this->Line(0, 38, 210, 38);

        $this->SetTextColor(8, 51, 68);      // #083344
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetXY(12, 24);
        $this->Cell(50, 5, 'Donor Name:', 0, 0, 'L');
        $this->SetFont('Helvetica', '', 9);
        $this->Cell(60, 5, $this->donorName, 0, 0, 'L');

        $this->SetFont('Helvetica', 'B', 9);
        $this->Cell(25, 5, 'Blood Type:', 0, 0, 'L');
        $this->SetFont('Helvetica', 'B', 10);
        $this->SetTextColor(185, 28, 28);   // red for blood type
        $this->Cell(18, 5, $this->bloodType, 0, 0, 'L');

        $this->SetFont('Helvetica', '', 8);
        $this->SetTextColor(107, 114, 128); // gray
        $this->SetXY(12, 30);
        $this->Cell(30, 5, 'NIC: ' . $this->donorNIC, 0, 0, 'L');
        if ($this->certNo) {
            $this->SetXY(80, 30);
            $this->Cell(60, 5, 'Cert: ' . $this->certNo, 0, 0, 'L');
        }

        $this->SetY(42);  // content starts after header
    }

    function Footer()
    {
        $this->SetY(-14);
        $this->SetDrawColor(209, 213, 219);
        $this->Line(12, $this->GetY(), 198, $this->GetY());
        $this->SetY(-12);
        $this->SetFont('Helvetica', 'I', 8);
        $this->SetTextColor(156, 163, 175);
        $this->Cell(0, 5,
            'Organ Donation System — Confidential Health Report   |   Page ' .
            $this->PageNo() . '/{nb}',
            0, 0, 'C');
    }

    /* Utility: draw a rounded-corner section box header */
    function SectionTitle($text)
    {
        $this->SetFillColor(15, 118, 110);
        $this->SetTextColor(255, 255, 255);
        $this->SetFont('Helvetica', 'B', 9);
        $this->SetX(12);
        $this->Cell(186, 7, '  ' . strtoupper($text), 0, 1, 'L', true);
        $this->SetTextColor(8, 51, 68);
        $this->Ln(1);
    }

    /* Utility: two-column key-value row with alternating bg */
    function KVRow($label, $value, $alt = false, $highlight = '')
    {
        if ($alt) {
            $this->SetFillColor(249, 250, 251);
        } else {
            $this->SetFillColor(255, 255, 255);
        }

        $this->SetX(12);
        $this->SetFont('Helvetica', '', 8.5);
        $this->SetTextColor(107, 114, 128);
        $this->Cell(52, 6, $label, 0, 0, 'L', true);

        // Value color based on highlight
        if ($highlight === 'ok')   $this->SetTextColor(22, 163, 74);
        elseif ($highlight === 'warn') $this->SetTextColor(217, 119, 6);
        elseif ($highlight === 'bad')  $this->SetTextColor(220, 38, 38);
        else                           $this->SetTextColor(8, 51, 68);

        $this->SetFont('Helvetica', 'B', 8.5);
        $this->Cell(134, 6, $value, 0, 1, 'L', true);
    }
}

/* ─────────────────────────────────────────────────────────────────
   Prepare data
───────────────────────────────────────────────────────────────── */
$name      = $donor['full_name']  ?? 'Unknown';
$nic       = $donor['nic']        ?? '—';
$blood     = $donor['blood_type'] ?? '—';
$phone     = $donor['phone']      ?? '—';
$city      = $donor['city']       ?? '—';
$certNo    = $cert['cert_no']     ?? '';
$genDate   = 'Generated: ' . date('d M Y, h:i A');

// Collect all records into array
$rows = [];
while ($r = mysqli_fetch_assoc($records)) $rows[] = $r;
$total = count($rows);

// Latest record for summary
$latest = $rows[0];

/* Helper: fitness highlight color */
function fitnessHL($f) {
    $f = strtolower($f ?? '');
    if ($f === 'fit')    return 'ok';
    if ($f === 'review') return 'warn';
    if ($f === 'unfit')  return 'bad';
    return '';
}

/* Helper: blood sugar highlight */
function bsHL($v) {
    if (!is_numeric($v)) return '';
    $v = (float)$v;
    if ($v > 180) return 'bad';
    if ($v > 140) return 'warn';
    return 'ok';
}

/* Helper: hemoglobin highlight */
function hbHL($v) {
    if (!is_numeric($v)) return '';
    $v = (float)$v;
    if ($v < 12)  return 'bad';
    if ($v < 13)  return 'warn';
    return 'ok';
}

/* ─────────────────────────────────────────────────────────────────
   Build PDF
───────────────────────────────────────────────────────────────── */
$pdf = new HealthReport('P', 'mm', 'A4');
$pdf->AliasNbPages();
$pdf->donorName = $name;
$pdf->donorNIC  = $nic;
$pdf->bloodType = $blood;
$pdf->certNo    = $certNo;
$pdf->genDate   = $genDate;

$pdf->SetMargins(12, 12, 12);
$pdf->SetAutoPageBreak(true, 18);
$pdf->AddPage();

/* ── DONOR PROFILE SUMMARY ── */
$pdf->SectionTitle('Donor Profile Summary');

$pdf->KVRow('Full Name',   $name,       false);
$pdf->KVRow('NIC Number',  $nic,        true);
$pdf->KVRow('Blood Type',  $blood,      false);
$pdf->KVRow('Phone',       $phone,      true);
$pdf->KVRow('City',        $city,       false);
if ($certNo) {
    $pdf->KVRow('Certificate No', $certNo, true);
}
$pdf->KVRow('Total Records', $total . ' record' . ($total !== 1 ? 's' : ''), false);

$pdf->Ln(5);

/* ── LATEST HEALTH SNAPSHOT ── */
$pdf->SectionTitle('Latest Health Snapshot — ' . date('d M Y', strtotime($latest['record_date'])));

$bsStatus = bsHL($latest['blood_sugar']);
$hbStatus = hbHL($latest['hemoglobin']);

$bsLabel = $latest['blood_sugar']
    ? $latest['blood_sugar'] . ' mg/dL' . ($bsStatus === 'ok' ? '  (Normal)' : ($bsStatus === 'warn' ? '  (Elevated)' : '  (High)'))
    : '—';
$hbLabel = $latest['hemoglobin']
    ? $latest['hemoglobin'] . ' g/dL' . ($hbStatus === 'ok' ? '  (Normal)' : ($hbStatus === 'warn' ? '  (Borderline)' : '  (Low)'))
    : '—';

$pdf->KVRow('Blood Pressure',  $latest['blood_pressure'] ?: '—',  false);
$pdf->KVRow('Blood Sugar',     $bsLabel,                           true,  $bsStatus);
$pdf->KVRow('Hemoglobin',      $hbLabel,                           false, $hbStatus);
$pdf->KVRow('Weight',          $latest['weight']     ? $latest['weight'] . ' kg'  : '—', true);
$pdf->KVRow('Height',          $latest['height']     ? $latest['height'] . ' cm'  : '—', false);
$pdf->KVRow('Fitness Status',  $latest['fitness']    ?: '—',       true,  fitnessHL($latest['fitness']));
$pdf->KVRow('Doctor',          $latest['doctor_name'] ? 'Dr. ' . $latest['doctor_name'] : '—', false);

if (!empty($latest['notes'])) {
    $pdf->Ln(1);
    $pdf->SetX(12);
    $pdf->SetFont('Helvetica', 'B', 8);
    $pdf->SetTextColor(107, 114, 128);
    $pdf->Cell(186, 5, 'Notes:', 0, 1);
    $pdf->SetX(12);
    $pdf->SetFont('Helvetica', 'I', 8);
    $pdf->SetTextColor(55, 65, 81);
    $pdf->MultiCell(186, 5, $latest['notes'], 0, 'L');
}

$pdf->Ln(5);

/* ── NORMAL RANGE REFERENCE ── */
$pdf->SetFillColor(239, 246, 255); // light blue
$pdf->SetDrawColor(147, 197, 253);
$pdf->SetX(12);
$pdf->SetFont('Helvetica', 'B', 8);
$pdf->SetTextColor(30, 64, 175);
$pdf->Cell(186, 5, '  Reference: Normal Ranges', 1, 1, 'L', true);

$pdf->SetX(12);
$pdf->SetFont('Helvetica', '', 8);
$pdf->SetFillColor(239, 246, 255);
$pdf->SetTextColor(55, 65, 81);
$pdf->Cell(62, 5, '  Blood Sugar (fasting): 70-100 mg/dL', 1, 0, 'L', true);
$pdf->Cell(62, 5, '  Hemoglobin: 12-17 g/dL', 1, 0, 'L', true);
$pdf->Cell(62, 5, '  Blood Pressure: 90/60 - 120/80', 1, 1, 'L', true);

$pdf->Ln(5);

/* ── COMPLETE HISTORY TABLE ── */
$pdf->SectionTitle('Complete Health Record History (' . $total . ' records)');

// Table header row
$pdf->SetFillColor(243, 244, 246);
$pdf->SetDrawColor(229, 231, 235);
$pdf->SetTextColor(107, 114, 128);
$pdf->SetFont('Helvetica', 'B', 7.5);
$pdf->SetX(12);

$cols = [
    ['Date',         24, 'C'],
    ['Blood Pres.',  22, 'C'],
    ['Blood Sugar',  24, 'C'],
    ['Hemoglobin',   22, 'C'],
    ['Weight',       18, 'C'],
    ['Height',       18, 'C'],
    ['Fitness',      22, 'C'],
    ['Doctor',       36, 'C'],
];

foreach ($cols as $c) {
    $pdf->Cell(24, 6, 'Date', 1, 0, 'C', true);
}
$pdf->Ln();

// Table rows
$alt = false;
foreach ($rows as $i => $r) {
    // Page break check — add page if < 12mm left
    if ($pdf->GetY() > 270) {
        $pdf->AddPage();
    }

    $alt = !$alt;
    $fillRgb = $alt ? [249, 250, 251] : [255, 255, 255];
    $pdf->SetFillColor($fillRgb[0], $fillRgb[1], $fillRgb[2]);
    $pdf->SetFont('Helvetica', '', 7.5);
    $pdf->SetX(12);

    // Date
    $pdf->SetTextColor(8, 51, 68);
    $pdf->Cell(24, 5.5, date('d M Y', strtotime($r['record_date'])), 1, 0, 'C', true);

    // BP
    $pdf->SetTextColor(55, 65, 81);
    $pdf->Cell(22, 5.5, $r['blood_pressure'] ?: '—', 1, 0, 'C', true);

    // Blood Sugar — colored
    $bsc = bsHL($r['blood_sugar']);
    if ($bsc === 'ok')   $pdf->SetTextColor(22, 163, 74);
    elseif ($bsc==='warn') $pdf->SetTextColor(217, 119, 6);
    elseif ($bsc==='bad')  $pdf->SetTextColor(220, 38, 38);
    else $pdf->SetTextColor(55, 65, 81);
    $pdf->Cell(24, 5.5, $r['blood_sugar'] ? $r['blood_sugar'] . ' mg/dL' : '—', 1, 0, 'C', true);

    // Hemoglobin — colored
    $hbc = hbHL($r['hemoglobin']);
    if ($hbc === 'ok')    $pdf->SetTextColor(22, 163, 74);
    elseif ($hbc==='warn') $pdf->SetTextColor(217, 119, 6);
    elseif ($hbc==='bad')  $pdf->SetTextColor(220, 38, 38);
    else $pdf->SetTextColor(55, 65, 81);
    $pdf->Cell(22, 5.5, $r['hemoglobin'] ? $r['hemoglobin'] . ' g/dL' : '—', 1, 0, 'C', true);

    // Weight
    $pdf->SetTextColor(55, 65, 81);
    $pdf->Cell(18, 5.5, $r['weight'] ? $r['weight'] . ' kg' : '—', 1, 0, 'C', true);

    // Height
    $pdf->Cell(18, 5.5, $r['height'] ? $r['height'] . ' cm' : '—', 1, 0, 'C', true);

    // Fitness — colored
    $fc = fitnessHL($r['fitness']);
    if ($fc === 'ok')    $pdf->SetTextColor(22, 163, 74);
    elseif ($fc==='warn') $pdf->SetTextColor(217, 119, 6);
    elseif ($fc==='bad')  $pdf->SetTextColor(220, 38, 38);
    else $pdf->SetTextColor(55, 65, 81);
    $pdf->SetFont('Helvetica', 'B', 7.5);
    $pdf->Cell(22, 5.5, $r['fitness'] ?: '—', 1, 0, 'C', true);

    // Doctor
    $pdf->SetFont('Helvetica', '', 7.5);
    $pdf->SetTextColor(55, 65, 81);
    $doc = $r['doctor_name'] ? 'Dr. ' . $r['doctor_name'] : '—';
    $pdf->Cell(36, 5.5, $doc, 1, 1, 'C', true);
}

$pdf->Ln(3);

/* ── Notes section (records that have notes) ── */
$notes_rows = array_filter($rows, fn($r) => !empty($r['notes']));
if (!empty($notes_rows)) {
    $pdf->Ln(2);
    $pdf->SectionTitle('Doctors\' Notes');

    $alt2 = false;
    foreach ($notes_rows as $r) {
        if ($pdf->GetY() > 265) $pdf->AddPage();

        $alt2 = !$alt2;
        $pdf->SetFillColor($alt2 ? 249 : 255, $alt2 ? 250 : 255, $alt2 ? 251 : 255);
        $pdf->SetX(12);
        $pdf->SetFont('Helvetica', 'B', 8);
        $pdf->SetTextColor(8, 51, 68);
        $pdf->Cell(186, 5,
            date('d M Y', strtotime($r['record_date'])) .
            ($r['doctor_name'] ? '  —  Dr. ' . $r['doctor_name'] : ''),
            0, 1, 'L', true);
        $pdf->SetX(12);
        $pdf->SetFont('Helvetica', 'I', 8);
        $pdf->SetTextColor(55, 65, 81);
        $pdf->MultiCell(186, 5, $r['notes'], 0, 'L');
        $pdf->Ln(1);
    }
}

/* ── Closing declaration ── */
if ($pdf->GetY() > 260) $pdf->AddPage();
$pdf->Ln(4);
$pdf->SetFillColor(240, 253, 244);
$pdf->SetDrawColor(167, 243, 208);
$pdf->SetX(12);
$pdf->SetFont('Helvetica', 'I', 8);
$pdf->SetTextColor(6, 95, 70);
$pdf->MultiCell(186, 5,
    'This health report has been automatically generated by the Organ Donation System of Sri Lanka. ' .
    'The information contained herein is confidential and intended solely for medical professionals and the donor. ' .
    'Generated on ' . date('d M Y \a\t h:i A') . '.',
    1, 'J', true);

/* ── Output ── */
$filename = 'HealthReport_' . preg_replace('/\W+/', '_', $name) . '_' . date('Y-m-d') . '.pdf';
$pdf->Output('D', $filename);   // D = force download
exit();
