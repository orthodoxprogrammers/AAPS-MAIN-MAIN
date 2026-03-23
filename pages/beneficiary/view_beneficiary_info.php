<?php
session_start();
include '../../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'MSWDO') {
    header("Location: ../../login.php");
    exit();
}

if (!isset($_GET['id'])) die("Beneficiary ID not found.");
$id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT * FROM beneficiaries WHERE beneficiary_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$beneficiary = $stmt->get_result()->fetch_assoc();
if (!$beneficiary) die("Beneficiary not found.");

$client = null;
if (!empty($beneficiary['client_id'])) {
    $q = $conn->prepare("SELECT * FROM clients WHERE client_id=?");
    $q->bind_param("i", $beneficiary['client_id']);
    $q->execute();
    $client = $q->get_result()->fetch_assoc();
}

$famStmt = $conn->prepare("SELECT * FROM family_composition WHERE beneficiary_id=?");
$famStmt->bind_param("i", $id); $famStmt->execute();
$family = $famStmt->get_result();

$intakeStmt = $conn->prepare("SELECT * FROM general_intake WHERE beneficiary_id=? ORDER BY intake_date DESC LIMIT 1");
$intakeStmt->bind_param("i", $id); $intakeStmt->execute();
$intake = $intakeStmt->get_result()->fetch_assoc();

$secStmt = $conn->prepare("SELECT sector_name FROM beneficiary_sectors WHERE beneficiary_id=?");
$secStmt->bind_param("i", $id); $secStmt->execute();
$sectors = $secStmt->get_result();

$subStmt = $conn->prepare("SELECT subcategory_name FROM beneficiary_subcategories WHERE beneficiary_id=?");
$subStmt->bind_param("i", $id); $subStmt->execute();
$subcategories = $subStmt->get_result();

$assistStmt = $conn->prepare("SELECT assistance_type, date_received FROM dswd_assistance WHERE beneficiary_id=?");
$assistStmt->bind_param("i", $id); $assistStmt->execute();
$assistance = $assistStmt->get_result();

function v($val){ return htmlspecialchars($val ?? ''); }
function fmtDate($d){ return (!empty($d) && $d !== '0000-00-00') ? date('M d, Y', strtotime($d)) : '—'; }

$ps = (int)($beneficiary['priority_score'] ?? 0);
$prioClass = $ps >= 6 ? 'prio-high' : ($ps >= 3 ? 'prio-mid' : 'prio-low');
$prioLabel = $ps >= 6 ? 'High Priority' : ($ps >= 3 ? 'Medium Priority' : 'Low Priority');
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Beneficiary Profile — AAPS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../css/bootstrap.min.css">
<link rel="stylesheet" href="../../css/bootstrap-icons-1.11.0/bootstrap-icons.css">
<style>
* { box-sizing: border-box; }
body { background: #f4f7fa; font-family: 'DM Sans', sans-serif; margin: 0; padding: 0; }

/* TOP NAV */
.top-nav {
  background: linear-gradient(135deg, #0d2137, #1e4a72);
  padding: 0 28px;
  height: 56px;
  display: flex;
  align-items: center;
  justify-content: space-between;
  position: sticky;
  top: 0;
  z-index: 100;
  box-shadow: 0 2px 8px rgba(0,0,0,0.2);
}

.btn-back {
  height: 34px; padding: 0 14px; border-radius: 7px; font-size: 12.5px;
  font-weight: 600; font-family: 'DM Sans', sans-serif; cursor: pointer;
  display: inline-flex; align-items: center; gap: 6px;
  background: rgba(255,255,255,0.12); color: rgba(255,255,255,0.9);
  border: 1px solid rgba(255,255,255,0.2); text-decoration: none; transition: all 0.2s;
}
.btn-back:hover { background: rgba(255,255,255,0.2); color: #fff; text-decoration: none; }

.nav-title { font-size: 13.5px; font-weight: 500; color: rgba(255,255,255,0.8); }

.nav-actions { display: flex; gap: 8px; align-items: center; }

.btn-nav-action {
  height: 34px; padding: 0 14px; border-radius: 7px; font-size: 12.5px;
  font-weight: 600; font-family: 'DM Sans', sans-serif; cursor: pointer;
  display: inline-flex; align-items: center; gap: 6px; border: none;
  text-decoration: none; transition: all 0.2s;
}
.btn-edit  { background: #c8a44a; color: #0d2137; }
.btn-edit:hover { background: #e8c870; color: #0d2137; text-decoration: none; }
.btn-print { background: rgba(255,255,255,0.12); color: rgba(255,255,255,0.85); border: 1px solid rgba(255,255,255,0.2) !important; }
.btn-print:hover { background: rgba(255,255,255,0.2); color: #fff; text-decoration: none; }

/* HERO */
.profile-hero {
  background: linear-gradient(135deg, #0d2137, #1e4a72);
  padding: 28px 32px;
  display: flex;
  align-items: center;
  gap: 20px;
  flex-wrap: wrap;
}

.profile-avatar {
  width: 64px; height: 64px; border-radius: 50%;
  background: #c8a44a; display: flex; align-items: center;
  justify-content: center; font-size: 26px; font-weight: 700;
  color: #0d2137; font-family: 'Playfair Display', serif;
  border: 3px solid rgba(255,255,255,0.2); flex-shrink: 0;
}

.profile-name { font-family: 'Playfair Display', serif; font-size: 22px; font-weight: 700; color: #fff; margin: 0 0 4px; }
.profile-sub  { font-size: 12px; color: rgba(255,255,255,0.55); margin: 0; }

.prio-badge {
  font-size: 11px; font-weight: 700; padding: 4px 12px; border-radius: 20px;
  display: inline-flex; align-items: center; gap: 5px; margin-left: auto;
}
.prio-high { background: #fee2e2; color: #991b1b; }
.prio-mid  { background: #fef9c3; color: #854d0e; }
.prio-low  { background: rgba(255,255,255,0.15); color: rgba(255,255,255,0.8); }

/* LAYOUT */
.page-body { max-width: 1100px; margin: 0 auto; padding: 24px 24px 40px; }

/* SECTION CARD */
.sec-card {
  background: #fff; border: 1px solid #e2e8f0; border-radius: 10px;
  box-shadow: 0 2px 8px rgba(0,0,0,0.05); margin-bottom: 20px; overflow: hidden;
}

.sec-header {
  padding: 14px 20px; border-bottom: 1px solid #f1f5f9;
  display: flex; align-items: center; gap: 10px;
  background: #fafbfc;
}

.sec-icon {
  width: 30px; height: 30px; border-radius: 7px; display: flex;
  align-items: center; justify-content: center; font-size: 13px; flex-shrink: 0;
}
.si-navy   { background: rgba(13,33,55,0.08);  color: #1e4a72; }
.si-blue   { background: rgba(59,130,246,0.10); color: #2563eb; }
.si-green  { background: rgba(34,197,94,0.10);  color: #16a34a; }
.si-purple { background: rgba(139,92,246,0.10); color: #7c3aed; }
.si-gold   { background: rgba(200,164,74,0.12); color: #c8a44a; }
.si-red    { background: rgba(224,82,82,0.10);  color: #dc2626; }

.sec-title { font-size: 13px; font-weight: 700; color: #0d2137; }

.sec-body { padding: 20px; }

/* FIELD */
.field-group { margin-bottom: 14px; }
.field-label { font-size: 10.5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px; color: #94a3b8; margin-bottom: 4px; display: block; }
.field-val { font-size: 13.5px; color: #0d2137; font-weight: 500; }
.field-val.empty { color: #cbd5e1; font-style: italic; font-weight: 400; font-size: 13px; }

/* BADGES */
.sec-badge {
  font-size: 11px; font-weight: 600; padding: 3px 10px; border-radius: 20px;
  display: inline-block; margin: 2px;
}
.badge-sector { background: rgba(30,74,114,0.10); color: #1e4a72; border: 1px solid rgba(30,74,114,0.15); }
.badge-sub    { background: rgba(124,58,237,0.10); color: #7c3aed; border: 1px solid rgba(124,58,237,0.15); }
.badge-tag    { background: rgba(200,164,74,0.12); color: #b45309; border: 1px solid rgba(200,164,74,0.2); }

/* INTAKE STATUS */
.status-badge {
  font-size: 11px; font-weight: 600; padding: 3px 12px; border-radius: 20px; display: inline-block;
}
.sb-pending   { background: #fef9c3; color: #854d0e; }
.sb-approved  { background: #dcfce7; color: #166534; }
.sb-released  { background: #dbeafe; color: #1e40af; }
.sb-cancelled { background: #fee2e2; color: #991b1b; }

/* CHECKBOX DISPLAY */
.cb-item { display: inline-flex; align-items: center; gap: 6px; margin-right: 16px; font-size: 13px; color: #475569; }
.cb-box { width: 16px; height: 16px; border-radius: 4px; border: 1.5px solid #e2e8f0; background: #f8fafc; display: flex; align-items: center; justify-content: center; flex-shrink: 0; }
.cb-box.checked { background: #1e4a72; border-color: #1e4a72; color: #fff; font-size: 10px; }

/* TABLE */
.info-table { width: 100%; border-collapse: collapse; font-size: 13px; }
.info-table th { background: #f8fafc; color: #64748b; font-size: 10.5px; font-weight: 600; text-transform: uppercase; letter-spacing: 0.4px; padding: 9px 14px; border-bottom: 1px solid #e2e8f0; text-align: left; }
.info-table td { padding: 10px 14px; border-bottom: 1px solid #f1f5f9; color: #0d2137; vertical-align: middle; }
.info-table tbody tr:last-child td { border-bottom: none; }
.info-table tbody tr:hover { background: #f8fafc; }

/* DIVIDER */
.sec-divider { height: 1px; background: #f1f5f9; margin: 0 20px; }

/* 4PS / PHILHEALTH PILLS */
.yn-yes { background: #dcfce7; color: #166534; font-size: 11px; font-weight: 600; padding: 2px 10px; border-radius: 20px; }
.yn-no  { background: #f1f5f9; color: #64748b; font-size: 11px; font-weight: 600; padding: 2px 10px; border-radius: 20px; }

/* PRINT DROPDOWN */
.print-dropdown { position: relative; display: inline-block; }
.print-menu {
  display: none; position: absolute; right: 0; top: 40px; background: #fff;
  border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 16px rgba(0,0,0,0.12);
  min-width: 200px; z-index: 200; overflow: hidden;
}
.print-menu a {
  display: flex; align-items: center; gap: 8px; padding: 10px 16px;
  font-size: 12.5px; color: #0d2137; text-decoration: none; transition: background 0.15s;
  font-family: 'DM Sans', sans-serif;
}
.print-menu a:hover { background: #f8fafc; }
.print-menu.open { display: block; }
</style>
</head>
<body>

<!-- TOP NAV -->
<div class="top-nav">
  <a href="../../pages/beneficiary/beneficiary.php" class="btn-back">
    <i class="bi bi-arrow-left"></i> Back
  </a>
  <div class="nav-title">Beneficiary Profile</div>
  <div class="nav-actions">
    <a href="../../pages/beneficiary/edit_beneficiary.php?id=<?= $id ?>" class="btn-nav-action btn-edit">
      <i class="bi bi-pencil"></i> Edit
    </a>
    <div class="print-dropdown">
      <button class="btn-nav-action btn-print" onclick="togglePrintMenu()">
        <i class="bi bi-printer"></i> Print <i class="bi bi-chevron-down" style="font-size:9px;"></i>
      </button>
      <div class="print-menu" id="printMenu">
        <a href="../../pages/print/print_beneficiary.php?id=<?= $id ?>" target="_blank">
          <i class="bi bi-file-person" style="color:#1e4a72;"></i> Information Sheet
        </a>
        <a href="../../pages/print/print_general_intake.php?id=<?= $id ?>" target="_blank">
          <i class="bi bi-file-text" style="color:#16a34a;"></i> General Intake
        </a>
        <a href="../../pages/print/print_certificate_of_eligibility.php?id=<?= $id ?>" target="_blank">
          <i class="bi bi-award" style="color:#c8a44a;"></i> Certificate of Eligibility
        </a>
      </div>
    </div>
  </div>
</div>

<!-- PROFILE HERO -->
<div class="profile-hero">
  <div class="profile-avatar"><?= strtoupper(substr($beneficiary['first_name'] ?? 'B', 0, 1)) ?></div>
  <div>
    <div class="profile-name"><?= v($beneficiary['last_name']) ?>, <?= v($beneficiary['first_name']) ?> <?= v($beneficiary['middle_name']) ?></div>
    <div class="profile-sub">
      ID #<?= $id ?> &nbsp;·&nbsp;
      Barangay <?= v($beneficiary['barangay']) ?> &nbsp;·&nbsp;
      <?= v($beneficiary['sex']) ?>, <?= v($beneficiary['age']) ?> yrs
    </div>
  </div>
  <span class="prio-badge <?= $prioClass ?>">
    <i class="bi bi-lightning-fill"></i> Score <?= $ps ?> — <?= $prioLabel ?>
  </span>
</div>

<div class="page-body">

  <div class="row g-4">
    <div class="col-lg-8">

      <!-- BENEFICIARY INFO -->
      <div class="sec-card">
        <div class="sec-header">
          <div class="sec-icon si-navy"><i class="bi bi-person-fill"></i></div>
          <div class="sec-title">Beneficiary Information</div>
          <?php if ($beneficiary['is_4ps']): ?><span class="yn-yes ms-auto">4Ps</span><?php endif; ?>
          <?php if ($beneficiary['philhealth_member']): ?><span class="yn-yes" style="margin-left:4px;">PhilHealth</span><?php endif; ?>
        </div>
        <div class="sec-body">
          <div class="row">
            <div class="col-md-3"><div class="field-group"><span class="field-label">Last Name</span><div class="field-val <?= empty($beneficiary['last_name']) ? 'empty' : '' ?>"><?= $beneficiary['last_name'] ? v($beneficiary['last_name']) : '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">First Name</span><div class="field-val"><?= v($beneficiary['first_name']) ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Middle Name</span><div class="field-val <?= empty($beneficiary['middle_name']) ? 'empty' : '' ?>"><?= $beneficiary['middle_name'] ? v($beneficiary['middle_name']) : '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Ext</span><div class="field-val <?= empty($beneficiary['ext']) ? 'empty' : '' ?>"><?= $beneficiary['ext'] ? v($beneficiary['ext']) : '—' ?></div></div></div>
            <div class="col-md-4"><div class="field-group"><span class="field-label">Street Address</span><div class="field-val <?= empty($beneficiary['street_address']) ? 'empty' : '' ?>"><?= $beneficiary['street_address'] ? v($beneficiary['street_address']) : '—' ?></div></div></div>
            <div class="col-md-4"><div class="field-group"><span class="field-label">Barangay</span><div class="field-val"><?= v($beneficiary['barangay']) ?: '—' ?></div></div></div>
            <div class="col-md-4"><div class="field-group"><span class="field-label">City/Municipality</span><div class="field-val"><?= v($beneficiary['city']) ?: '—' ?></div></div></div>
            <div class="col-md-4"><div class="field-group"><span class="field-label">Province</span><div class="field-val"><?= v($beneficiary['province']) ?: '—' ?></div></div></div>
            <div class="col-md-4"><div class="field-group"><span class="field-label">Region</span><div class="field-val"><?= v($beneficiary['region']) ?: '—' ?></div></div></div>
            <div class="col-md-4"><div class="field-group"><span class="field-label">Mobile No.</span><div class="field-val"><?= v($beneficiary['mobile_number']) ?: '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Birthdate</span><div class="field-val"><?= fmtDate($beneficiary['birthdate']) ?></div></div></div>
            <div class="col-md-1"><div class="field-group"><span class="field-label">Age</span><div class="field-val"><?= v($beneficiary['age']) ?: '—' ?></div></div></div>
            <div class="col-md-2"><div class="field-group"><span class="field-label">Sex</span><div class="field-val"><?= v($beneficiary['sex']) ?: '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Civil Status</span><div class="field-val"><?= v($beneficiary['civil_status']) ?: '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Occupation</span><div class="field-val"><?= v($beneficiary['occupation']) ?: '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Monthly Income</span><div class="field-val"><?= $beneficiary['monthly_income'] ? '₱' . number_format($beneficiary['monthly_income'], 2) : '—' ?></div></div></div>
          </div>
        </div>
      </div>

      <!-- CLIENT INFO -->
      <div class="sec-card">
        <div class="sec-header">
          <div class="sec-icon si-blue"><i class="bi bi-people-fill"></i></div>
          <div class="sec-title">Client / Representative</div>
        </div>
        <div class="sec-body">
          <?php if ($client): ?>
          <div class="row">
            <div class="col-md-3"><div class="field-group"><span class="field-label">Last Name</span><div class="field-val"><?= v($client['last_name']) ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">First Name</span><div class="field-val"><?= v($client['first_name']) ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Middle Name</span><div class="field-val"><?= v($client['middle_name']) ?: '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Relationship</span><div class="field-val"><?= v($client['relationship_to_beneficiary']) ?: '—' ?></div></div></div>
            <div class="col-md-4"><div class="field-group"><span class="field-label">Mobile No.</span><div class="field-val"><?= v($client['mobile_number']) ?: '—' ?></div></div></div>
            <div class="col-md-4"><div class="field-group"><span class="field-label">Birthdate</span><div class="field-val"><?= fmtDate($client['birthdate']) ?></div></div></div>
            <div class="col-md-2"><div class="field-group"><span class="field-label">Age</span><div class="field-val"><?= v($client['age']) ?: '—' ?></div></div></div>
            <div class="col-md-2"><div class="field-group"><span class="field-label">Sex</span><div class="field-val"><?= v($client['sex']) ?: '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Occupation</span><div class="field-val"><?= v($client['occupation']) ?: '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Monthly Income</span><div class="field-val"><?= $client['monthly_income'] ? '₱' . number_format($client['monthly_income'], 2) : '—' ?></div></div></div>
          </div>
          <?php else: ?>
          <p style="color:#94a3b8; font-size:13px; margin:0; font-style:italic;">No client/representative — beneficiary is the client.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- GENERAL INTAKE -->
      <div class="sec-card">
        <div class="sec-header">
          <div class="sec-icon si-green"><i class="bi bi-clipboard2-pulse-fill"></i></div>
          <div class="sec-title">General Intake</div>
          <?php if ($intake):
            $sc = match(strtolower($intake['status'] ?? '')) {
              'approved'  => 'sb-approved',
              'released'  => 'sb-released',
              'cancelled' => 'sb-cancelled',
              default     => 'sb-pending'
            };
          ?>
          <span class="status-badge <?= $sc ?> ms-auto"><?= v($intake['status'] ?? 'Pending') ?></span>
          <?php endif; ?>
        </div>
        <div class="sec-body">
          <?php if ($intake): ?>
          <div class="row">
            <div class="col-md-12 mb-3">
              <span class="field-label">Program</span>
              <div style="margin-top:6px;">
                <span class="cb-item">
                  <span class="cb-box <?= $intake['aics'] ? 'checked' : '' ?>"><?= $intake['aics'] ? '✓' : '' ?></span> AICS
                </span>
                <span class="cb-item">
                  <span class="cb-box <?= $intake['akap'] ? 'checked' : '' ?>"><?= $intake['akap'] ? '✓' : '' ?></span> AKAP
                </span>
                <?php if (!empty($intake['others_program'])): ?>
                <span class="cb-item"><span class="cb-box checked">✓</span> <?= v($intake['others_program']) ?></span>
                <?php endif; ?>
              </div>
            </div>
            <div class="col-md-12 mb-3">
              <span class="field-label">Location</span>
              <div style="margin-top:6px;">
                <span class="cb-item"><span class="cb-box <?= $intake['onsite'] ? 'checked' : '' ?>"><?= $intake['onsite'] ? '✓' : '' ?></span> Onsite</span>
                <span class="cb-item"><span class="cb-box <?= $intake['malasakit_center'] ? 'checked' : '' ?>"><?= $intake['malasakit_center'] ? '✓' : '' ?></span> Malasakit Center</span>
                <span class="cb-item"><span class="cb-box <?= $intake['offsite'] ? 'checked' : '' ?>"><?= $intake['offsite'] ? '✓' : '' ?></span> Offsite</span>
              </div>
            </div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Visit Type</span><div class="field-val"><?= v($intake['visit_type']) ?: '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Client Source</span><div class="field-val"><?= v($intake['client_source']) ?: '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Intake Date</span><div class="field-val"><?= fmtDate($intake['intake_date']) ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Amount Needed</span><div class="field-val"><?= $intake['amount_needed'] ? '₱' . number_format($intake['amount_needed'], 2) : '—' ?></div></div></div>
            <div class="col-md-3"><div class="field-group"><span class="field-label">Amount Released</span><div class="field-val"><?= !empty($intake['amount_released']) ? '₱' . number_format($intake['amount_released'], 2) : '—' ?></div></div></div>
            <div class="col-md-9"><div class="field-group"><span class="field-label">Purpose of Assistance</span><div class="field-val"><?= v($intake['purpose_of_assistance']) ?: '—' ?></div></div></div>
            <?php if (!empty($intake['diagnosis_or_cause_of_death'])): ?>
            <div class="col-md-12"><div class="field-group"><span class="field-label">Diagnosis / Cause of Death</span><div class="field-val"><?= v($intake['diagnosis_or_cause_of_death']) ?></div></div></div>
            <?php endif; ?>
          </div>
          <?php else: ?>
          <p style="color:#94a3b8; font-size:13px; margin:0; font-style:italic;">No intake record found.</p>
          <?php endif; ?>
        </div>
      </div>

      <!-- FAMILY COMPOSITION -->
      <div class="sec-card">
        <div class="sec-header">
          <div class="sec-icon si-purple"><i class="bi bi-house-heart-fill"></i></div>
          <div class="sec-title">Family Composition</div>
        </div>
        <div class="sec-body" style="padding:0;">
          <?php if ($family->num_rows > 0): ?>
          <table class="info-table">
            <thead><tr><th>#</th><th>Full Name</th><th>Relationship</th><th>Age</th><th>Occupation</th><th>Monthly Income</th></tr></thead>
            <tbody>
              <?php $i=1; while ($row = $family->fetch_assoc()): ?>
              <tr>
                <td style="color:#94a3b8;"><?= $i++ ?></td>
                <td style="font-weight:500;"><?= v($row['full_name']) ?></td>
                <td><?= v($row['relationship_to_beneficiary']) ?></td>
                <td><?= v($row['age']) ?></td>
                <td><?= v($row['occupation']) ?: '—' ?></td>
                <td><?= $row['monthly_income'] ? '₱' . number_format($row['monthly_income'], 2) : '—' ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div style="padding:20px;"><p style="color:#94a3b8; font-size:13px; margin:0; font-style:italic;">No family composition recorded.</p></div>
          <?php endif; ?>
        </div>
      </div>

      <!-- DSWD ASSISTANCE -->
      <div class="sec-card">
        <div class="sec-header">
          <div class="sec-icon si-red"><i class="bi bi-shield-fill-check"></i></div>
          <div class="sec-title">Previous DSWD Assistance</div>
        </div>
        <div class="sec-body" style="padding:0;">
          <?php if ($assistance->num_rows > 0): ?>
          <table class="info-table">
            <thead><tr><th>Assistance Type</th><th>Date Received</th></tr></thead>
            <tbody>
              <?php while ($row = $assistance->fetch_assoc()): ?>
              <tr>
                <td><?= v($row['assistance_type']) ?></td>
                <td><?= fmtDate($row['date_received']) ?></td>
              </tr>
              <?php endwhile; ?>
            </tbody>
          </table>
          <?php else: ?>
          <div style="padding:20px;"><p style="color:#94a3b8; font-size:13px; margin:0; font-style:italic;">No previous DSWD assistance recorded.</p></div>
          <?php endif; ?>
        </div>
      </div>

    </div>

    <!-- RIGHT SIDEBAR -->
    <div class="col-lg-4">

      <!-- SECTORS -->
      <div class="sec-card">
        <div class="sec-header">
          <div class="sec-icon si-gold"><i class="bi bi-tags-fill"></i></div>
          <div class="sec-title">Sectors & Classifications</div>
        </div>
        <div class="sec-body">
          <div class="field-label" style="margin-bottom:8px;">Target Sectors</div>
          <div style="margin-bottom:14px;">
            <?php
            $hasSec = false;
            while ($row = $sectors->fetch_assoc()) {
              $hasSec = true;
              echo '<span class="sec-badge badge-sector">' . v($row['sector_name']) . '</span>';
            }
            if (!$hasSec) echo '<span style="color:#94a3b8;font-size:12px;font-style:italic;">None recorded</span>';
            ?>
          </div>
          <div class="field-label" style="margin-bottom:8px;">Sub Categories & Tags</div>
          <div>
            <?php
            $hasSub = false;
            while ($row = $subcategories->fetch_assoc()) {
              $hasSub = true;
              $cls = in_array($row['subcategory_name'], ['Stateless Person','Asylum Seekers','Refugees','Recovering PWUD']) ? 'badge-tag' : 'badge-sub';
              echo '<span class="sec-badge ' . $cls . '">' . v($row['subcategory_name']) . '</span>';
            }
            if (!$hasSub) echo '<span style="color:#94a3b8;font-size:12px;font-style:italic;">None recorded</span>';
            ?>
          </div>
        </div>
      </div>

      <!-- QUICK INFO -->
      <div class="sec-card">
        <div class="sec-header">
          <div class="sec-icon si-navy"><i class="bi bi-info-circle-fill"></i></div>
          <div class="sec-title">Quick Info</div>
        </div>
        <div class="sec-body">
          <div class="field-group"><span class="field-label">4Ps Member</span>
            <span class="<?= $beneficiary['is_4ps'] ? 'yn-yes' : 'yn-no' ?>"><?= $beneficiary['is_4ps'] ? 'Yes' : 'No' ?></span>
          </div>
          <div class="field-group"><span class="field-label">PhilHealth Member</span>
            <span class="<?= $beneficiary['philhealth_member'] ? 'yn-yes' : 'yn-no' ?>"><?= $beneficiary['philhealth_member'] ? 'Yes' : 'No' ?></span>
          </div>
          <div class="field-group"><span class="field-label">DSWD Assistance Received</span>
            <span class="<?= $beneficiary['received_dswd_assistance'] ? 'yn-yes' : 'yn-no' ?>"><?= $beneficiary['received_dswd_assistance'] ? 'Yes' : 'No' ?></span>
          </div>
          <div class="field-group"><span class="field-label">Monthly Income</span>
            <div class="field-val"><?= $beneficiary['monthly_income'] ? '₱' . number_format($beneficiary['monthly_income'], 2) : '—' ?></div>
          </div>
          <div class="field-group" style="margin-bottom:0;"><span class="field-label">Priority Score</span>
            <span class="prio-badge <?= $prioClass ?>" style="font-size:12px;">
              <i class="bi bi-lightning-fill"></i> <?= $ps ?> — <?= $prioLabel ?>
            </span>
          </div>
        </div>
      </div>

    </div>
  </div>
</div>

<script>
function togglePrintMenu(){
  document.getElementById('printMenu').classList.toggle('open');
}
document.addEventListener('click', function(e){
  if (!e.target.closest('.print-dropdown')) {
    document.getElementById('printMenu').classList.remove('open');
  }
});
</script>
</body>
</html>
