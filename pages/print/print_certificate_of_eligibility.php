<?php
include '../../config/db.php';

$id = intval($_GET['id'] ?? 0);
if(!$id) die('Beneficiary ID not found.');

/* BENEFICIARY */
$stmt = $conn->prepare("SELECT * FROM beneficiaries WHERE beneficiary_id=?");
$stmt->bind_param("i", $id);
$stmt->execute();
$beneficiary = $stmt->get_result()->fetch_assoc();
if(!$beneficiary) die('Beneficiary not found.');

/* CLIENT */
$client = null;
if(!empty($beneficiary['client_id'])){
    $q = $conn->prepare("SELECT * FROM clients WHERE client_id=?");
    $q->bind_param("i", $beneficiary['client_id']);
    $q->execute();
    $client = $q->get_result()->fetch_assoc();
}

/* GENERAL INTAKE */
$intakeStmt = $conn->prepare("
    SELECT gi.*,
        fa.medical, fa.funeral, fa.transportation, fa.educational, fa.food_assistance, fa.cash_relief
    FROM general_intake gi
    LEFT JOIN financial_assistance fa ON fa.intake_id = gi.intake_id
    WHERE gi.beneficiary_id=?
    ORDER BY gi.intake_date DESC LIMIT 1
");
$intakeStmt->bind_param("i", $id);
$intakeStmt->execute();
$intake = $intakeStmt->get_result()->fetch_assoc();

/* HELPERS */
function checked_if($condition){ return $condition ? 'checked' : ''; }
function val($v){ return htmlspecialchars($v ?? ''); }

/* DATE PARTS - intake date */
$intake_date = $intake['intake_date'] ?? '';
$i_mm = ($intake_date && $intake_date !== '0000-00-00') ? date('m', strtotime($intake_date)) : '';
$i_dd = ($intake_date && $intake_date !== '0000-00-00') ? date('d', strtotime($intake_date)) : '';
$i_yy = ($intake_date && $intake_date !== '0000-00-00') ? date('Y', strtotime($intake_date)) : '';

/* DATE PARTS - birthdate (beneficiary) */
$bdate = $beneficiary['birthdate'] ?? '';
$b_mm = ($bdate && $bdate !== '0000-00-00') ? date('m', strtotime($bdate)) : '';
$b_dd = ($bdate && $bdate !== '0000-00-00') ? date('d', strtotime($bdate)) : '';
$b_yy = ($bdate && $bdate !== '0000-00-00') ? date('Y', strtotime($bdate)) : '';

/* FULL NAME helpers */
$bene_fullname = trim(
    ($beneficiary['first_name'] ?? '') . ' ' .
    ($beneficiary['middle_name'] ?? '') . ' ' .
    ($beneficiary['last_name'] ?? '') .
    (!empty($beneficiary['ext']) ? ' ' . $beneficiary['ext'] : '')
);
$client_fullname = $client
    ? trim(
        ($client['first_name'] ?? '') . ' ' .
        ($client['middle_name'] ?? '') . ' ' .
        ($client['last_name'] ?? '') .
        (!empty($client['ext']) ? ' ' . $client['ext'] : '')
      )
    : $bene_fullname;

$address = trim(implode(', ', array_filter([
    $beneficiary['street_address'] ?? '',
    $beneficiary['barangay'] ?? '',
    $beneficiary['city'] ?? '',
    $beneficiary['province'] ?? '',
    $beneficiary['region'] ?? '',
])));
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DSWD Certificate of Eligibility</title>
<style>
  *, *::before, *::after { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    background: white;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11px;
    display: flex;
    justify-content: center;
    align-items: flex-start;
    padding: 30px 20px;
    min-height: 100vh;
  }

  .page-wrapper {
    background: white;
    width: 700px;
    padding: 14px 18px;
    border: 1.5px solid #444;
    box-shadow: 3px 3px 10px rgba(0,0,0,0.35);
  }

  /* ─── TEXT INPUT ─── */
  input[type="text"] {
    background: transparent;
    border: none;
    border-bottom: 1px solid #333;
    outline: none;
    font-family: Arial, Helvetica, sans-serif;
    font-size: 11px;
    color: #111;
    padding: 0 2px;
    width: 100%;
    height: 16px;
    display: block;
  }
  input[type="text"]:focus {
    background: rgba(255,255,180,0.55);
    border-bottom: 1.5px solid #0055cc;
  }

  /* ─── CUSTOM CHECKBOX ─── */
  label.cb {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    cursor: pointer;
    font-size: 10px;
    user-select: none;
    white-space: nowrap;
  }
  label.cb input[type="checkbox"] {
    appearance: none;
    -webkit-appearance: none;
    width: 12px; height: 12px;
    border: 1.5px solid #333;
    background: #fff;
    cursor: pointer;
    flex-shrink: 0;
    position: relative;
    margin: 0;
  }
  label.cb input[type="checkbox"]:checked { background: #e8f0fe; }
  label.cb input[type="checkbox"]:checked::after {
    content: '\2713';
    font-size: 9px;
    font-weight: bold;
    color: #111;
    position: absolute;
    top: 50%; left: 50%;
    transform: translate(-50%, -52%);
  }

  /* ─── CUSTOM RADIO ─── */
  label.rb {
    display: inline-flex;
    align-items: center;
    gap: 3px;
    cursor: pointer;
    font-size: 10px;
    user-select: none;
    white-space: nowrap;
  }
  label.rb input[type="radio"] {
    appearance: none;
    -webkit-appearance: none;
    width: 12px; height: 12px;
    border-radius: 50%;
    border: 1.5px solid #333;
    background: #fff;
    cursor: pointer;
    flex-shrink: 0;
    margin: 0;
  }
  label.rb input[type="radio"]:checked { background: #222; border-color: #222; }

  /* ─── HEADER ─── */
  .header { display: flex; align-items: center; justify-content: space-between; margin-bottom: 4px; }
  .header-logos { display: flex; align-items: center; gap: 8px; }

  .dswd-logo {
      width: 70px;
      height: 70px;
      border-radius: 5px;
      display: flex;
      align-items: center;
      justify-content: center;
      margin: 0 30px -15px 30px;
    }
    
    .dswd-logo img{
      height: 100%;
    }
    
    .sub_logo{
      width: 45px;
      height: 45px;
      border-radius: 5px;
      display: flex;
      align-items: center;
      justify-content: center;
    }
    
    .sub_logo img{
      height: 100%;
    }
    .sub_logo img{
      height: 100%;
    }






  .header-right { text-align: right; font-size: 10px; line-height: 2.1; }
  .header-right label.cb { justify-content: flex-end; }

  /* ─── TITLE ─── */
  .form-title {
    text-align: center; font-size: 15px; font-weight: 900;
    letter-spacing: 1px; text-decoration: underline;
    text-underline-offset: 2px; margin: 5px 0 8px;
  }

  /* ─── QN / PCN / DATE ─── */
  .top-fields { display: flex; align-items: flex-end; gap: 8px; margin-bottom: 5px; }
  .fl { font-weight: bold; font-size: 10px; white-space: nowrap; margin-right: 2px; }

  .qn-input {
    border: 1px solid #333 !important;
    background: #fff !important;
    width: 58px !important; height: 18px;
    padding: 0 3px; display: inline-block;
  }

  .pcn-row { display: flex; }
  .pcn-cell { width: 15px; height: 18px; border: 1px solid #333; border-right: none; background: #fff; }
  .pcn-cell:last-child { border-right: 1px solid #333; }
  .pcn-cell input {
    width: 100%; height: 100%; border: none !important;
    background: transparent; text-align: center;
    font-size: 9px; padding: 0; outline: none;
  }
  .pcn-cell input:focus { background: rgba(255,255,180,0.6); }

  .date-wrap { display: flex; flex-direction: column; }
  .date-box {
    display: flex; align-items: center;
    border: 1px solid #333; background: #fff;
    padding: 1px 3px; gap: 2px; height: 18px;
  }
  .date-box input[type="text"] {
    border: none !important;
    border-bottom: 1px solid #888 !important;
    text-align: center; font-size: 10px;
    height: 13px; padding: 0; background: transparent;
  }
  .date-box input[type="text"]:focus { background: rgba(255,255,180,0.6); }
  .date-sub { display: flex; font-size: 7px; color: #555; }
  .date-sub span { width: 28px; text-align: center; }
  .date-sub .dy { width: 40px; }

  /* ─── CHECKBOX ROW ─── */
  .cb-row { display: flex; align-items: flex-start; margin-bottom: 5px; flex-wrap: wrap; }
  .cb-col { display: flex; flex-direction: column; gap: 3px; margin-right: 14px; }

  .others-field {
    border: none !important;
    border-bottom: 1px solid #333 !important;
    width: 55px !important; height: 12px;
    font-size: 9px; display: inline-block;
    vertical-align: bottom; background: transparent;
  }

  /* ─── FIELD LINES ─── */
  .field-line { display: flex; align-items: flex-end; gap: 5px; margin-bottom: 3px; }
  .label-txt { font-size: 10.5px; white-space: nowrap; }
  .grow { flex: 1; min-width: 0; }
  .caption { font-size: 7.5px; color: #444; text-align: center; margin-top: 1px; }
  .right-cap { font-size: 10px; font-weight: bold; white-space: nowrap; padding-right: 4px; }

  /* ─── ELIGIBILITY ─── */
  .elig-stmt { font-size: 10.5px; margin-bottom: 5px; line-height: 1.45; }

  /* ─── RECORDS TABLE ─── */
  .records-table { border: 1.5px solid #333; margin-bottom: 5px; }
  .records-hdr { background: #b8cfe8; border-bottom: 1.5px solid #333; padding: 3px 6px; font-size: 10px; font-weight: bold; text-align: center; }
  .records-body { display: grid; grid-template-columns: 1fr 1fr 1fr 1fr; padding: 4px 6px; }
  .rec-col { display: flex; flex-direction: column; gap: 2px; padding-right: 4px; }
  .rec-col label.cb { font-size: 9.5px; }
  .rec-indent { padding-left: 15px; font-size: 9.5px; line-height: 1.3; }
  .rec-blank { border-bottom: 1px solid #333; width: 80px; margin-top: 3px; height: 4px; }

  .rec-input {
  border: none;
  border-bottom: 1px solid #333;
  width: 80px;
  height: 14px;
  font-size: 9px;
  background: transparent;
  outline: none;
}
.rec-input:focus {
  background: rgba(255,255,180,0.6);
}

  /* ─── ASSISTANCE ─── */
  .assist-section { display: grid; grid-template-columns: 1fr 1fr; border: 1.5px solid #333; margin-bottom: 6px; }
  .assist-col { padding: 6px 8px; }
  .assist-col:first-child { border-right: 1.5px solid #333; }
  .assist-title { font-weight: bold; font-size: 11px; text-align: center; margin-bottom: 5px; text-decoration: underline; }
  .acap { font-size: 7.5px; color: #444; text-align: center; }

  .gl-box { border: 1px solid #333; background: #fff; width: 90px; height: 17px; display: flex; align-items: center; padding: 0 3px; }
  .gl-box input { border: none !important; background: transparent; outline: none; width: 100%; height: 100%; font-size: 10px; }

  .amt-fig { border: none !important; border-bottom: 1px solid #333 !important; width: 75px !important; text-align: right; font-size: 10px; display: inline-block; }
  .amt-fig-sm { border: none !important; border-bottom: 1px solid #333 !important; width: 60px !important; text-align: right; font-size: 10px; display: inline-block; }

  /* ─── SIGNATURES ─── */
  .sign-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
  .sign-col { display: flex; flex-direction: column; align-items: center; gap: 2px; }
  .sign-line { border-bottom: 1px solid #333; width: 210px; margin-top: 28px; }
  .sign-cap { font-size: 8px; color: #444; text-align: center; }
  .lic-row { display: flex; align-items: flex-end; gap: 4px; font-size: 8px; color: #444; margin-top: 2px; }
  .lic-row input { border: none !important; border-bottom: 1px solid #333 !important; width: 90px !important; height: 13px; font-size: 9px; background: transparent; }

  /* ─── ACKNOWLEDGMENT ─── */
  .ack-hdr { background: #b8cfe8; border: 1.5px solid #333; border-bottom: none; padding: 3px 6px; font-size: 11px; font-weight: bold; text-align: center; }
  .ack-body { border: 1.5px solid #333; padding: 6px 10px 12px; }

  /* ─── FOOTER ─── */
  .page-lbl { text-align: center; font-size: 10px; font-weight: bold; margin: 5px 0 3px; }
  .form-footer { text-align: center; font-size: 8.5px; color: #333; border-top: 1px solid #999; padding-top: 3px; line-height: 1.55; }

  /* Action Buttons */
  .action-buttons {
    position: fixed;
    top: 15px;
    right: 20px;
    display: flex;
    gap: 10px;
    z-index: 999;
  }
  .action-buttons .btn { box-shadow: 0 2px 6px rgba(0,0,0,0.2); }

  @media print {
    @page { size: A4; margin: 0; }
    body { padding: 10px; }
    .action-buttons { display: none !important; }
    .page-wrapper { width: 210mm; margin: 0 auto; zoom: 0.90; box-shadow: none; }
  }
</style>
<link rel="stylesheet" href="../../css/bootstrap.min.css">
<link rel="stylesheet" href="../../css/bootstrap-icons-1.11.0/bootstrap-icons.css">
</head>
<body>

<div class="action-buttons d-print-none">
  <button onclick="window.print()" class="btn btn-primary">
    <i class="bi bi-printer"></i> Print Form
  </button>
  <button onclick="window.close()" class="btn btn-secondary">
    <i class="bi bi-x-circle"></i> Cancel
  </button>
</div>

<div class="page-wrapper">

  <!-- HEADER -->
  <div class="header">
    <div class="header-logos">

      <div style="display:flex;flex-direction:column;align-items:center;">
        <div class="dswd-logo"><img src="../../assets/img/DSWD-Logo.png"></div>
      </div>

      <div style="display:flex;flex-direction:column;align-items:center;">
        <div class="sub_logo"><img src="../../assets/img/AICS-Official-Logo.png"></div>
      </div>

      <div style="display:flex;flex-direction:column;align-items:center;">
        <div class="sub_logo"><img src="../../assets/img/Bagong_Pilipinas_logo.png"></div>
      </div>
      
    </div>
    <div class="header-right">
      <div style="font-size:10px;"># Central Office</div>
      <div style="font-size:10px;margin-top:4px;"># Field Office I</div>
    </div>
  </div>

  <!-- TITLE -->
  <div class="form-title">CERTIFICATE OF ELIGIBILITY</div>

  <!-- QN / PCN / DATE -->
  <div class="top-fields">
    <div style="display:flex;align-items:flex-end;gap:3px;">
      <span class="fl">QN:</span>
      <input type="text" id="qn" class="qn-input" maxlength="10">
    </div>
    <div style="display:flex;align-items:flex-end;gap:3px;">
      <span class="fl">PCN:</span>
      <div class="pcn-row" id="pcn-row">
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
        <div class="pcn-cell"><input type="text" maxlength="1"></div>
      </div>
    </div>
    <div style="margin-left:auto;display:flex;align-items:center;gap:4px;">
      <span class="fl">Date:</span>
      <div class="date-wrap">
        <div class="date-box">
          <input type="text" id="date-mm" placeholder="MM" maxlength="2" style="width:28px;" value="<?= val($i_mm) ?>">
          <input type="text" id="date-dd" placeholder="DD" maxlength="2" style="width:28px;" value="<?= val($i_dd) ?>">
          <input type="text" id="date-yy" placeholder="YYYY" maxlength="4" style="width:38px;" value="<?= val($i_yy) ?>">
        </div>
        <div class="date-sub"><span>MM</span><span>DD</span><span class="dy">YYYY</span></div>
      </div>
    </div>
  </div>

  <!-- CHECKBOX ROW -->
  <div class="cb-row">
    <div class="cb-col">
      <label class="cb"><input type="checkbox" <?= checked_if($intake['aics'] ?? 0) ?>> AICS</label>
      <label class="cb"><input type="checkbox" <?= checked_if($intake['akap'] ?? 0) ?>> AKAP</label>
      <label class="cb"><input type="checkbox" <?= checked_if(!empty($intake['others_program'])) ?>> Others: <input type="text" class="others-field" value="<?= val($intake['others_program'] ?? '') ?>"></label>
    </div>
    <div class="cb-col">
      <label class="rb"><input type="radio" name="mode" <?= checked_if(($intake['visit_type'] ?? '') === 'New') ?>> New</label>
      <label class="rb"><input type="radio" name="mode" <?= checked_if(($intake['visit_type'] ?? '') === 'Returning') ?>> Returning</label>
    </div>
    <div class="cb-col">
      <label class="cb"><input type="checkbox" <?= checked_if($intake['onsite'] ?? 0) ?>> Onsite</label>
      <label class="cb"><input type="checkbox" <?= checked_if($intake['malasakit_center'] ?? 0) ?>> Malasakit Center</label>
      <label class="cb"><input type="checkbox" <?= checked_if($intake['offsite'] ?? 0) ?>> Offsite</label>
    </div>
    <div class="cb-col">
      <label class="rb"><input type="radio" name="type" <?= checked_if(($intake['client_source'] ?? '') === 'Walk-in') ?>> Walk-in</label>
      <label class="rb"><input type="radio" name="type" <?= checked_if(($intake['client_source'] ?? '') === 'Referral') ?>> Referral</label>
    </div>
    <div style="margin-left:auto;display:flex;align-items:center;gap:4px;">
      <span class="fl">Birthdate:</span>
      <div class="date-wrap">
        <div class="date-box">
          <input type="text" id="bd-mm" placeholder="MM" maxlength="2" style="width:28px;" value="<?= val($b_mm) ?>">
          <input type="text" id="bd-dd" placeholder="DD" maxlength="2" style="width:28px;" value="<?= val($b_dd) ?>">
          <input type="text" id="bd-yy" placeholder="YYYY" maxlength="4" style="width:38px;" value="<?= val($b_yy) ?>">
        </div>
        <div class="date-sub"><span>MM</span><span>DD</span><span class="dy">YYYY</span></div>
      </div>
    </div>
  </div>

  <!-- CERTIFY -->
  <div style="margin-bottom:3px;">
    <!-- Row 1: name / sex / age inputs -->
    <div style="display:flex;align-items:flex-end;gap:6px;margin-bottom:0;">
      <span class="label-txt" style="white-space:nowrap;padding-bottom:1px;">This is to certify that</span>
      <div style="flex:1;min-width:0;">
        <input type="text" id="client-name" style="width:100%;" value="<?= val($client_fullname) ?>">
      </div>
      <div style="display:flex;flex-direction:column;align-items:center;">
        <input type="text" id="sex" style="width:60px;" value="<?= val($beneficiary['sex'] ?? '') ?>">
      </div>
      <div style="display:flex;flex-direction:column;align-items:center;">
        <input type="text" id="age" style="width:40px;" value="<?= val($beneficiary['age'] ?? '') ?>">
      </div>
    </div>
    <!-- Row 1 captions -->
    <div style="display:flex;gap:6px;margin-bottom:4px;">
      <span style="white-space:nowrap;visibility:hidden;font-size:10.5px;">This is to certify that</span>
      <div style="flex:1;text-align:center;font-size:7.5px;color:#444;">First Name &nbsp;&nbsp; Middle Name &nbsp;&nbsp; Last Name &nbsp;&nbsp; Extension Name</div>
      <div style="width:60px;text-align:center;font-size:7.5px;color:#444;">Sex</div>
      <div style="width:40px;text-align:center;font-size:7.5px;color:#444;">Age</div>
    </div>
    <!-- Row 2: address input -->
    <div style="display:flex;align-items:flex-end;gap:6px;margin-bottom:0;">
      <span class="label-txt" style="white-space:nowrap;padding-bottom:1px;">and presently residing at</span>
      <div style="flex:1;min-width:0;">
        <input type="text" id="address" style="width:100%;" value="<?= val($address) ?>">
      </div>
    </div>
    <!-- Row 2 caption -->
    <div style="display:flex;gap:6px;margin-bottom:4px;">
      <span style="white-space:nowrap;visibility:hidden;font-size:10.5px;">and presently residing at</span>
      <div style="flex:1;text-align:center;font-size:7.5px;color:#444;">Complete Address</div>
    </div>
  </div>

  <!-- ELIGIBILITY STATEMENT -->
  <div class="elig-stmt">has been found eligible for assistance after the assessment and validation conducted, for him/herself or in representation of his/her</div>

  <!-- RELATIONSHIP ROW -->
  <div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:5px;">
    <div>
      <input type="text" id="relationship" value="<?= val($client['relationship_to_beneficiary'] ?? '') ?>">
      <div class="caption">Relationship of the Beneficiary to the Client</div>
    </div>
    <div>
      <input type="text" id="bene-name" value="<?= val($bene_fullname) ?>">
      <div class="caption">First Name &nbsp;&nbsp; Middle Name &nbsp;&nbsp; Last Name &nbsp;&nbsp; Extension Name</div>
    </div>
  </div>

  <!-- RECORDS TABLE -->
  <div class="records-table">
    <div class="records-hdr">Records of the case such as the following are confidentially filed at the Crisis Intervention Program (CIP)</div>
    <div class="records-body">
      <div class="rec-col">
        <label class="cb"><input type="checkbox" checked> General Intake Sheet</label>
        <div class="rec-indent">Justification</div>
        <label class="cb"><input type="checkbox" checked> Valid I.D. Presented</label>
        <input type="text" class="rec-input">
      </div>
      <div class="rec-col">
        <label class="cb"><input type="checkbox"> Medical Certificate / Abstract</label>
        <label class="cb"><input type="checkbox"> Prescriptions</label>
        <label class="cb"><input type="checkbox"> Statement of Account</label>
        <label class="cb"><input type="checkbox"> Treatment Protocol</label>
        <label class="cb"><input type="checkbox"> Quotation/Charge Slip</label>
        <label class="cb"><input type="checkbox"> Discharge Summary</label>
        <label class="cb"><input type="checkbox"> Social Case Study Report</label>
        <label class="cb"><input type="checkbox"> Case Summary Report</label>
      </div>
      <div class="rec-col">
        <label class="cb"><input type="checkbox"> Laboratory Request</label>
        <label class="cb"><input type="checkbox"> Promissory Note /</label>
        <div class="rec-indent">Certificate of Balance</div>
        <label class="cb"><input type="checkbox"> Funeral Contract</label>
        <label class="cb"><input type="checkbox"> Transfer Permit</label>
        <label class="cb"><input type="checkbox"> Death Certificate</label>
        <label class="cb"><input type="checkbox"> Death Summary</label>
        <label class="cb"><input type="checkbox"> Referral Letter</label>
      </div>
      <div class="rec-col">
        <label class="cb"><input type="checkbox"> Contract of Employment</label>
        <label class="cb"><input type="checkbox"> Certificate of Employment</label>
        <label class="cb"><input type="checkbox"> Certificate of Attestation</label>
        <label class="cb"><input type="checkbox"> Income Tax Return</label>
        <label class="cb"><input type="checkbox"> Others</label>
        <input type="text" class="rec-input">
      </div>
    </div>
  </div>

  <!-- ASSISTANCE SECTION -->
  <div class="assist-section">
    <!-- Outright Cash -->
    <div class="assist-col">
      <div class="assist-title">If Outright Cash</div>
      <div style="font-size:10px;margin-bottom:4px;">The client is hereby recommended to receive</div>
      <input type="text" id="cash-type" style="text-align:center;font-weight:bold;font-size:10.5px;">
      <div class="acap" style="margin-bottom:2px;">Type of assistance: food, medical, cash relief, transportation, others</div>
      <div style="font-size:10px;margin:2px 0;">assistance for</div>
      <input type="text" id="cash-purpose" style="text-align:center;font-weight:bold;font-size:10.5px;" value="<?= val($intake['purpose_of_assistance'] ?? '') ?>">
      <div class="acap" style="margin-bottom:2px;">Purpose of assistance</div>
      <div style="font-size:10px;margin:2px 0;">in the amount of</div>
      <input type="text" id="cash-words" style="text-align:center;font-weight:bold;">
      <div class="acap" style="margin-bottom:3px;">Amount in words</div>
      <div style="display:flex;align-items:flex-end;gap:4px;font-size:10px;">
        <span>PhP</span>
        <input type="text" id="cash-fig" class="amt-fig" value="<?= val($intake['amount_needed'] ?? '') ?>">
        <span>.</span>
      </div>
      <div class="acap" style="margin-left:26px;text-align:left;">Amount in figures</div>
    </div>
    <!-- Guarantee Letter -->
    <div class="assist-col">
      <div class="assist-title">If Guarantee Letter</div>
      <div style="display:flex;align-items:center;justify-content:center;gap:6px;margin-bottom:5px;font-size:10px;">
        <span>GL No.</span>
        <div class="gl-box"><input type="text" id="gl-no"></div>
      </div>
      <div style="font-size:10px;margin-bottom:4px;">The client is hereby recommended to receive</div>
      <input type="text" id="gl-type">
      <div class="acap" style="margin-bottom:2px;">Type of assistance: medical, burial, others</div>
      <div style="font-size:10px;margin:2px 0;">assistance for</div>
      <input type="text" id="gl-purpose">
      <div class="acap" style="margin-bottom:2px;">Purpose of assistance</div>
      <div style="font-size:10px;margin:2px 0;">in the amount of</div>
      <div style="display:flex;align-items:flex-end;justify-content:space-between;gap:4px;margin-bottom:2px;">
        <div style="flex:1;">
          <input type="text" id="gl-words" style="font-weight:bold;font-size:10.5px;">
          <div class="acap">Amount in words</div>
        </div>
        <div>
          <div style="display:flex;align-items:flex-end;gap:2px;font-size:10px;">
            <span>PhP</span>
            <input type="text" id="gl-fig" class="amt-fig-sm" placeholder=",000.00">
          </div>
          <div class="acap">Amount in figures</div>
        </div>
      </div>
      <div style="display:flex;align-items:flex-end;gap:3px;margin-top:4px;font-size:10px;">
        <span>payable to</span>
        <input type="text" id="payable-to" style="flex:1;width:auto;">
      </div>
      <div class="acap" style="margin-left:58px;text-align:left;margin-bottom:2px;">Name of Service provider</div>
      <input type="text" id="provider-addr">
      <div class="acap">Address of Service provider</div>
    </div>
  </div>

  <!-- PREPARED / APPROVED -->
  <div class="sign-grid" style="margin-bottom:2px;">
    <div class="sign-col"><div style="font-weight:bold;font-size:10.5px;">Prepared and certified by:</div></div>
    <div class="sign-col"><div style="font-weight:bold;font-size:10.5px;">Approved by:</div></div>
  </div>
  <div class="sign-grid" style="margin-bottom:8px;">
    <div class="sign-col">
      <div class="sign-line"></div>
      <div style="font-size:9px;font-weight:bold;">Social Worker</div>
      <div class="sign-cap">(Signature over Printed Name)</div>
      <div class="lic-row"><span>License Number</span><input type="text" id="license-no"></div>
    </div>
    <div class="sign-col">
      <div class="sign-line"></div>
      <div style="font-size:9px;font-weight:bold;">Approving Authority</div>
      <div class="sign-cap">(Signature over Printed Name)</div>
    </div>
  </div>

  <!-- ACKNOWLEDGMENT RECEIPT -->
  <div class="ack-hdr">ACKNOWLEDGMENT RECEIPT</div>
  <div class="ack-body">

    <!-- FIX 1: Date row — year is now an editable input, not hardcoded -->
    <div style="display:flex;justify-content:flex-end;align-items:flex-end;gap:6px;margin-bottom:6px;font-size:10px;">
      <span style="font-weight:bold;">Date:</span>
      <div class="date-wrap">
        <div class="date-box">
          <input type="text" id="ack-mm" placeholder="MM" maxlength="2" style="width:24px;">
          <input type="text" id="ack-dd" placeholder="DD" maxlength="2" style="width:24px;">
          <input type="text" id="ack-yy" placeholder="YYYY" maxlength="4" style="width:36px;">
        </div>
        <div class="date-sub"><span>MM</span><span>DD</span><span class="dy">YYYY</span></div>
      </div>
    </div>

    <!-- FIX 2: Amount row — captions sit directly under their respective fields -->
    <div style="margin-bottom:10px;">
      <div style="display:flex;align-items:flex-end;gap:4px;font-size:10.5px;">
        <span style="white-space:nowrap;">I acknowledge receipt of assistance in the amount of</span>
        <div style="flex:1;min-width:60px;display:flex;flex-direction:column;">
          <input type="text" id="ack-words" style="width:100%;">
          <div style="font-size:7.5px;color:#555;text-align:center;margin-top:1px;">Amount in words</div>
        </div>
        <div style="display:flex;flex-direction:column;padding-bottom:0;">
          <input type="text" id="ack-unit" value="THOUSAND PESOS" style="font-weight:bold;text-align:center;width:120px;">
          <div style="font-size:7.5px;color:#555;text-align:center;margin-top:1px;">Amount in words</div>
        </div>
        <div style="display:flex;flex-direction:column;align-items:flex-end;padding-bottom:0;">
          <div style="display:flex;align-items:flex-end;gap:4px;font-size:10px;">
            <span>PhP</span>
            <div style="display:flex;flex-direction:column;">
              <input type="text" id="ack-fig" class="amt-fig" placeholder=",000.00">
              <div style="font-size:7.5px;color:#555;text-align:center;margin-top:1px;">Amount in figures</div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <div style="font-weight:bold;font-size:11px;text-align:center;margin-bottom:4px;">Received by:</div>
    <div style="display:flex;flex-direction:column;align-items:center;gap:2px;margin-top:20px;">
      <div style="border-bottom:1px solid #333;width:230px;"></div>
      <div style="font-size:9px;font-weight:bold;">Client</div>
      <div style="font-size:8px;color:#444;">(Signature over Printed Name)</div>
    </div>
  </div>

  <div class="page-lbl">PAGE 1 of 1</div>
  <div class="form-footer">
    DSWD Field Office 1, Quezon Avenue, City of San Fernando, La Union, Philippines 2500<br>
    Website: fo1.dswd.gov.ph &nbsp;&nbsp; Tel Nos.: (072)687-8000 &nbsp;&nbsp; Telefax: (072)888-2184
  </div>

</div>
<script>
  // PCN: auto-advance and backspace nav
  const pcnCells = Array.from(document.querySelectorAll('#pcn-row .pcn-cell input'));
  pcnCells.forEach((inp, i) => {
    inp.addEventListener('input', () => {
      inp.value = inp.value.replace(/[^0-9A-Za-z]/g, '');
      if (inp.value.length >= 1 && i < pcnCells.length - 1) pcnCells[i + 1].focus();
    });
    inp.addEventListener('keydown', e => {
      if (e.key === 'Backspace' && inp.value === '' && i > 0) pcnCells[i - 1].focus();
    });
  });

  // Date fields: numeric only + auto-advance
  function setupDate(mmId, ddId, yyId) {
    const mm = document.getElementById(mmId);
    const dd = document.getElementById(ddId);
    const yy = yyId ? document.getElementById(yyId) : null;
    if (mm) mm.addEventListener('input', () => { mm.value = mm.value.replace(/\D/g,''); if (mm.value.length >= 2 && dd) dd.focus(); });
    if (dd) dd.addEventListener('input', () => { dd.value = dd.value.replace(/\D/g,''); if (dd.value.length >= 2 && yy) yy.focus(); });
    if (yy) yy.addEventListener('input', () => { yy.value = yy.value.replace(/\D/g,''); });
  }
  setupDate('date-mm', 'date-dd', 'date-yy');
  setupDate('bd-mm', 'bd-dd', 'bd-yy');
  // FIX: acknowledgment date now includes editable year (ack-yy)
  setupDate('ack-mm', 'ack-dd', 'ack-yy');
</script>
</body>
</html>
