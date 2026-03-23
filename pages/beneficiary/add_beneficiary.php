<?php
session_start();

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'MSWDO') {
    header("Location: ../../login.php");
    exit();
}

include __DIR__ . '/../../config/db.php';

/* FETCH BARANGAYS */
$barangays = [];
$bResult = mysqli_query($conn, "SELECT DISTINCT barangay FROM users WHERE role_id=2 AND barangay IS NOT NULL AND barangay != '' ORDER BY barangay ASC");
while ($row = mysqli_fetch_assoc($bResult)) $barangays[] = $row['barangay'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Add Beneficiary — AAPS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../css/bootstrap.min.css">
<link rel="stylesheet" href="../../css/bootstrap-icons-1.11.0/bootstrap-icons.css">
<style>
* { box-sizing: border-box; }
body { background: #f4f7fa; font-family: 'DM Sans', sans-serif; margin: 0; }

/* TOP NAV */
.top-nav { background: linear-gradient(135deg,#0d2137,#1e4a72); height:56px; padding:0 28px; display:flex; align-items:center; justify-content:space-between; position:sticky; top:0; z-index:100; box-shadow:0 2px 8px rgba(0,0,0,0.2); }
.btn-back { height:34px; padding:0 14px; border-radius:7px; font-size:12.5px; font-weight:600; display:inline-flex; align-items:center; gap:6px; background:rgba(255,255,255,0.12); color:rgba(255,255,255,0.9); border:1px solid rgba(255,255,255,0.2); text-decoration:none; transition:all 0.2s; }
.btn-back:hover { background:rgba(255,255,255,0.2); color:#fff; text-decoration:none; }
.nav-title { font-size:13.5px; font-weight:500; color:rgba(255,255,255,0.8); }

/* STEP PROGRESS */
.step-progress { display:flex; align-items:center; padding:14px 32px; background:#fff; border-bottom:1px solid #e2e8f0; }
.step-dot { display:flex; align-items:center; gap:8px; }
.step-circle { width:28px; height:28px; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:700; transition:all 0.2s; flex-shrink:0; }
.step-circle.done    { background:#1e4a72; color:#fff; }
.step-circle.current { background:#c8a44a; color:#0d2137; }
.step-circle.pending { background:#f1f5f9; color:#94a3b8; border:1.5px solid #e2e8f0; }
.step-lbl { font-size:11.5px; font-weight:500; color:#0d2137; }
.step-lbl.pending { color:#94a3b8; }
.step-line { flex:1; height:2px; background:#e2e8f0; margin:0 8px; }
.step-line.done { background:#1e4a72; }

/* FORM */
.form-wrap { max-width:1200px; margin:0 auto; padding:24px 28px 40px; }
.step { display:none; }
.step.active { display:block; }

/* CARDS */
.sec-card { background:#fff; border:1px solid #e2e8f0; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.05); padding:24px; margin-bottom:18px; }
.sec-title { font-size:13px; font-weight:700; color:#0d2137; border-left:3px solid #c8a44a; padding-left:10px; margin-bottom:18px; }

/* FIELDS */
.field-label { 
  font-size:11px; 
  font-weight:600; 
  text-transform:uppercase; 
  letter-spacing:0.4px; 
  color:#64748b; 
  margin-bottom:4px; 
  display:block;
}
.form-control { 
  border:1.5px solid #e2e8f0 !important; 
  border-radius:7px !important; 
  font-size:13px !important; 
  font-family:'DM Sans',sans-serif !important; 
  color:#0d2137 !important; 
  height:38px !important; 
  padding:0 12px !important;
}
.form-control:focus { 
  border-color:#1e4a72 !important; 
  box-shadow:0 0 0 3px rgba(30,74,114,0.08) !important;
}
textarea.form-control { 
  height:auto !important; 
  padding:10px 12px !important;
}
.form-check { 
  display:flex; 
  align-items:center; 
  gap:8px; 
  margin-bottom:8px;
}
.form-check-input { 
  width:15px !important; 
  height:15px !important; 
  accent-color:#1e4a72; 
  flex-shrink:0; 
  margin:0 !important;
}
.form-check-label { 
  font-size:13px; 
  color:#0d2137; 
  margin:0; 
  cursor:pointer;
}

/* DIVIDER */
.v-divider { border-left:1px solid #e2e8f0; }

/* SAME PERSON */
.same-box { background:#eff6ff; border:1px solid #bfdbfe; border-radius:8px; padding:10px 14px; margin-bottom:18px; display:flex; align-items:center; gap:10px; cursor:pointer; }
.same-box label { font-size:13px; color:#1e40af; font-weight:500; cursor:pointer; margin:0; }
.beneTitleSpace{
  height: 41px;
  margin-bottom:18px;
}

/* DUPLICATE WARNING */
.dup-box {
  background: #fffbeb;
  border: 1px solid #fde68a;
  border-left: 4px solid #f59e0b;
  border-radius: 10px;
  padding: 12px 16px;
  margin-bottom: 14px;
  display: none;
  opacity: 1;
  transition: opacity 0.5s ease;
}
.dup-box.hiding { opacity: 0; }
.dup-box-header { display:flex; align-items:center; gap:8px; margin-bottom:8px; }
.dup-box-icon { width:28px; height:28px; border-radius:50%; background:#fef3c7; display:flex; align-items:center; justify-content:center; font-size:14px; flex-shrink:0; }
.dup-box strong { font-size:12.5px; color:#92400e; font-weight:700; }
.dup-box small { font-size:11px; color:#b45309; display:block; margin-top:1px; }
.dup-item {
  display:flex; align-items:center; gap:8px;
  background:#fff; border:1px solid #fde68a;
  border-radius:7px; padding:7px 12px; margin-top:6px;
  font-size:12px; color:#0d2137;
}
.dup-item-avatar {
  width:26px; height:26px; border-radius:50%; background:#fef3c7;
  display:flex; align-items:center; justify-content:center;
  font-size:11px; font-weight:700; color:#b45309; flex-shrink:0;
}
.dup-item-info { flex:1; }
.dup-item-name { font-weight:600; font-size:12.5px; color:#0d2137; }
.dup-item-sub  { font-size:11px; color:#94a3b8; margin-top:1px; }
.dup-header { display:flex; align-items:center; justify-content:space-between; margin-bottom:8px; }
.dup-actions { display:flex; gap:6px; }
.dup-dismiss { height:26px; padding:0 10px; border-radius:6px; font-size:11px; font-weight:600; cursor:pointer; border:none; display:inline-flex; align-items:center; gap:4px; transition:all 0.15s; }
.dup-btn-scroll { background:#fde68a; color:#92400e; }
.dup-btn-scroll:hover { background:#fcd34d; }
.dup-btn-close { background:rgba(146,64,14,0.1); color:#92400e; }
.dup-btn-close:hover { background:rgba(146,64,14,0.2); }
.dup-note { font-size:11px; color:#a16207; margin-top:8px; font-style:italic; }

/* TABLE */
.tbl {
  width:100%;
  border-collapse:collapse;
  font-size:13px;
}
.tbl th {
  background:#f8fafc;
  color:#64748b;
  font-size:10.5px;
  font-weight:600;
  text-transform:uppercase;
  letter-spacing:0.4px;
  padding:9px 12px;
  border-bottom:1px solid #e2e8f0;
  text-align:left;
}
.tbl td {
  padding:7px 8px;
  border-bottom:1px solid #f1f5f9;
  vertical-align:middle;
}
.tbl td .form-control { height:34px !important; }

/* STEP NAV */
.step-nav { display:flex; gap:10px; margin-top:24px; padding-top:20px; border-top:1px solid #f1f5f9; }
.btn-step { height:40px; padding:0 20px; border-radius:8px; font-size:13px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:7px; border:none; transition:all 0.2s; }
.btn-prev { background:#f1f5f9; color:#475569; }
.btn-prev:hover { background:#e2e8f0; }
.btn-next { background:linear-gradient(135deg,#163552,#1e4a72); color:#fff; box-shadow:0 3px 10px rgba(13,33,55,0.2); }
.btn-next:hover { transform:translateY(-1px); }
.btn-save { background:linear-gradient(135deg,#c8a44a,#e8c870); color:#0d2137; box-shadow:0 3px 10px rgba(200,164,74,0.25); }
.btn-save:hover { transform:translateY(-1px); }
.btn-add-row { height:34px; padding:0 14px; border-radius:7px; font-size:12px; font-weight:600; cursor:pointer; display:inline-flex; align-items:center; gap:6px; background:#eff6ff; color:#1e40af; border:1px solid #bfdbfe; transition:all 0.2s; margin-top:10px; }
.btn-add-row:hover { background:#dbeafe; }
.btn-del { background:#fee2e2; color:#991b1b; border:none; border-radius:6px; padding:4px 8px; cursor:pointer; font-size:11px; transition:background 0.15s; }
.btn-del:hover { background:#fecaca; }

::placeholder{
  color: #94a3b898 !important;
  opacity: 1 !important;
}
</style>
</head>
<body>

<!-- TOP NAV -->
<div class="top-nav">
  <a href="../../pages/beneficiary/beneficiary.php" class="btn-back">
    <i class="bi bi-arrow-left"></i> Back
  </a>
  <div class="nav-title">Add Beneficiary</div>
  <div style="width:80px;"></div>
</div>

<!-- STEP PROGRESS -->
<div class="step-progress">
  <div class="step-dot">
    <div class="step-circle current" id="sc1">1</div>
    <span class="step-lbl" id="sl1">Client & Beneficiary</span>
  </div>
  <div class="step-line" id="line1"></div>
  <div class="step-dot">
    <div class="step-circle pending" id="sc2">2</div>
    <span class="step-lbl pending" id="sl2">Family & Intake</span>
  </div>
  <div class="step-line" id="line2"></div>
  <div class="step-dot">
    <div class="step-circle pending" id="sc3">3</div>
    <span class="step-lbl pending" id="sl3">Sectors</span>
  </div>
</div>

<div class="form-wrap">
<form method="POST" action="../../pages/beneficiary/save_beneficiary.php">

  <!-- ══════════════════════════════════════
       STEP 1 — CLIENT & BENEFICIARY
  ══════════════════════════════════════ -->
  <div class="step active">
    <div class="row g-3">

      <!-- LEFT: CLIENT -->
      <div class="col-lg-6">
        <div class="sec-card">
          <div class="sec-title">Client's Identifying Information</div>

          <div class="same-box">
            <input class="form-check-input" type="checkbox" id="samePerson">
            <label for="samePerson">Client is also the Beneficiary</label>
          </div>

          <div class="row g-2">
            <div class="col-md-3"><label class="field-label">Last Name</label><input type="text" name="c_last" id="c_last" class="form-control"></div>
            <div class="col-md-3"><label class="field-label">First Name</label><input type="text" name="c_first" id="c_first" class="form-control"></div>
            <div class="col-md-3"><label class="field-label">Middle Name</label><input type="text" name="c_middle" id="c_middle" class="form-control"></div>
            <div class="col-md-3"><label class="field-label">Ext</label><input type="text" name="c_ext" id="c_ext" class="form-control" placeholder="Jr / Sr / I / II"></div>
            <div class="col-md-4"><label class="field-label">Street Address</label><input type="text" name="c_street" id="c_street" class="form-control"></div>
            <div class="col-md-4"><label class="field-label">Barangay</label>
              <select name="c_barangay" id="c_barangay" class="form-control">
                <option value="">Select Barangay</option>
                <?php foreach($barangays as $b): ?><option value="<?= htmlspecialchars($b) ?>"><?= htmlspecialchars($b) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4"><label class="field-label">City/Municipality</label><input type="text" name="c_city" id="c_city" class="form-control" value="Lidlidda"></div>
            <div class="col-md-4"><label class="field-label">Province/District</label><input type="text" name="c_province" id="c_province" class="form-control" value="Ilocos Sur"></div>
            <div class="col-md-4"><label class="field-label">Region</label><input type="text" name="c_region" id="c_region" class="form-control" value="Region I"></div>
            <div class="col-md-4"><label class="field-label">Mobile No.</label><input type="text" name="c_mobile" id="c_mobile" class="form-control" placeholder="0900 000 0000" maxlength="11"></div>
            <div class="col-md-4"><label class="field-label">Birthdate</label><input type="date" name="c_birthdate" id="c_birthdate" class="form-control"></div>
            <div class="col-md-2"><label class="field-label">Age</label><input type="number" name="c_age" id="c_age" class="form-control" readonly></div>
            <div class="col-md-3"><label class="field-label">Sex</label>
              <select name="c_sex" id="c_sex" class="form-control"><option>Male</option><option>Female</option></select>
            </div>
            <div class="col-md-3"><label class="field-label">Civil Status</label><input type="text" name="c_civil" id="c_civil" class="form-control"></div>
            <div class="col-md-4"><label class="field-label">Occupation</label><input type="text" name="c_occupation" id="c_occupation" class="form-control"></div>
            <div class="col-md-4"><label class="field-label">Monthly Income</label><input type="number" name="c_income" id="c_income" class="form-control"></div>
            <div class="col-md-8"><label class="field-label">Relationship to Beneficiary</label><input type="text" name="c_relationship" class="form-control"></div>
          </div>
        </div>
      </div>

      <!-- RIGHT: BENEFICIARY -->
      <div class="col-lg-6">
        <div class="sec-card">
          <div class="sec-title">Impormasyon ng Benepisyaryo</div>

          <div class="beneTitleSpace"></div>

          <!-- DUPLICATE WARNING -->
          <div id="duplicateBox" class="dup-box">
            <div class="dup-header">
              <strong><i class="bi bi-exclamation-triangle-fill"></i> Possible Existing Beneficiaries</strong>
              <div class="dup-actions">
                <button type="button" class="dup-dismiss dup-btn-scroll" onclick="scrollToDup()">
                  <i class="bi bi-eye"></i> View
                </button>
                <button type="button" class="dup-dismiss dup-btn-close" onclick="closeDup()">
                  <i class="bi bi-x"></i> Dismiss
                </button>
              </div>
            </div>
            <div id="duplicateResults"></div>
            <div class="dup-note">You can still proceed and save &mdash; this is a warning only.</div>
          </div>

          <div class="row g-2">
            <div class="col-md-3"><label class="field-label">Last Name <span style="color:#dc2626;">*</span></label><input type="text" name="b_last" id="b_last" class="form-control" required></div>
            <div class="col-md-3"><label class="field-label">First Name <span style="color:#dc2626;">*</span></label><input type="text" name="b_first" id="b_first" class="form-control" required></div>
            <div class="col-md-3"><label class="field-label">Middle Name</label><input type="text" name="b_middle" id="b_middle" class="form-control"></div>
            <div class="col-md-3"><label class="field-label">Ext</label><input type="text" name="b_ext" id="b_ext" class="form-control" placeholder="Jr / Sr / I / II"></div>
            <div class="col-md-4"><label class="field-label">Street Address</label><input type="text" name="b_street" id="b_street" class="form-control"></div>
            <div class="col-md-4"><label class="field-label">Barangay <span style="color:#dc2626;">*</span></label>
              <select name="b_barangay" id="b_barangay" class="form-control" required>
                <option value="">Select Barangay</option>
                <?php foreach($barangays as $b): ?><option value="<?= htmlspecialchars($b) ?>"><?= htmlspecialchars($b) ?></option><?php endforeach; ?>
              </select>
            </div>
            <div class="col-md-4"><label class="field-label">City/Municipality</label><input type="text" name="b_city" id="b_city" class="form-control" value="Lidlidda"></div>
            <div class="col-md-4"><label class="field-label">Province/District</label><input type="text" name="b_province" id="b_province" class="form-control" value="Ilocos Sur"></div>
            <div class="col-md-4"><label class="field-label">Region</label><input type="text" name="b_region" id="b_region" class="form-control" value="Region I"></div>
            <div class="col-md-4"><label class="field-label">Mobile No.</label><input type="text" name="b_mobile" id="b_mobile" class="form-control" placeholder="0900 000 0000"></div>
            <div class="col-md-4"><label class="field-label">Birthdate</label><input type="date" name="b_birthdate" id="b_birthdate" class="form-control"></div>
            <div class="col-md-2"><label class="field-label">Age</label><input type="number" name="b_age" id="b_age" class="form-control" readonly></div>
            <div class="col-md-3"><label class="field-label">Sex</label>
              <select name="b_sex" id="b_sex" class="form-control"><option>Male</option><option>Female</option></select>
            </div>
            <div class="col-md-3"><label class="field-label">Civil Status</label><input type="text" name="b_civil" id="b_civil" class="form-control"></div>
            <div class="col-md-4"><label class="field-label">Occupation</label><input type="text" name="b_occupation" id="b_occupation" class="form-control"></div>
            <div class="col-md-4"><label class="field-label">Monthly Income</label><input type="number" name="b_income" id="b_income" class="form-control"></div>
            <div class="col-md-2"><label class="field-label">4Ps Member</label>
              <select name="b_is_4ps" class="form-control"><option value="0">No</option><option value="1">Yes</option></select>
            </div>
            <div class="col-md-2"><label class="field-label">PhilHealth</label>
              <select name="b_philhealth" class="form-control"><option value="0">No</option><option value="1">Yes</option></select>
            </div>
          </div>
        </div>
      </div>

    </div>
  </div>

  <!-- ══════════════════════════════════════
       STEP 2 — FAMILY & INTAKE
  ══════════════════════════════════════ -->
  <div class="step">
    <div class="row g-3">

      <!-- LEFT: PREVIOUS DSWD ASSISTANCE -->
      <div class="col-lg-6">
        <div class="sec-card">
          <div class="sec-title">Previous Assistance from DSWD</div>
          <div class="form-check mb-2">
            <input class="form-check-input" type="radio" name="dswd_assistance" value="no" id="assistNo" checked>
            <label class="form-check-label" for="assistNo">No previous assistance</label>
          </div>
          <div class="form-check mb-3">
            <input class="form-check-input" type="radio" name="dswd_assistance" value="yes" id="assistYes">
            <label class="form-check-label" for="assistYes">Yes, has received assistance</label>
          </div>
          <div id="assistanceSection" style="display:none;">
            <table class="tbl">
              <thead><tr><th>Assistance Type</th><th>Date Received</th><th style="width:40px;"></th></tr></thead>
              <tbody id="assistance_table"></tbody>
            </table>
            <button type="button" class="btn-add-row" onclick="addAssistance()">
              <i class="bi bi-plus-circle"></i> Add Row
            </button>
          </div>
        </div>

        <!-- GENERAL INTAKE -->
        <div class="sec-card">
          <div class="sec-title">General Intake</div>
          <div class="row g-2">
            <div class="col-12">
              <label class="field-label">Program</label>
              <div class="d-flex gap-3 mt-1">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="aics" id="aics"><label class="form-check-label" for="aics">AICS</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="akap" id="akap"><label class="form-check-label" for="akap">AKAP</label></div>
              </div>
              <input type="text" name="others_program" class="form-control mt-2" placeholder="Other program (if any)">
            </div>
            <div class="col-12">
              <label class="field-label">Location</label>
              <div class="d-flex gap-3 mt-1">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="onsite"><label class="form-check-label">Onsite</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="malasakit_center"><label class="form-check-label">Malasakit Center</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="offsite"><label class="form-check-label">Offsite</label></div>
              </div>
            </div>
            <div class="col-md-6"><label class="field-label">Visit Type</label>
              <select name="visit_type" class="form-control"><option value="">-- Select --</option><option>New</option><option>Returning</option></select>
            </div>
            <div class="col-md-6"><label class="field-label">Client Source</label>
              <select name="client_source" class="form-control"><option value="">-- Select --</option><option>Walk-in</option><option>Referral</option></select>
            </div>
            <div class="col-md-6"><label class="field-label">Intake Date</label><input type="date" name="intake_date" class="form-control"></div>
            <div class="col-md-6"><label class="field-label">Amount Needed</label><input type="number" name="amount" class="form-control" placeholder="0"></div>
            <div class="col-12"><label class="field-label">Purpose of Assistance</label><textarea name="purpose" class="form-control" rows="3" placeholder="Purpose of assistance..."></textarea></div>
            <div class="col-12"><label class="field-label">Diagnosis / Cause of Death <small style="text-transform:none;font-weight:400;">(if funeral)</small></label><input type="text" name="diagnosis" class="form-control" placeholder="Leave blank if not applicable"></div>
          </div>
        </div>
      </div>

      <!-- RIGHT: FAMILY COMPOSITION -->
      <div class="col-lg-6">
        <div class="sec-card">
          <div class="sec-title">Family Composition</div>
          <div style="overflow-x:auto;">
            <table class="tbl">
              <thead>
                <tr>
                  <th style="width:30%;">Name</th>
                  <th>Relationship</th><th>Age</th>
                  <th>Occupation</th><th>Income</th>
                  <th style="width:40px;"></th>
                </tr>
              </thead>
              <tbody id="family_table"></tbody>
            </table>
          </div>
          <button type="button" class="btn-add-row" onclick="addFamily()">
            <i class="bi bi-plus-circle"></i> Add Member
          </button>
        </div>
      </div>

    </div>
  </div>

  <!-- ══════════════════════════════════════
       STEP 3 — SECTORS & CLASSIFICATIONS
  ══════════════════════════════════════ -->
  <div class="step">
    <div class="row g-3">

      <div class="col-md-4">
        <div class="sec-card">
          <div class="sec-title">Target Sector</div>
          <?php foreach(["FHONA","WEDC","PWD","CNSP","SC","YNSP","PLHIV"] as $s): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="sector[]" value="<?= $s ?>" id="sec_<?= $s ?>">
            <label class="form-check-label" for="sec_<?= $s ?>"><?= $s === 'SC' ? 'Senior Citizen (SC)' : $s ?></label>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="col-md-4">
        <div class="sec-card">
          <div class="sec-title">Sub Category</div>
          <?php foreach(["Solo Parent","Indigenous People","Street Dwellers","KIA/WIA","4Ps Beneficiary"] as $sub): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="subcategory[]" value="<?= htmlspecialchars($sub) ?>" id="sub_<?= md5($sub) ?>">
            <label class="form-check-label" for="sub_<?= md5($sub) ?>"><?= htmlspecialchars($sub) ?></label>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

      <div class="col-md-4">
        <div class="sec-card">
          <div class="sec-title">Special Tags</div>
          <?php foreach(["Stateless Person","Asylum Seekers","Refugees","Recovering PWUD"] as $tag): ?>
          <div class="form-check">
            <input class="form-check-input" type="checkbox" name="tags[]" value="<?= htmlspecialchars($tag) ?>" id="tag_<?= md5($tag) ?>">
            <label class="form-check-label" for="tag_<?= md5($tag) ?>"><?= $tag === 'Recovering PWUD' ? 'Recovering Person Who Used Drugs' : htmlspecialchars($tag) ?></label>
          </div>
          <?php endforeach; ?>
        </div>
      </div>

    </div>
  </div>

  <!-- STEP NAV -->
  <div class="step-nav">
    <button type="button" class="btn-step btn-prev" id="prevBtn" onclick="prevStep()" style="display:none;">
      <i class="bi bi-chevron-left"></i> Previous
    </button>
    <button type="button" class="btn-step btn-next" id="nextBtn" onclick="nextStep()">
      Next <i class="bi bi-chevron-right"></i>
    </button>
    <button type="submit" class="btn-step btn-save" id="submitBtn" style="display:none;">
      <i class="bi bi-check-circle"></i> Save Beneficiary
    </button>
  </div>

</form>
</div>

<script>
/* ── STEP NAVIGATION ── */
let currentStep = 0;
const steps = document.querySelectorAll('.step');

function showStep(index){
    steps.forEach((s, i) => s.classList.toggle('active', i === index));
    const isLast = index === steps.length - 1;
    document.getElementById('submitBtn').style.display = isLast ? 'inline-flex' : 'none';
    document.getElementById('nextBtn').style.display   = isLast ? 'none' : 'inline-flex';
    document.getElementById('prevBtn').style.display   = index > 0 ? 'inline-flex' : 'none';
    // Progress bar
    for (let i = 1; i <= steps.length; i++){
        const sc = document.getElementById('sc' + i);
        const sl = document.getElementById('sl' + i);
        const ln = document.getElementById('line' + i);
        if (!sc) continue;
        if (i - 1 < index)       { sc.className = 'step-circle done';    sc.textContent = '✓'; }
        else if (i - 1 === index) { sc.className = 'step-circle current'; sc.textContent = i;   }
        else                      { sc.className = 'step-circle pending'; sc.textContent = i;   }
        if (sl) sl.className = 'step-lbl' + (i - 1 > index ? ' pending' : '');
        if (ln) ln.className = 'step-line' + (i - 1 < index ? ' done' : '');
    }
}

function nextStep(){
    const required = steps[currentStep].querySelectorAll('[required]');
    for (let input of required){
        if (!input.value.trim()){
            input.focus();
            input.style.borderColor = '#dc2626';
            setTimeout(() => input.style.borderColor = '', 2000);
            return;
        }
    }
    if (currentStep < steps.length - 1){ currentStep++; showStep(currentStep); window.scrollTo(0,0); }
}

function prevStep(){
    if (currentStep > 0){ currentStep--; showStep(currentStep); window.scrollTo(0,0); }
}

/* ── AGE COMPUTATION ── */
function computeAge(dateVal){
    if (!dateVal) return '';
    const today = new Date(), birth = new Date(dateVal);
    let age = today.getFullYear() - birth.getFullYear();
    const m = today.getMonth() - birth.getMonth();
    if (m < 0 || (m === 0 && today.getDate() < birth.getDate())) age--;
    return age;
}

document.getElementById('c_birthdate').addEventListener('change', function(){ document.getElementById('c_age').value = computeAge(this.value); });
document.getElementById('b_birthdate').addEventListener('change', function(){ document.getElementById('b_age').value = computeAge(this.value); });

/* ── SAME PERSON COPY ── */
document.getElementById('samePerson').addEventListener('change', function(){
    if (this.checked){
        ['last','first','middle','ext','street','city','province','region','mobile','birthdate','civil','occupation','income'].forEach(f => {
            const c = document.getElementById('c_' + f), b = document.getElementById('b_' + f);
            if (c && b) b.value = c.value;
        });
        document.getElementById('b_barangay').value = document.getElementById('c_barangay').value;
        document.getElementById('b_age').value = computeAge(document.getElementById('b_birthdate').value);
        document.getElementById('b_sex').value = document.getElementById('c_sex').value;
    } else {
        ['last','first','middle','ext','street','barangay','city','province','region','mobile','birthdate','age','civil','occupation','income'].forEach(f => {
            const b = document.getElementById('b_' + f);
            if (b) b.value = '';
        });
    }
});

/* ── ADD FAMILY ROW ── */
function addFamily(){
    document.getElementById('family_table').insertAdjacentHTML('beforeend', `<tr>
        <td><input name="fam_name[]" class="form-control"></td>
        <td><input name="fam_relation[]" class="form-control"></td>
        <td><input name="fam_age[]" class="form-control" type="number" style="width:60px;"></td>
        <td><input name="fam_occupation[]" class="form-control"></td>
        <td><input name="fam_income[]" class="form-control" type="number" style="width:80px;"></td>
        <td><button type="button" class="btn-del" onclick="this.closest('tr').remove()"><i class="bi bi-trash"></i></button></td>
    </tr>`);
}

/* ── ADD ASSISTANCE ROW ── */
function addAssistance(){
    document.getElementById('assistance_table').insertAdjacentHTML('beforeend', `<tr>
        <td><input type="text" name="assist_type[]" class="form-control"></td>
        <td><input type="date" name="assist_date[]" class="form-control"></td>
        <td><button type="button" class="btn-del" onclick="this.closest('tr').remove()"><i class="bi bi-trash"></i></button></td>
    </tr>`);
}

/* ── DSWD ASSISTANCE TOGGLE ── */
document.getElementById('assistNo').addEventListener('change', function(){
    document.getElementById('assistanceSection').style.display = 'none';
    document.getElementById('assistance_table').innerHTML = '';
});
document.getElementById('assistYes').addEventListener('change', function(){
    document.getElementById('assistanceSection').style.display = 'block';
    if (document.getElementById('assistance_table').children.length === 0) addAssistance();
});

/* ── DUPLICATE CHECK — warning only, does NOT block ── */
function checkDuplicate(){
    const last  = document.getElementById('b_last').value.trim();
    const first = document.getElementById('b_first').value.trim();
    const box   = document.getElementById('duplicateBox');
    const res   = document.getElementById('duplicateResults');

    if (!last || !first){ box.style.display = 'none'; return; }

    fetch('../../pages/beneficiary/check_beneficiary.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'last=' + encodeURIComponent(last) + '&first=' + encodeURIComponent(first)
    })
    .then(r => r.json())
    .then(data => {
        res.innerHTML = '';
        if (data.length === 0){ box.style.display = 'none'; return; }
        box.style.display = 'block';
        data.forEach(p => {
            res.insertAdjacentHTML('beforeend',
                `<div class="dup-item">
                  <div class="dup-item-avatar">${p.full_name.trim().charAt(0).toUpperCase()}</div>
                  <div class="dup-item-info">
                    <div class="dup-item-name">${p.full_name.trim()}</div>
                    <div class="dup-item-sub">Brgy: ${p.barangay || '—'} &nbsp;·&nbsp; Age: ${p.age || '—'} &nbsp;·&nbsp; ${p.birthdate || '—'}</div>
                  </div>
                </div>`
            );
        });
    })
    .catch(() => {}); // silent fail
}

document.getElementById('b_last').addEventListener('blur',  checkDuplicate);
document.getElementById('b_first').addEventListener('blur', checkDuplicate);

function closeDup(){
    document.getElementById('duplicateBox').style.display = 'none';
}

function scrollToDup(){
    document.getElementById('duplicateBox').scrollIntoView({ behavior: 'smooth', block: 'center' });
}
</script>
</body>
</html>
