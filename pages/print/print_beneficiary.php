<?php
include '../../config/db.php';

$id = $_GET['id'] ?? 0;

/* BENEFICIARY */
$stmt = $conn->prepare("SELECT * FROM beneficiaries WHERE beneficiary_id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$beneficiary = $stmt->get_result()->fetch_assoc();

if (!$beneficiary) {
    die('<p style="font-family:Arial;padding:20px;color:red;">Beneficiary not found.</p>');
}

/* CLIENT */
$client = null;
if(!empty($beneficiary['client_id'])){
    $q = $conn->prepare("SELECT * FROM clients WHERE client_id=?");
    $q->bind_param("i",$beneficiary['client_id']);
    $q->execute();
    $client = $q->get_result()->fetch_assoc();
}

/* FAMILY */
$fam = $conn->prepare("SELECT * FROM family_composition WHERE beneficiary_id=?");
$fam->bind_param("i",$id);
$fam->execute();
$family = $fam->get_result();

/* ASSISTANCE */
$assist = $conn->prepare("SELECT * FROM dswd_assistance WHERE beneficiary_id=?");
$assist->bind_param("i",$id);
$assist->execute();
$assist_result = $assist->get_result();

/* STORE INTO ARRAY */
$assist_data = [];
while($row = $assist_result->fetch_assoc()){
    $assist_data[] = $row;
}

/* DATE */
$date = !empty($beneficiary['created_at']) 
    ? strtotime($beneficiary['created_at']) 
    : time(); // fallback to today

$mm = date('m', $date);
$dd = date('d', $date);
$yy = date('Y', $date);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DSWD Information Sheet</title>

<link rel="stylesheet" href="../../css/bootstrap.min.css">
<link rel="stylesheet" href="../../css/bootstrap-icons-1.11.0/bootstrap-icons.css">

<style>
  * {
    margin: 0;
    padding: 0;
    box-sizing: border-box;
  }

  body {
    background-color: white;
    font-family: Arial, Helvetica, sans-serif;
    display: flex;
    justify-content: center;
    margin: 0;
    padding: 10px;
  }

  .page {
    width: 210mm;
    min-height: 297mm;
    background-color: white;
    padding: 10px 10px 15px 10px;
    position: relative;
  }

  .page_border{
    border: 3px solid black;
  }

  .header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 10px;
  }

  .header-left {
    display: flex;
    align-items: center;
    padding-left: 50px;
  }

  .dswd-logo {
    width: 70px;
    height: 70px;
    border-radius: 5px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-right: 30px;
    margin-bottom: -15px;
  }
  
  .dswd_png{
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
  
  .AICS_png{
    height: 100%;
  }
  .bp_png{
    height: 100%;
  }

  .header-logos {
    display: flex;
    gap: 6px;
    align-items: center;
    margin-left: 10px;
  }

  .header-right { font-size: 12px; padding: 5px 50px 0 0;}
  .header-right div { margin-bottom: 1px; display: flex; align-items: center; gap: 5px; }

  .title {
    text-align: center;
    font-size: 24px;
    font-weight: bold;
    letter-spacing: 3px;
    margin: 3px 0 15px 0;
    color: #111;
  }

  .pcn-date-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 8px;
    padding: 0 15px;
  }

  .pcn-section { display: flex; align-items: center; gap: 3px; }
  .pcn-label { font-size: 11px; font-weight: bold; }
  .pcn-boxes { display: flex; }

  .pcn-box {
    width: 17px;
    height: 19px;
    border: 1px solid #444;
    background: white;
    text-align: center;
    font-size: 10px;
    margin-left: -1px;
    outline: none;
  }
  .pcn-box:first-child { margin-left: 0; }

  .date-section { display: flex; align-items: flex-start; gap: 4px; }
  .date-label { font-weight: bold; font-size: 12px; margin-top: 2px; }
  .date-field { display: flex; flex-direction: column; align-items: center; }

  .date-field input {
    width: 35px;
    height: 19px;
    border: 1px solid #444;
    background: white;
    text-align: center;
    font-size: 10px;
    outline: none;
  }

  .date-field.year input { width: 50px; }
  .date-field .date-sub { font-size: 7px; color: #555; margin-top: 1px; }

  .section-header {
    background: #8eaac2;
    padding: 4px 8px;
    font-size: 11px;
    font-weight: bold;
    color: white;
    border-top: 2px solid black;
    border-bottom: 2px solid black;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .thin-divider { height: 3px; }

  .field-row {
    display: flex;
    flex-direction: column;
  }

  /* Top area: inputs */
  .field-row .input-area {
    display: flex;
    width: 100%;
    height: 22px;
  }

  .field-row .input-area input {
    border: none;
    background: transparent;
    font-size: 12px;
    outline: none;
    padding: 2px 4px;
    font-family: Arial, Helvetica, sans-serif;
    height: 100%;
  }

  /* Middle: the continuous line */
  .field-row .line {
    width: 100%;
    height: 0;
    border-bottom: 2px solid black;
    flex-shrink: 0;
  }

  /* Bottom area: labels */
  .field-row .label-area {
    display: flex;
    width: 100%;
    padding: 1px 15px 3px 15px;
  }

  .field-row .label-area .lbl {
    font-size: 7.5px;
    color: #333;
    line-height: 1.2;
    padding-left: 2px;
  }

  .field-row .label-area .lbl i { font-style: italic; }

  /* Name row proportions */
  .name-row .w1 { width: 24%; }
  .name-row .w2 { width: 30%; }
  .name-row .w3 { width: 30%; }
  .name-row .w4 { width: 16%; }

  /* Address row proportions */
  .addr-row .w1 { width: 20%; }
  .addr-row .w2 { width: 17%; }
  .addr-row .w3 { width: 22%; }
  .addr-row .w4 { width: 28%; }
  .addr-row .w5 { width: 13%; }

  /* Details row proportions */
  .det-row .w1 { width: 15%; }
  .det-row .w2 { width: 16%; }
  .det-row .w3 { width: 8%; }
  .det-row .w4 { width: 10%; }
  .det-row .w5 { width: 15%; }
  .det-row .w6 { width: 16%; }
  .det-row .w7 { width: 20%; }

  /* Taller input area for details row */
  .det-row .input-area { height: 22px; }
  .det-row .label-area { padding-bottom: 4px; }

  /* Relasyon row */
  .relasyon_row {
    padding: 4px 0 5px 0;
    border-bottom: 1px solid #888;
    min-height: 24px;
  }

  .relasyon_row .rel-label {
    font-size: 8.5px;
    color: #222;
    margin-bottom: 2px;
    padding-left: 15px;
  }

  .katulad-section { display: flex; align-items: center; gap: 5px; }

  .katulad-check {
    width: 16px;
    height: 16px;
    border: 1.5px solid #333;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    background: white;
    font-size: 13px;
    color: #1a3a5c;
    font-weight: bold;
  }

  /* ============================================
     ASSISTANCE SECTION
     ============================================ */
  .assist-top {
    display: flex;
    border: none;
  }

  .assist-top-cell {
    padding: 4px 6px;
    font-size: 8.5px;
    color: #222;
    line-height: 1.4;
  }
  
  .assist-top-c1 {
    flex: 0 0 34%;
    border-style: solid;
    border-color: black;
    border-width: 2px 2px 0 0;
  }
  .assist-top-c2 {
    flex: 0 0 40%;
    border-style: solid;
    border-color: black;
    border-width: 2px 0 0 0;
  }
  .assist-top-c3 {
    flex: 0 0 26%;
    border-style: solid;
    border-color: black;
    border-width: 2px 0 0 0;
  }

 .assist-body {
    display: flex;
    min-height: 140px;
  }

  .assist-cb-area {
    flex: 0 0 34%;
    padding: 18px 10px 10px 10px;
    display: flex;
    flex-direction: column;
    justify-content: center;
    border-right: 1px solid #888;
    border-style: solid;
    border-color: black;
    border-width: 0 2px 0 0px;
  }

  .assist-cb-area label {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 11px;
  }

  .assist-lines-area {
    flex: 1;
    padding: 8px 10px 8px 8px;
    display: flex;
    flex-direction: column;
    justify-content: space-around;
  }

  .assist-numbered-row {
    display: flex;
    align-items: flex-end;
    height: 26px;
    gap: 4px;
  }

  .assist-num {
    font-size: 11px;
    min-width: 14px;
    flex-shrink: 0;
    padding-bottom: 2px;
  }

  .assist-numbered-row input {
    border: none;
    border-bottom: 1px solid #555;
    background: transparent;
    font-size: 10px;
    outline: none;
    font-family: Arial, Helvetica, sans-serif;
    padding: 1px 2px;
    height: 20px;
  }

  .assist-input-long { flex: 0 0 58%; }
  .assist-input-short { flex: 1; }


  .family-header {
    background: #8eaac2;
    padding: 4px 8px;
    font-size: 11px;
    font-weight: bold;
    color: white;
    border-top: 1.5px solid #666;
    border-bottom: 1.5px solid #666;
    display: flex;
    justify-content: space-between;
    align-items: center;
  }

  .family-header .italic-note { font-style: italic; font-weight: normal; font-size: 9px; }

  .family-table { width: 100%; border-collapse: collapse; }

  .family-table th {
    font-size: 9px;
    font-weight: bold;
    padding: 4px 6px;
    text-align: center;
    color: #222;
    line-height: 1.3;
  }
  
  .th1{
    border-style: solid;
    border-color: black;
    border-width: 2px 0 0 2px;
  }
  .th2{
    border-style: solid;
    border-color: black;
    border-width: 2px 0 0 0;
  }
  .th3{
    border-style: solid;
    border-color: black;
    border-width: 2px 0 0 0;
  }
    .th4{
    border-style: solid;
    border-color: black;
    border-width: 2px 0 0 0;
  }
    .th5{
    border-style: solid;
    border-color: black;
    border-width: 2px 0 0 0;
  }
    .th6{
    border-style: solid;
    border-color: black;
    border-width: 2px 2px 0 0;
  }

  .family-table th .sub {
    font-weight: normal;
    font-style: italic;
    display: block;
    font-size: 7.5px;
  }

  .family-table td {
    border: 2px solid black;
    padding: 2px 5px;
    height: 26px;
    font-size: 10px;
  }

  .family-table td input {
    width: 100%;
    border: none;
    background: transparent;
    outline: none;
    font-size: 10px;
    font-family: Arial, Helvetica, sans-serif;
  }

  .family-table .row-num {
    width: 22px;
    font-weight: bold;
    font-size: 11px;
    text-align: center;
    color: black;
  }


  .declaration-header {
    background: #8eaac2;
    padding: 4px 8px;
    font-size: 11px;
    font-weight: bold;
    color: white;
    border-top: 1.5px solid #666;
    border-bottom: 1.5px solid #666;
    margin-top: 5px;
  }

  .declaration-header .italic-part { font-style: italic; font-weight: normal; }

  .declaration-text {
    font-size: 8.5px;
    line-height: 1.55;
    padding: 8px 8px;
    text-align: justify;
    color: #111;
  }

  .declaration-text p { text-indent: 30px; margin-bottom: 5px; }

  .signature-section {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-top: 30px;
    padding: 0 15px 0 30px;
  }

  .signature-left { text-align: center; }

  .signature-line {
    width: 360px;
    border-bottom: 1px solid #333;
    padding-bottom: 2px;
    font-size: 12px;
    font-weight: bold;
  }
  .signature-label { font-size: 8.5px; font-style: italic; color: #222; }
  .signature-sublabel { font-size: 7.5px; font-style: italic; color: #444; }

  .thumbmark-box {
    width: 110px;
    height: 80px;
    border: 1px solid #555;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 11px;
    font-weight: bold;
    color: #444;
    background: rgba(255,255,255,0.15);
    margin-right: 10px;
  }

  .footer { text-align: center; margin-top: 10px; font-size: 8px; color: #222; line-height: 1.4; }
  .footer .page-num { font-weight: bold; font-size: 9px; margin-bottom: 2px; }

  /* Spacing between sections */
  .field-row + .field-row { margin-top: 2px; }

  /* Action Buttons */
  .action-buttons {
    position: fixed;
    top: 15px;
    right: 20px;
    display: flex;
    gap: 10px;
    z-index: 999;
  }

  .action-buttons .btn {
    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
  }

  @media print {

  @page {
    size: A4;
    margin: 0;
  }

  body {
    margin: 0;
    padding: 0;
    padding-top: 10px;
  }

  .page {
    width: 210mm;
    margin: 0 auto;
    zoom: 0.90;
  }

  .action-buttons {
    display: none;
  }
}
</style>
</head>
<body>
  <div class="action-buttons d-print-none">

    <button onclick="window.print()" class="btn btn-primary">
        <i class="bi bi-printer"></i> Print Form
    </button>

    <button onclick="cancelPrint()" class="btn btn-secondary">
      <i class="bi bi-x-circle"></i> Cancel
    </button>
  </div>

  <div class="print-container">
    <div class="page">

      <!-- HEADER -->  
      <div class="page_border">
      <div class="header">
        
        <div class="header-left">
          <div class="dswd-logo">
            <img class="dswd_png" src="../../assets/img/DSWD-Logo.png">
          </div>
          <div class="sub_logo">
            <img class="AICS_png" src="../../assets/img/AICS-Official-Logo.png">
          </div>
          <div class="sub_logo">
            <img class="bp_png" src="../../assets/img/Bagong_Pilipinas_logo.png">
          </div>
        </div>
        
        <div class="header-right">
          <div><span style="font-weight:bold; font-size:13px;">#</span> <span style="font-weight:bold;">Central Office</span></div>
          <div><span style="font-weight:bold; font-size:13px;">#</span> <span style="font-weight:bold;">Field Office</span> <span style="margin-left:3px;">I</span></div>
        </div>
        
      </div>

      <div class="title">INFORMATION SHEET</div>

      <!-- PCN & DATE -->
      <div class="pcn-date-row">
        <div class="pcn-section">
          <span class="pcn-label">PCN:</span>
          <div class="pcn-boxes">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
            <input type="text" class="pcn-box" maxlength="1">
          </div>
        </div>

        <div class="date-section">
          <span class="date-label">Date</span>

          <div class="date-field">
            <input type="text" maxlength="2" value="<?= $mm ?>">
            <span class="date-sub">MM</span>
          </div>

          <div class="date-field">
            <input type="text" maxlength="2" value="<?= $dd ?>">
            <span class="date-sub">DD</span>
          </div>

          <div class="date-field year">
            <input type="text" maxlength="4" value="<?= $yy ?>">
            <span class="date-sub">YYYY</span>
          </div>
        </div>
      </div>

      <!-- ===== SECTION 1: KINATAWAN/KLIYENTE ===== -->
      <div class="section-header">
        <span><b>IMPORMASYON NG KINATAWAN/KLIYENTE</b> <i>(Authorized Representative's/Client's Identifying Information)</i></span>
      </div>
      <div class="thin-divider"></div>

      <!-- Name Row -->
      <div class="field-row name-row">
        <div class="input-area">
          <input type="text" class="w1" value="<?= htmlspecialchars($client['last_name'] ?? '') ?>">
          <input type="text" class="w2" value="<?= htmlspecialchars($client['first_name'] ?? '') ?>">
          <input type="text" class="w3" value="<?= htmlspecialchars($client['middle_name'] ?? '') ?>">
          <input type="text" class="w4" value="<?= htmlspecialchars($client['ext'] ?? '') ?>">
        </div>
        <div class="line"></div>
        <div class="label-area">
          <span class="lbl w1">Apelyido <i>(Last Name)</i></span>
          <span class="lbl w2">Unang Pangalan <i>(First Name)</i></span>
          <span class="lbl w3">Gitnang Pangalan <i>(Middle Name)</i></span>
          <span class="lbl w4">Ext. <i>(Sr.,Jr.,I,II)</i></span>
        </div>
      </div>

      <!-- Address Row -->
      <div class="field-row addr-row">
        <div class="input-area">
          <input type="text" class="w1" value="<?= htmlspecialchars($client['street_address'] ?? '') ?>">
          <input type="text" class="w2" value="<?= htmlspecialchars($client['barangay'] ?? '') ?>">
          <input type="text" class="w3" value="<?= htmlspecialchars($client['city'] ?? '') ?>">
          <input type="text" class="w4" value="<?= htmlspecialchars($client['province'] ?? '') ?>">
          <input type="text" class="w5" value="<?= htmlspecialchars($client['region'] ?? '') ?>">
        </div>
        <div class="line"></div>
        <div class="label-area">
          <span class="lbl w1">Numero ng Bahay/Kalye <i>(Street Address)</i></span>
          <span class="lbl w2">Barangay <i>(Ex. Batasan Hills)</i></span>
          <span class="lbl w3">Lungsod/Bayan <i>(City/Municipality)</i></span>
          <span class="lbl w4">Lalawigan/Distrito <i>(Province/District)</i></span>
          <span class="lbl w5">Rehiyon <i>(Region)</i></span>
        </div>
      </div>

      <!-- Details Row -->
      <div class="field-row det-row">
        <div class="input-area">
          <input type="text" class="w1" value="<?= htmlspecialchars($client['mobile_number'] ?? '') ?>">
          <input type="text" class="w2" value="<?= htmlspecialchars(!empty($client['birthdate']) && $client['birthdate'] !== '0000-00-00' ? date('m-d-Y', strtotime($client['birthdate'])) : '') ?>">
          <input type="text" class="w3" value="<?= htmlspecialchars($client['age'] ?? '') ?>">
          <input type="text" class="w4" value="<?= htmlspecialchars($client['sex'] ?? '') ?>">
          <input type="text" class="w5" value="<?= htmlspecialchars($client['civil_status'] ?? '') ?>">
          <input type="text" class="w6" value="<?= htmlspecialchars($client['occupation'] ?? '') ?>">
          <input type="text" class="w7" value="<?= htmlspecialchars($client['monthly_income'] ?? '') ?>">
        </div>
        <div class="line"></div>
        <div class="label-area">
          <span class="lbl w1">Numero ng Mobile <i>(Mobile No.)</i></span>
          <span class="lbl w2">Petsa ng Kapanganakan<br><i>(Birthdate/ MM-DD-YYYY)</i></span>
          <span class="lbl w3">Edad <i>(Age)</i></span>
          <span class="lbl w4">Kasarian <i>(Sex)</i></span>
          <span class="lbl w5">Katayuang Sibil <i>(Civil Status)</i></span>
          <span class="lbl w6">Hanapbuhay <i>(Occupation)</i></span>
          <span class="lbl w7">Buwanang Kita <i>(Monthly Income)</i></span>
        </div>
      </div>

      <!-- Relasyon Row -->
      <div class="relasyon_row">
        <input type="text" style="border: none; border-bottom: 2px solid #000; width:300px; font-size: 12px;" value="<?= htmlspecialchars($client['relationship_to_beneficiary'] ?? '') ?>">
        <div class="rel-label"><b>Relasyon sa Benepisyaryo</b> <i>(Relationship to the Beneficiary)</i></div>
      </div>

      <!-- ===== SECTION 2: BENEPISYARYO ===== -->
      <div class="section-header">
        <span><b>IMPORMASYON NG BENEPISYARYO</b> <i>(Beneficiary's Identifying Information)</i></span>
        <div class="katulad-section">
          <span class="katulad-check">✓</span>
          <span style="font-weight:bold; font-size:10px;">KATULAD NG NASA ITAAS</span>
        </div>
      </div>
      <div class="thin-divider"></div>

      <!-- Beneficiary Name Row -->
      <div class="field-row name-row">
        <div class="input-area">
            <input type="text" class="w1" value="<?= htmlspecialchars($beneficiary['last_name'] ?? '') ?>">
            <input type="text" class="w2" value="<?= htmlspecialchars($beneficiary['first_name'] ?? '') ?>">
            <input type="text" class="w3" value="<?= htmlspecialchars($beneficiary['middle_name'] ?? '') ?>">
            <input type="text" class="w4" value="<?= htmlspecialchars($beneficiary['ext'] ?? '') ?>">
        </div>
        <div class="line"></div>
        <div class="label-area">
          <span class="lbl w1">Apelyido <i>(Last Name)</i></span>
          <span class="lbl w2">Unang Pangalan <i>(First Name)</i></span>
          <span class="lbl w3">Gitnang Pangalan <i>(Middle Name)</i></span>
          <span class="lbl w4">Ext. <i>(Sr.,Jr.,I,II)</i></span>
        </div>
      </div>

      <!-- Beneficiary Address Row -->
      <div class="field-row addr-row">
        <div class="input-area">
          <input type="text" class="w1" value="<?= htmlspecialchars($beneficiary['street_address'] ?? '') ?>">
          <input type="text" class="w2" value="<?= htmlspecialchars($beneficiary['barangay'] ?? '') ?>">
          <input type="text" class="w3" value="<?= htmlspecialchars($beneficiary['city'] ?? '') ?>">
          <input type="text" class="w4" value="<?= htmlspecialchars($beneficiary['province'] ?? '') ?>">
          <input type="text" class="w5" value="<?= htmlspecialchars($beneficiary['region'] ?? '') ?>">
        </div>
        <div class="line"></div>
        <div class="label-area">
          <span class="lbl w1">Numero ng Bahay/Kalye <i>(Street Address)</i></span>
          <span class="lbl w2">Barangay <i>(Ex. Batasan)</i></span>
          <span class="lbl w3">Lungsod/Bayan <i>(City/Municipality)</i></span>
          <span class="lbl w4">Lalawigan/Distrito <i>(Province/District)</i></span>
          <span class="lbl w5">Rehiyon <i>(Region)</i></span>
        </div>
      </div>

      <!-- Beneficiary Details Row -->
      <div class="field-row det-row">
        <div class="input-area">
          <input type="text" class="w1" value="<?= htmlspecialchars($beneficiary['mobile_number'] ?? '') ?>">
          <input type="text" class="w2" value="<?= htmlspecialchars(!empty($beneficiary['birthdate']) && $beneficiary['birthdate'] !== '0000-00-00' ? date('m-d-Y', strtotime($beneficiary['birthdate'])) : '') ?>">
          <input type="text" class="w3" value="<?= htmlspecialchars($beneficiary['age'] ?? '') ?>">
          <input type="text" class="w4" value="<?= htmlspecialchars($beneficiary['sex'] ?? '') ?>">
          <input type="text" class="w5" value="<?= htmlspecialchars($beneficiary['civil_status'] ?? '') ?>">
          <input type="text" class="w6" value="<?= htmlspecialchars($beneficiary['occupation'] ?? '') ?>">
          <input type="text" class="w7" value="<?= htmlspecialchars($beneficiary['monthly_income'] ?? '') ?>">
        </div>
        <div class="line"></div>
        <div class="label-area">
          <span class="lbl w1">Numero ng Mobile <i>(Mobile No.)</i></span>
          <span class="lbl w2">Petsa ng Kapanganakan<br><i>(Birthdate/ MM-DD-YYYY)</i></span>
          <span class="lbl w3">Edad <i>(Age)</i></span>
          <span class="lbl w4">Kasarian <i>(Sex)</i></span>
          <span class="lbl w5">Katayuang Sibil <i>(Civil Status)</i></span>
          <span class="lbl w6">Hanapbuhay <i>(Occupation)</i></span>
          <span class="lbl w7">Buwanang Kita <i>(Monthly Income)</i></span>
        </div>
      </div>
      <br>
      <!-- ===== ASSISTANCE SECTION ===== -->
      <div class="assist-top">
        <div class="assist-top-cell assist-top-c1">
          Ikaw ba ay nakakuha na ng tulong mula sa DSWD?<br>
          <i>(Have you received any assistance from the DSWD?)</i>
        </div>
        <div class="assist-top-cell assist-top-c2">
          <b>Natanggap na tulong sa DSWD</b> <i>(Assistance received from DSWD)</i><br>
          <i>Gamitin ang likurang bahagi ng papel kung kinakailangan</i>
        </div>
        <div class="assist-top-cell assist-top-c3">
          <b>Petsa ng tulong</b> <i>(Date of assistance received)</i>
        </div>
      </div>

      <div class="assist-body">
        <div class="assist-cb-area">

          <label>
            <input type="checkbox"
            <?= ($beneficiary['received_dswd_assistance'] == 0) ? 'checked' : '' ?>>
            Hindi
          </label>

          <label>
            <input type="checkbox"
            <?= ($beneficiary['received_dswd_assistance'] == 1) ? 'checked' : '' ?>>
            Oo
          </label>

        </div>
        <div class="assist-lines-area">
          <?php 
          $total = max(5, count($assist_data)); 
          for($i=0; $i<$total; $i++): 
          ?>
          <div class="assist-numbered-row">
            <span class="assist-num"><?= $i+1 ?></span>
            <input type="text" class="assist-input-long"
            value="<?= $assist_data[$i]['assistance_type'] ?? '' ?>">
            <input type="text" class="assist-input-short"
            value="<?= isset($assist_data[$i]['date_received']) 
            ? date('m-d-Y', strtotime($assist_data[$i]['date_received'])) 
            : '' ?>">
          </div>
          <?php endfor; ?>
        </div>
      </div>

      <!-- ===== FAMILY COMPOSITION ===== -->
      <div class="family-header">
        <span><b><i>KOMPOSISYON NG PAMILYA</i></b> <i>(Family Composition)</i></span>
        <span class="italic-note"><i>Paalala: Gamitin ang likurang bahagi ng papel kung kinakailangan.</i></span>
      </div>

      <table class="family-table">
        <thead>
          <tr>
            <th class="th1" style="width:22px;"></th>
            <th class="th2" style="width:32%;">Buong Pangalan<span class="sub">(Full Name)</span></th>
            <th class="th3" style="width:24%;">Relasyon sa Benepisyaryo<span class="sub">(Relationship to the Beneficiary)</span></th>
            <th class="th4" style="width:8%;">Edad<span class="sub">(Age)</span></th>
            <th class="th5" style="width:16%;">Hanapbuhay<span class="sub">(Occupation)</span></th>
            <th class="th6" style="width:16%;">Buwanang Kita<span class="sub">(Monthly Income)</span></th>
          </tr>
        </thead>
        <tbody>
    <?php $i=1; while($row = $family->fetch_assoc()): ?>
    <tr>
        <td class="row-num"><?= $i++ ?></td>
        <td><input type="text" value="<?= htmlspecialchars($row['full_name'] ?? '') ?>"></td>
        <td><input type="text" value="<?= htmlspecialchars($row['relationship_to_beneficiary'] ?? '') ?>"></td>
        <td><input type="text" value="<?= htmlspecialchars($row['age'] ?? '') ?>"></td>
        <td><input type="text" value="<?= htmlspecialchars($row['occupation'] ?? '') ?>"></td>
        <td><input type="text" value="<?= htmlspecialchars($row['monthly_income'] ?? '') ?>"></td>
    </tr>
    <?php endwhile; ?>
    <?php while($i <= 5): ?>
    <tr>
        <td class="row-num"><?= $i++ ?></td>
        <td><input type="text" value=""></td>
        <td><input type="text" value=""></td>
        <td><input type="text" value=""></td>
        <td><input type="text" value=""></td>
        <td><input type="text" value=""></td>
    </tr>
    <?php endwhile; ?>
    </tbody>
      </table>

      <!-- ===== DECLARATION ===== -->
      <div class="declaration-header">
        DEKLARASYON NG PAHINTULOT <span class="italic-part">(Consent Form)</span>
      </div>

      <div class="declaration-text">
        <p>Ako ay nagdedeklara sa ilalim ng parusa ng pagsisinungaling (perjury), na ang lahat ng impormasyon sa aplikasyon na ito ay totoo at tama batay sa aking personal na kaalaman at mga autentikong rekord na isinumite sa Department of Social Welfare and Development (DSWD). Anuman mali o mapanlinlang na impormasyon na ibinigay, o paggawa ng pekeng/pinalawak na mga dokumento ay magiging sanhi ng nararapat na hakbang na legalisabon sa akin at awtomatikong magpapawalan-bisa sa anumang tulong na ibinigay kaugnay ng aplikasyon na ito.</p>
        <p>Ako ay sumasang-ayon na ang lahat ng personal na datos (ayon sa depinisyon sa ilalim ng Republic Act 10173 o Data Privacy Law ng 2012 at mga patibubay nito) at impormasyon o mga rekord ng mga transaksyon sa account sa DSWD ay maaaring iproseso, i-profile, o ibahagi sa mga humihiling na partido o para sa layunin ng anumang hukuman, proseso ng batas, pagsusuri, inquiry, audit, o imbestigasyon ng anumang awtoridad.</p>
      </div>

      <!-- Signature -->
      <div class="signature-section">
        <div class="signature-left">
          <div class="signature-line">
            <?php
              if (!empty($client)) {
                echo $client['first_name'] . ' ' . $client['middle_name'] . ' ' . $client['last_name'];
              } 
              else {
                echo $beneficiary['first_name'] . ' ' . $beneficiary['middle_name'] . ' ' . $beneficiary['last_name'];
              }
            ?>
          </div>
          <div class="signature-label">Lagda sa ibabaw ng Buong Pangalan ng Kinatawan/Kliyente</div>
          <div class="signature-sublabel">(Signature over Printed Name of the Authorized Representative/Client)</div>
        </div>
        <div class="thumbmark-box">Thumbmark</div>
      </div>

      <!-- Footer -->
      <div class="footer">
        <div class="page-num">PAGE 1 of 1</div>
        <div>DSWD Field Office 1, Quezon Avenue, City of San Fernando, La Union, Philippines 2500</div>
        <div>Website: fo1.dswd.gov.ph  Tel Nos.: (072)687-8000 Telefax: (072)888-2184</div>
      </div>

    </div>
    </div>
  </div>
  <script>
    document.querySelectorAll('.pcn-box').forEach((box, i, boxes) => {
      box.addEventListener('input', function() {
        if (this.value.length === 1 && i < boxes.length - 1) boxes[i + 1].focus();
      });
      box.addEventListener('keydown', function(e) {
        if (e.key === 'Backspace' && this.value === '' && i > 0) boxes[i - 1].focus();
      });
    });

    //Back button
    function cancelPrint(){
      window.close();
    }

  </script>
</body>
</html>