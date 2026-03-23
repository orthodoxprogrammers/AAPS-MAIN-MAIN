<?php
session_start();
include __DIR__ . '/../../config/db.php';

/* RBAC — check FIRST before any DB queries */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'MSWDO') {
    header("Location: ../../login.php");
    exit();
}

if (!isset($_GET['id'])) die("Beneficiary ID missing.");
$id = (int)$_GET['id'];

/* FETCH BARANGAYS */
$barangays = [];
$bResult = mysqli_query($conn, "SELECT DISTINCT barangay FROM users WHERE role_id=2 AND barangay IS NOT NULL AND barangay != '' ORDER BY barangay ASC");
while ($row = mysqli_fetch_assoc($bResult)) $barangays[] = $row['barangay'];

/* BENEFICIARY */
$stmt = $conn->prepare("SELECT * FROM beneficiaries WHERE beneficiary_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$beneficiary = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$beneficiary) die("Beneficiary not found.");

/* CLIENT */
$client = null;
if (!empty($beneficiary['client_id'])) {
    $stmt = $conn->prepare("SELECT * FROM clients WHERE client_id=?");
    $stmt->bind_param("i", $beneficiary['client_id']);
    $stmt->execute();
    $client = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}

/* FAMILY */
$stmt = $conn->prepare("SELECT * FROM family_composition WHERE beneficiary_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$family = $stmt->get_result();
$stmt->close();

/* INTAKE */
$stmt = $conn->prepare("SELECT * FROM general_intake WHERE beneficiary_id=? ORDER BY intake_date DESC LIMIT 1");
$stmt->bind_param("i", $id);
$stmt->execute();
$intake = $stmt->get_result()->fetch_assoc();
$stmt->close();

/* SECTORS */
$sectorList = [];
$stmt = $conn->prepare("SELECT sector_name FROM beneficiary_sectors WHERE beneficiary_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $sectorList[] = $row['sector_name'];
$stmt->close();

/* SUBCATEGORIES */
$subList = [];
$stmt = $conn->prepare("SELECT subcategory_name FROM beneficiary_subcategories WHERE beneficiary_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$res = $stmt->get_result();
while ($row = $res->fetch_assoc()) $subList[] = $row['subcategory_name'];
$stmt->close();

/* DSWD ASSISTANCE */
$stmt = $conn->prepare("SELECT assistance_id, assistance_type, date_received FROM dswd_assistance WHERE beneficiary_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$assistance = $stmt->get_result();
$stmt->close();

/* HELPERS */
function v($val){ return htmlspecialchars($val ?? ''); }
function sel($a, $b){ return $a == $b ? 'selected' : ''; }
function chk($val, $list){ return in_array($val, $list) ? 'checked' : ''; }
function fmtDateInput($d){ return (!empty($d) && $d !== '0000-00-00') ? $d : ''; }

$allSectors = ["FHONA","WEDC","PWD","CNSP","SC","YNSP","PLHIV"];
$allSubs    = ["Solo Parent","Indigenous People","Street Dwellers","KIA/WIA","4Ps Beneficiary"];
$allTags    = ["Stateless Person","Asylum Seekers","Refugees","Recovering PWUD"];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Edit Beneficiary — AAPS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../css/bootstrap.min.css">
<link rel="stylesheet" href="../../css/bootstrap-icons-1.11.0/bootstrap-icons.css">
<link rel="stylesheet" href="../../css/style.css">
<style>
body { background:#f4f7fa; font-family:'DM Sans',sans-serif; margin:0; }
.top-nav { background:linear-gradient(135deg,#0d2137,#1e4a72); height:56px; padding:0 28px; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:100; box-shadow:0 2px 8px rgba(0,0,0,0.2); }
.btn-back { height:34px; padding:0 14px; border-radius:7px; font-size:12.5px; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.12); color:rgba(255,255,255,0.9); border:1px solid rgba(255,255,255,0.2); text-decoration:none; transition:all 0.2s; }
.btn-back:hover { background:rgba(255,255,255,0.2); color:#fff; text-decoration:none; }
.nav-title { font-size:13.5px; font-weight:500; color:rgba(255,255,255,0.8); }
.step-progress { display:flex; align-items:center; gap:0; padding:14px 32px; background:#fff; border-bottom:1px solid #e2e8f0; flex-wrap:wrap; gap:4px; }
.step-dot { display:flex; align-items:center; gap:7px; }
.step-circle { width:26px; height:26px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:11px; font-weight:700; font-family:'DM Sans',sans-serif; transition:all 0.2s; flex-shrink:0; }
.step-circle.done    { background:#1e4a72; color:#fff; }
.step-circle.current { background:#c8a44a; color:#0d2137; }
.step-circle.pending { background:#f1f5f9; color:#94a3b8; border:1.5px solid #e2e8f0; }
.step-label { font-size:11px; font-weight:500; color:#0d2137; font-family:'DM Sans',sans-serif; white-space:nowrap; }
.step-label.pending { color:#94a3b8; }
.step-line { flex:1; min-width:16px; height:2px; background:#e2e8f0; margin:0 6px; }
.step-line.done { background:#1e4a72; }
.form-wrap { max-width:1100px; margin:0 auto; padding:24px 28px 40px; }
.section-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.05); padding:24px; }
.section-title { font-size:13px; font-weight:700; color:#0d2137; border-left:3px solid #c8a44a; padding-left:10px; margin-bottom:18px; }
.step { display:none; }
.step.active { display:block; }
input[type="checkbox"].form-check-input { width:16px!important; height:16px!important; }
label { font-size:12px; color:#475569; margin-bottom:2px; }
.form-control { border:1.5px solid #e2e8f0; border-radius:7px; font-size:13px; font-family:'DM Sans',sans-serif; color:#0d2137; }
.form-control:focus { border-color:#1e4a72; box-shadow:0 0 0 3px rgba(30,74,114,0.08); }
.step-nav { display:flex; gap:10px; margin-top:24px; padding-top:20px; border-top:1px solid #f1f5f9; }
.btn-step { height:40px; padding:0 20px; border-radius:8px; font-size:13px; font-weight:600; font-family:'DM Sans',sans-serif; cursor:pointer; display:inline-flex; align-items:center; gap:7px; border:none; transition:all 0.2s; }
.btn-prev { background:#f1f5f9; color:#475569; }
.btn-next { background:linear-gradient(135deg,#163552,#1e4a72); color:#fff; box-shadow:0 3px 10px rgba(13,33,55,0.2); }
.btn-next:hover { transform:translateY(-1px); }
.btn-save { background:linear-gradient(135deg,#c8a44a,#e8c870); color:#0d2137; box-shadow:0 3px 10px rgba(200,164,74,0.25); }
.btn-save:hover { transform:translateY(-1px); }
</style>
</head>
<body>
<div class="top-nav">
  <a href="../../pages/beneficiary/view_beneficiary_info.php?id=<?= $id ?>" class="btn-back"><i class="bi bi-arrow-left"></i> Back</a>
  <div class="nav-title">Edit Beneficiary — <?= htmlspecialchars($beneficiary['last_name'] . ', ' . $beneficiary['first_name']) ?></div>
  <div style="width:80px;"></div>
</div>
<div class="step-progress">
  <div class="step-dot"><div class="step-circle current" id="sc1">1</div><span class="step-label" id="sl1">Client</span></div>
  <div class="step-line" id="line1"></div>
  <div class="step-dot"><div class="step-circle pending" id="sc2">2</div><span class="step-label pending" id="sl2">Beneficiary</span></div>
  <div class="step-line" id="line2"></div>
  <div class="step-dot"><div class="step-circle pending" id="sc3">3</div><span class="step-label pending" id="sl3">Family</span></div>
  <div class="step-line" id="line3"></div>
  <div class="step-dot"><div class="step-circle pending" id="sc4">4</div><span class="step-label pending" id="sl4">DSWD</span></div>
  <div class="step-line" id="line4"></div>
  <div class="step-dot"><div class="step-circle pending" id="sc5">5</div><span class="step-label pending" id="sl5">Intake</span></div>
  <div class="step-line" id="line5"></div>
  <div class="step-dot"><div class="step-circle pending" id="sc6">6</div><span class="step-label pending" id="sl6">Sectors</span></div>
</div>
<div class="form-wrap">
  <div class="section-card">
    <form method="POST" action="../../pages/beneficiary/update_beneficiary.php">
    <input type="hidden" name="beneficiary_id" value="<?= $id ?>">

    <!-- STEP 1: CLIENT -->
    <div class="step active">
      <div class="section-title">Client / Representative Information</div>
      <div class="row">
        <div class="col-md-3 mb-3"><label>Last Name</label><input type="text" name="c_last" class="form-control form-control-sm" value="<?= v($client['last_name'] ?? '') ?>"></div>
        <div class="col-md-3 mb-3"><label>First Name</label><input type="text" name="c_first" class="form-control form-control-sm" value="<?= v($client['first_name'] ?? '') ?>"></div>
        <div class="col-md-3 mb-3"><label>Middle Name</label><input type="text" name="c_middle" class="form-control form-control-sm" value="<?= v($client['middle_name'] ?? '') ?>"></div>
        <div class="col-md-3 mb-3"><label>Ext</label><input type="text" name="c_ext" class="form-control form-control-sm" value="<?= v($client['ext'] ?? '') ?>"></div>
        <div class="col-md-4 mb-3"><label>Street Address</label><input type="text" name="c_street" class="form-control form-control-sm" value="<?= v($client['street_address'] ?? '') ?>"></div>
        <div class="col-md-4 mb-3">
          <label>Barangay</label>
          <select name="c_barangay" class="form-control form-control-sm">
            <option value="">Select Barangay</option>
            <?php foreach ($barangays as $b): ?>
            <option value="<?= v($b) ?>" <?= sel($client['barangay'] ?? '', $b) ?>><?= v($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4 mb-3"><label>City/Municipality</label><input type="text" name="c_city" class="form-control form-control-sm" value="<?= v($client['city'] ?? '') ?>"></div>
        <div class="col-md-4 mb-3"><label>Province</label><input type="text" name="c_province" class="form-control form-control-sm" value="<?= v($client['province'] ?? '') ?>"></div>
        <div class="col-md-4 mb-3"><label>Region</label><input type="text" name="c_region" class="form-control form-control-sm" value="<?= v($client['region'] ?? '') ?>"></div>
        <div class="col-md-4 mb-3"><label>Mobile No.</label><input type="text" name="c_mobile" class="form-control form-control-sm" value="<?= v($client['mobile_number'] ?? '') ?>"></div>
        <div class="col-md-3 mb-3"><label>Birthdate</label><input type="date" name="c_birthdate" id="c_birthdate" class="form-control form-control-sm" value="<?= fmtDateInput($client['birthdate'] ?? '') ?>"></div>
        <div class="col-md-1 mb-3"><label>Age</label><input type="number" name="c_age" id="c_age" class="form-control form-control-sm" value="<?= v($client['age'] ?? '') ?>"></div>
        <div class="col-md-2 mb-3">
          <label>Sex</label>
          <select name="c_sex" class="form-control form-control-sm">
            <option value="Male" <?= sel($client['sex'] ?? '', 'Male') ?>>Male</option>
            <option value="Female" <?= sel($client['sex'] ?? '', 'Female') ?>>Female</option>
          </select>
        </div>
        <div class="col-md-3 mb-3"><label>Civil Status</label><input type="text" name="c_civil" class="form-control form-control-sm" value="<?= v($client['civil_status'] ?? '') ?>"></div>
        <div class="col-md-4 mb-3"><label>Occupation</label><input type="text" name="c_occupation" class="form-control form-control-sm" value="<?= v($client['occupation'] ?? '') ?>"></div>
        <div class="col-md-4 mb-3"><label>Monthly Income</label><input type="number" name="c_income" class="form-control form-control-sm" value="<?= v($client['monthly_income'] ?? '') ?>"></div>
        <div class="col-md-4 mb-3"><label>Relationship to Beneficiary</label><input type="text" name="c_relationship" class="form-control form-control-sm" value="<?= v($client['relationship_to_beneficiary'] ?? '') ?>"></div>
      </div>
    </div>

    <!-- STEP 2: BENEFICIARY -->
    <div class="step">
      <div class="section-title">Beneficiary Information</div>
      <div class="row">
        <div class="col-md-3 mb-3"><label>Last Name</label><input type="text" name="b_last" class="form-control form-control-sm" value="<?= v($beneficiary['last_name']) ?>" required></div>
        <div class="col-md-3 mb-3"><label>First Name</label><input type="text" name="b_first" class="form-control form-control-sm" value="<?= v($beneficiary['first_name']) ?>" required></div>
        <div class="col-md-3 mb-3"><label>Middle Name</label><input type="text" name="b_middle" class="form-control form-control-sm" value="<?= v($beneficiary['middle_name']) ?>"></div>
        <div class="col-md-3 mb-3"><label>Ext</label><input type="text" name="b_ext" class="form-control form-control-sm" value="<?= v($beneficiary['ext']) ?>"></div>
        <div class="col-md-4 mb-3"><label>Street Address</label><input type="text" name="b_street" class="form-control form-control-sm" value="<?= v($beneficiary['street_address']) ?>"></div>
        <div class="col-md-4 mb-3">
          <label>Barangay</label>
          <select name="b_barangay" class="form-control form-control-sm">
            <option value="">Select Barangay</option>
            <?php foreach ($barangays as $b): ?>
            <option value="<?= v($b) ?>" <?= sel($beneficiary['barangay'], $b) ?>><?= v($b) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-md-4 mb-3"><label>City/Municipality</label><input type="text" name="b_city" class="form-control form-control-sm" value="<?= v($beneficiary['city']) ?>"></div>
        <div class="col-md-4 mb-3"><label>Province</label><input type="text" name="b_province" class="form-control form-control-sm" value="<?= v($beneficiary['province']) ?>"></div>
        <div class="col-md-4 mb-3"><label>Region</label><input type="text" name="b_region" class="form-control form-control-sm" value="<?= v($beneficiary['region']) ?>"></div>
        <div class="col-md-4 mb-3"><label>Mobile No.</label><input type="text" name="b_mobile" class="form-control form-control-sm" value="<?= v($beneficiary['mobile_number']) ?>"></div>
        <div class="col-md-3 mb-3"><label>Birthdate</label><input type="date" name="b_birthdate" id="b_birthdate" class="form-control form-control-sm" value="<?= fmtDateInput($beneficiary['birthdate']) ?>"></div>
        <div class="col-md-1 mb-3"><label>Age</label><input type="number" name="b_age" id="b_age" class="form-control form-control-sm" value="<?= v($beneficiary['age']) ?>"></div>
        <div class="col-md-2 mb-3">
          <label>Sex</label>
          <select name="b_sex" class="form-control form-control-sm">
            <option value="Male" <?= sel($beneficiary['sex'], 'Male') ?>>Male</option>
            <option value="Female" <?= sel($beneficiary['sex'], 'Female') ?>>Female</option>
          </select>
        </div>
        <div class="col-md-3 mb-3"><label>Civil Status</label><input type="text" name="b_civil" class="form-control form-control-sm" value="<?= v($beneficiary['civil_status']) ?>"></div>
        <div class="col-md-4 mb-3"><label>Occupation</label><input type="text" name="b_occupation" class="form-control form-control-sm" value="<?= v($beneficiary['occupation']) ?>"></div>
        <div class="col-md-4 mb-3"><label>Monthly Income</label><input type="number" name="b_income" class="form-control form-control-sm" value="<?= v($beneficiary['monthly_income']) ?>"></div>
        <div class="col-md-2 mb-3">
          <label>4Ps Member</label>
          <select name="b_is_4ps" class="form-control form-control-sm">
            <option value="0" <?= sel($beneficiary['is_4ps'], '0') ?>>No</option>
            <option value="1" <?= sel($beneficiary['is_4ps'], '1') ?>>Yes</option>
          </select>
        </div>
        <div class="col-md-2 mb-3">
          <label>PhilHealth Member</label>
          <select name="b_philhealth" class="form-control form-control-sm">
            <option value="0" <?= sel($beneficiary['philhealth_member'], '0') ?>>No</option>
            <option value="1" <?= sel($beneficiary['philhealth_member'], '1') ?>>Yes</option>
          </select>
        </div>
      </div>
    </div>

    <!-- STEP 3: FAMILY -->
    <div class="step">
      <div class="section-title">Family Composition</div>
      <table class="table table-sm table-bordered">
        <thead class="table-light">
          <tr><th>Name</th><th>Relationship</th><th>Age</th><th>Occupation</th><th>Income</th><th></th></tr>
        </thead>
        <tbody id="family_table">
          <?php while ($row = $family->fetch_assoc()): ?>
          <tr>
            <td><input name="fam_name[]" class="form-control form-control-sm" value="<?= v($row['full_name']) ?>"></td>
            <td><input name="fam_relation[]" class="form-control form-control-sm" value="<?= v($row['relationship_to_beneficiary']) ?>"></td>
            <td><input name="fam_age[]" class="form-control form-control-sm" value="<?= v($row['age']) ?>"></td>
            <td><input name="fam_occupation[]" class="form-control form-control-sm" value="<?= v($row['occupation']) ?>"></td>
            <td><input name="fam_income[]" class="form-control form-control-sm" value="<?= v($row['monthly_income']) ?>"></td>
            <td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove()"><i class="bi bi-trash"></i></button></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
      <button type="button" class="btn btn-info btn-sm" onclick="addFamily()"><i class="bi bi-plus-circle"></i> Add Member</button>
    </div>

    <!-- STEP 4: DSWD ASSISTANCE -->
    <div class="step">
      <div class="section-title">Previous Assistance from DSWD</div>
      <table class="table table-sm table-bordered">
        <thead class="table-light">
          <tr><th>Assistance Type</th><th>Date Received</th><th></th></tr>
        </thead>
        <tbody id="assist_table">
          <?php while ($row = $assistance->fetch_assoc()): ?>
          <tr>
            <td><input type="text" name="assist_type[]" class="form-control form-control-sm" value="<?= v($row['assistance_type']) ?>"></td>
            <td><input type="date" name="assist_date[]" class="form-control form-control-sm" value="<?= v($row['date_received']) ?>"></td>
            <td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove()"><i class="bi bi-trash"></i></button></td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
      <button type="button" class="btn btn-info btn-sm" onclick="addAssist()"><i class="bi bi-plus-circle"></i> Add Assistance</button>
    </div>

    <!-- STEP 5: GENERAL INTAKE -->
    <div class="step">
      <div class="section-title">General Intake</div>
      <div class="row">
        <div class="col-md-12 mb-3">
          <label class="fw-semibold">Program</label>
          <div class="d-flex gap-3 mt-1">
            <div class="form-check"><input class="form-check-input" type="checkbox" name="aics" <?= !empty($intake['aics']) ? 'checked' : '' ?>><label class="form-check-label">AICS</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="akap" <?= !empty($intake['akap']) ? 'checked' : '' ?>><label class="form-check-label">AKAP</label></div>
          </div>
          <input type="text" name="others_program" class="form-control form-control-sm mt-2" value="<?= v($intake['others_program'] ?? '') ?>" placeholder="Other Program">
        </div>
        <div class="col-md-12 mb-3">
          <label class="fw-semibold">Location</label>
          <div class="d-flex gap-3 mt-1">
            <div class="form-check"><input class="form-check-input" type="checkbox" name="onsite" <?= !empty($intake['onsite']) ? 'checked' : '' ?>><label class="form-check-label">Onsite</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="malasakit_center" <?= !empty($intake['malasakit_center']) ? 'checked' : '' ?>><label class="form-check-label">Malasakit Center</label></div>
            <div class="form-check"><input class="form-check-input" type="checkbox" name="offsite" <?= !empty($intake['offsite']) ? 'checked' : '' ?>><label class="form-check-label">Offsite</label></div>
          </div>
        </div>
        <div class="col-md-3 mb-3">
          <label>Visit Type</label>
          <select name="visit_type" class="form-control form-control-sm">
            <option value="New" <?= sel($intake['visit_type'] ?? '', 'New') ?>>New</option>
            <option value="Returning" <?= sel($intake['visit_type'] ?? '', 'Returning') ?>>Returning</option>
          </select>
        </div>
        <div class="col-md-3 mb-3">
          <label>Client Source</label>
          <select name="client_source" class="form-control form-control-sm">
            <option value="Walk-in" <?= sel($intake['client_source'] ?? '', 'Walk-in') ?>>Walk-in</option>
            <option value="Referral" <?= sel($intake['client_source'] ?? '', 'Referral') ?>>Referral</option>
          </select>
        </div>
        <div class="col-md-3 mb-3"><label>Intake Date</label><input type="date" name="intake_date" class="form-control form-control-sm" value="<?= v($intake['intake_date'] ?? '') ?>"></div>
        <div class="col-md-3 mb-3"><label>Amount Needed</label><input type="number" name="amount" class="form-control form-control-sm" value="<?= v($intake['amount_needed'] ?? '') ?>"></div>
        <div class="col-md-6 mb-3"><label>Purpose of Assistance</label><textarea name="purpose" class="form-control form-control-sm"><?= v($intake['purpose_of_assistance'] ?? '') ?></textarea></div>
        <div class="col-md-6 mb-3"><label>Diagnosis / Cause of Death <small class="text-muted">(if funeral)</small></label><input type="text" name="diagnosis" class="form-control form-control-sm" value="<?= v($intake['diagnosis_or_cause_of_death'] ?? '') ?>"></div>
      </div>
    </div>

    <!-- STEP 6: SECTORS & SUBCATEGORIES -->
    <div class="step">
      <div class="section-title">Sectors & Classifications</div>
      <div class="row">
        <div class="col-md-4">
          <label class="fw-semibold mb-2 d-block">Target Sectors</label>
          <?php foreach ($allSectors as $s): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="sector[]" value="<?= v($s) ?>" <?= chk($s, $sectorList) ?>>
            <label class="form-check-label"><?= v($s) ?></label>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="col-md-4">
          <label class="fw-semibold mb-2 d-block">Sub Categories</label>
          <?php foreach ($allSubs as $sub): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="subcategory[]" value="<?= v($sub) ?>" <?= chk($sub, $subList) ?>>
            <label class="form-check-label"><?= v($sub) ?></label>
          </div>
          <?php endforeach; ?>
        </div>
        <div class="col-md-4">
          <label class="fw-semibold mb-2 d-block">Special Tags</label>
          <?php foreach ($allTags as $tag): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="tags[]" value="<?= v($tag) ?>" <?= chk($tag, $subList) ?>>
            <label class="form-check-label"><?= v($tag) ?></label>
          </div>
          <?php endforeach; ?>
        </div>
      </div>
    </div>



    <div class="step-nav">
      <button type="button" class="btn-step btn-prev" id="prevBtn" onclick="prevStep()" style="display:none;"><i class="bi bi-chevron-left"></i> Previous</button>
      <button type="button" class="btn-step btn-next" id="nextBtn" onclick="nextStep()">Next <i class="bi bi-chevron-right"></i></button>
      <button type="submit" class="btn-step btn-save" id="submitBtn" style="display:none;"><i class="bi bi-check-circle"></i> Update Beneficiary</button>
    </div>
    </form>
  </div>
</div>
<script>
let currentStep = 0;
const steps = document.querySelectorAll(".step");

function showStep(index){
    steps.forEach((s, i) => s.classList.toggle("active", i === index));
    let isLast = index === steps.length - 1;
    document.getElementById("submitBtn").style.display = isLast ? "inline-block" : "none";
    document.getElementById("nextBtn").style.display   = isLast ? "none" : "inline-flex";
    document.getElementById("prevBtn").style.display   = index > 0 ? "inline-flex" : "none";
    for(let i=1; i<=steps.length; i++){
        let sc = document.getElementById("sc"+i);
        let sl = document.getElementById("sl"+i);
        let ln = document.getElementById("line"+i);
        if(!sc) continue;
        sc.className = "step-circle " + (i-1 < index ? "done" : (i-1===index ? "current" : "pending"));
        sc.textContent = i-1 < index ? "✓" : i;
        if(sl) sl.className = "step-label" + (i-1 > index ? " pending" : "");
        if(ln) ln.className = "step-line" + (i-1 < index ? " done" : "");
    }
}

function nextStep(){ if (currentStep < steps.length - 1){ currentStep++; showStep(currentStep); } }
function prevStep(){ if (currentStep > 0){ currentStep--; showStep(currentStep); } }

function addFamily(){
    document.getElementById("family_table").insertAdjacentHTML("beforeend",`<tr>
        <td><input name="fam_name[]" class="form-control form-control-sm"></td>
        <td><input name="fam_relation[]" class="form-control form-control-sm"></td>
        <td><input name="fam_age[]" class="form-control form-control-sm"></td>
        <td><input name="fam_occupation[]" class="form-control form-control-sm"></td>
        <td><input name="fam_income[]" class="form-control form-control-sm"></td>
        <td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove()"><i class="bi bi-trash"></i></button></td>
    </tr>`);
}

function addAssist(){
    document.getElementById("assist_table").insertAdjacentHTML("beforeend",`<tr>
        <td><input type="text" name="assist_type[]" class="form-control form-control-sm"></td>
        <td><input type="date" name="assist_date[]" class="form-control form-control-sm"></td>
        <td><button type="button" class="btn btn-danger btn-sm" onclick="this.closest('tr').remove()"><i class="bi bi-trash"></i></button></td>
    </tr>`);
}

function calculateAge(birthInput, ageInput){
    let b = new Date(birthInput.value), t = new Date();
    let age = t.getFullYear() - b.getFullYear();
    let m = t.getMonth() - b.getMonth();
    if (m < 0 || (m === 0 && t.getDate() < b.getDate())) age--;
    if (age >= 0) ageInput.value = age;
}

document.getElementById("c_birthdate").addEventListener("change", function(){ calculateAge(this, document.getElementById("c_age")); });
document.getElementById("b_birthdate").addEventListener("change", function(){ calculateAge(this, document.getElementById("b_age")); });

window.addEventListener("load", function(){
    let cb = document.getElementById("c_birthdate");
    let bb = document.getElementById("b_birthdate");
    if (cb.value) calculateAge(cb, document.getElementById("c_age"));
    if (bb.value) calculateAge(bb, document.getElementById("b_age"));
});
</script>
</body>
</html>
