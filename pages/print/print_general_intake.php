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

/* GENERAL INTAKE + FINANCIAL + MATERIAL ASSISTANCE */
$intakeStmt = $conn->prepare("
    SELECT gi.*,
        fa.medical, fa.funeral, fa.transportation, fa.educational, fa.food_assistance, fa.cash_relief,
        ma.family_food_packs, ma.other_food_items, ma.hygiene_sleeping_kits, ma.assistive_devices, ma.rice
    FROM general_intake gi
    LEFT JOIN financial_assistance fa ON fa.intake_id = gi.intake_id
    LEFT JOIN material_assistance ma ON ma.intake_id = gi.intake_id
    WHERE gi.beneficiary_id=?
    ORDER BY gi.intake_date DESC LIMIT 1
");
$intakeStmt->bind_param("i", $id);
$intakeStmt->execute();
$intake = $intakeStmt->get_result()->fetch_assoc();

/* SECTORS */
$secStmt = $conn->prepare("SELECT sector_name FROM beneficiary_sectors WHERE beneficiary_id=?");
$secStmt->bind_param("i", $id);
$secStmt->execute();
$sectorRows = $secStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$sectors = array_column($sectorRows, 'sector_name');

/* SUBCATEGORIES */
$subStmt = $conn->prepare("SELECT subcategory_name FROM beneficiary_subcategories WHERE beneficiary_id=?");
$subStmt->bind_param("i", $id);
$subStmt->execute();
$subRows = $subStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$subcategories = array_column($subRows, 'subcategory_name');

/* HELPERS */
function checked_if($condition){ return $condition ? 'checked' : ''; }
function val($v){ return htmlspecialchars($v ?? ''); }
function chk_in($needle, $arr){ return in_array($needle, $arr) ? 'checked' : ''; }

/* INTAKE DATE PARTS */
$intake_date = $intake['intake_date'] ?? '';
$mm = ($intake_date && $intake_date !== '0000-00-00') ? date('m', strtotime($intake_date)) : '';
$dd = ($intake_date && $intake_date !== '0000-00-00') ? date('d', strtotime($intake_date)) : '';
$yy = ($intake_date && $intake_date !== '0000-00-00') ? date('Y', strtotime($intake_date)) : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DSWD General Intake Sheet</title>
<style>
  * { margin: 0; padding: 0; box-sizing: border-box; }

  body {
    font-family: Arial, sans-serif;
    font-size: 11px;
    background: white;
    display: flex;
    flex-direction: column;
    align-items: center;
    padding: 20px;
  }

  .page {
    background: white;
    width: 750px;
    padding: 0 16px 16px 16px;
    border: 3px solid black;
    margin-bottom: 20px;
  }

  /* Header */
  .header {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-bottom: 8px;
  }
  .header img { height: 50px; }
  .header-logos {
    display: flex;
    align-items: center;
    gap: 6px;
  }
  .logo-dswd {
    display: flex;
    align-items: center;
  }
  .logo-dswd img{
    height: 70px;
    margin-bottom: -17px;
  }


  .logo-dswd .dswd-sub {
    font-size: 7px;
    color: #333;
    line-height: 1.2;
    max-width: 120px;
  }
  .logo-circle {
    width: 46px; height: 46px;
    border-radius: 50%;
    display: flex; align-items: center; justify-content: center;
    overflow: hidden;
  }
  .logo-bagong {
    display: flex; flex-direction: column; align-items: center;
    font-size: 7px; color: #c00; font-weight: bold; text-align: center;
  }
  .logo-bagong .bp-circle {
    width: 46px; height: 46px;
    border-radius: 50%;
    background: #e8c840;
    border: 2px solid #c00;
    display: flex; align-items: center; justify-content: center;
    font-size: 6px; color: #c00; font-weight: 900; text-align: center;
  }

  /* Title bar */
  .title-bar {
    background: #8eaac2;
    color: white;
    text-align: center;
    font-size: 14px;
    font-weight: bold;
    letter-spacing: 2px;
    padding: 5px;
    border-top: 2px solid black;
    border-bottom: 2px solid black;
  }

  /* Top checkboxes row */
  .top-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr 1fr;
    gap: 4px;
    font-size: 10.5px;
  }
  .top-cell { 
    display: flex; 
    flex-direction: column; 
    gap: 2px;
    border-style: solid;
    border-color: black;
    border-width: 0 2px 0 0;
    padding-top: 7px;
  }
  .top-cell label { display: flex; align-items: center; gap: 4px; }
  .top-cell input[type="checkbox"] { width: 12px; height: 12px; }
  .top-cell input[type="radio"] { width: 12px; height: 12px; }
  
  .last_top_cell_box{
    border:none;
  }

  .date-row {
    display: flex;
    align-items: center;
    gap: 4px;
    font-size: 10.5px;
  }
  .date-row input[type="text"] {
    border: none; border-bottom: 1px solid #555;
    background: transparent; width: 30px; font-size: 10px; text-align: center;
  }
  .date-label { font-size: 8px; color: #555; }

  /* Client Name */
  .section-label { font-weight: bold; font-size: 11px; margin-bottom: 2px; }
  .name-row {
    display: grid;
    grid-template-columns: 2fr 2fr 2fr 1fr;
    gap: 4px;
    margin-bottom: 6px;
  }
  .name-field { display: flex; flex-direction: column; }
  .name-field input[type="text"] {
    border: none; border-bottom: 1px solid #555;
    background: transparent; font-size: 11px; width: 100%;
  }
  .field-label { font-size: 9px; color: #555; text-align: center; border-top: 1px solid #555; padding-top: 1px; margin-top: 1px; }

  .beneficiary-row {
    display: flex; align-items: center; gap: 6px; margin-bottom: 4px;
  }
  .beneficiary-row label { font-weight: bold; font-size: 11px; }
  .beneficiary-row input[type="checkbox"] { width: 12px; height: 12px; }
  .same-as { display: flex; align-items: center; gap: 3px; font-size: 10px; border: 1px solid #555; padding: 1px 4px; }

  /* Purpose line */
  .inline-field {
    display: flex; align-items: center; gap: 4px; margin-bottom: 4px;
  }
  .inline-field span { font-weight: bold; font-size: 11px; white-space: nowrap; }
  .inline-field input[type="text"] {
    flex: 1; border: none; border-bottom: 1px solid #555;
    background: transparent; font-size: 11px;
  }

  /* Mode of Assistance */
  .mode-row {
    display: flex; align-items: center; gap: 6px; margin-bottom: 4px; flex-wrap: wrap;
  }
  .mode-row span { font-weight: bold; font-size: 11px; }
  .mode-option {
    display: flex; align-items: center; gap: 3px; font-size: 10.5px;
    border: 1px solid #555; padding: 1px 5px;
  }
  .mode-option input[type="checkbox"] { width: 12px; height: 12px; }

  .amount-row {
    display: flex; align-items: center; gap: 4px; margin-bottom: 6px;
  }
  .amount-row span { font-weight: bold; font-size: 11px; }
  .amount-row input[type="text"] {
    border: none; border-bottom: 1px solid #555;
    background: transparent; font-size: 11px; width: 80px;
  }

  /* Two column main layout */
  .two-col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 0;
    border: 1px solid #888;
  }
  .col-left { border-right: 1px solid #888; padding: 6px; }
  .col-right { padding: 6px; }

  .section-header {
    color: white;
    font-weight: bold;
    font-size: 10px;
    letter-spacing: 0.5px;
    padding: 3px 6px;
    margin: -6px -6px 6px -6px;
    text-transform: uppercase;
    background: #8eaac2;
    border-top: 2px solid black;
    border-bottom: 2px solid black;
  }

  .sub-section-header {
    background: #8eaac2;
    color: white;
    font-weight: bold;
    font-size: 10px;
    letter-spacing: 0.5px;
    padding: 3px 6px;
    margin: 6px -6px 6px -6px;
    text-transform: uppercase;
    border-top: 2px solid black;
    border-bottom: 2px solid black;
  }

  .check-item {
    display: flex; align-items: flex-start; gap: 4px;
    font-size: 10.5px; margin-bottom: 3px;
  }
  .check-item input[type="checkbox"] { width: 12px; height: 12px; margin-top: 1px; flex-shrink: 0; }
  .check-item label { line-height: 1.3; }

  .check-item-inline {
    display: flex; align-items: center; gap: 4px;
    font-size: 10.5px; margin-bottom: 3px;
  }
  .check-item-inline input[type="checkbox"] { width: 12px; height: 12px; flex-shrink: 0; }

  .underline-field {
    border: none; border-bottom: 1px solid #555;
    background: transparent; font-size: 10.5px; width: 100%; margin-bottom: 3px;
  }
  .small-underline {
    border: none; border-bottom: 1px solid #555;
    background: transparent; font-size: 10.5px; width: 120px;
  }

  .indent { margin-left: 14px; }
  .italic-note { font-style: italic; font-size: 9.5px; color: #333; }

  .bold-item { font-weight: bold; font-size: 10.5px; margin-bottom: 3px; }

  .yes-no-row {
    display: flex; align-items: center; gap: 8px; margin: 4px 0;
  }

  .spacer { height: 6px; }

  /* Footer */
  .footer {
    text-align: center;
    font-size: 9px;
    color: #333;
    margin-top: 6px;
    padding-top: 4px;
  }
  .page-num { font-weight: bold; margin-bottom: 2px; font-size: 10px; }


  /*==========================Page 2==========================*/

  .page_2 {
    background: white;
    width: 750px;
    padding: 18px 22px 10px;
    border: 2px solid black;
  }

  .section-header {
    background: #8eaac2;
    border-top: 2px solid black;
    border-bottom: 2px solid black;
    color: white;
    font-weight: bold;
    font-size: 8.5px;
    padding: 2px 5px;
    letter-spacing: 0.3px;
  }

  /* ===== SECTION VIII ===== */
  .section-viii {
    border: 2px solid black;
    margin-bottom: 6px;
  }

  .viii-grid {
    display: grid;
    grid-template-columns: 130px 260px 1fr;
    padding: 4px 4px 0;
    gap: 0;
  }

  .viii-col-target {
    padding: 0 5px 4px 0;
    border-right: 1px solid #aab;
  }

  .viii-col-sub {
    padding: 0 5px 4px 5px;
    border-right: 1px solid #aab;
  }

  .viii-col-disability {
    padding: 0 0 4px 5px;
  }

  .col-label {
    font-weight: bold;
    font-size: 8.5px;
    margin-bottom: 3px;
    text-decoration: underline;
  }

  .checkbox-row {
    display: flex;
    align-items: center;
    gap: 3px;
    margin-bottom: 2px;
    font-size: 8.5px;
  }

  .checkbox-row input[type="checkbox"] {
    width: 9px;
    height: 9px;
    margin: 0;
    flex-shrink: 0;
    cursor: pointer;
  }

  .target-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1px 4px;
    margin-bottom: 3px;
  }

  .disability-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1px 4px;
  }

  .indent-row {
    margin-left: 14px;
  }

  .italic-note {
    font-style: italic;
  }

  .sub-extra {
    margin-top: 4px;
  }

  .checkbox-row-mt {
    margin-top: 2px;
  }

  .income-php-row {
    display: flex;
    align-items: center;
    gap: 3px;
    margin-left: 14px;
    font-size: 8px;
    margin-bottom: 3px;
  }

  .others-row {
    display: flex;
    align-items: center;
    gap: 3px;
    font-size: 8.5px;
    margin-bottom: 2px;
  }

  /* ── Functional input replacing decorative underlines ── */
  input.line-input {
    border: none;
    border-bottom: 1px solid black;
    outline: none;
    background: transparent;
    font-family: Arial, sans-serif;
    font-size: 8px;
    padding: 0 1px;
    height: 10px;
    flex: 1;
    min-width: 0;
    color: #000;
  }
  input.line-input:focus {
    background: #f0f4ff;
  }

  /* fixed-width variants */
  input.line-input-license {
    border: none;
    border-bottom: 1px solid black;
    outline: none;
    background: transparent;
    font-family: Arial, sans-serif;
    font-size: 8px;
    padding: 0 1px;
    height: 10px;
    width: 70px;
    color: #000;
  }
  input.line-input-license:focus { background: #f0f4ff; }

  input.line-input-ref {
    display: block;
    border: none;
    border-bottom: 1px solid black;
    outline: none;
    background: transparent;
    font-family: Arial, sans-serif;
    font-size: 8px;
    padding: 0 1px;
    height: 12px;
    width: 100%;
    margin-bottom: 3px;
    color: #000;
  }
  input.line-input-ref:focus { background: #f0f4ff; }

  /* editable text blocks */
  .editable-block {
    outline: none;
    min-height: 1em;
  }
  .editable-block:focus {
    background: #f0f4ff;
  }

  /* editable purpose cells */
  input.purpose-input {
    border: none;
    outline: none;
    background: transparent;
    font-family: Arial, sans-serif;
    font-size: 8.5px;
    width: 100%;
    height: 100%;
    padding: 1px 2px;
    color: #000;
  }
  input.purpose-input:focus { background: #f0f4ff; }

  /* Source of Income */
  .source-section {
    margin-top: 5px;
  }

  .source-header-grid {
    display: grid;
    grid-template-columns: 1fr 60px;
  }

  .source-label {
    font-weight: bold;
    font-size: 8.5px;
    text-decoration: underline;
    margin-bottom: 2px;
  }

  .amount-header {
    font-weight: bold;
    font-size: 8.5px;
    text-decoration: underline;
    margin-bottom: 2px;
  }

  .source-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 2px;
    font-size: 8px;
  }

  .source-row-left {
    display: flex;
    align-items: center;
    gap: 3px;
    flex: 1;
  }

  .source-amount {
    display: flex;
    align-items: center;
    gap: 3px;
    min-width: 90px;
    font-size: 8px;
  }

  .total-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 2px;
    font-size: 8px;
    font-weight: bold;
    border-top: 1px solid black;
    padding-top: 2px;
  }

  /* ===== SECTIONS IX & X ===== */
  .section-ix {
    border: 2px solid black;
    margin-bottom: 6px;
  }

  .ix-body {
    padding: 6px 8px;
    font-size: 8.5px;
    line-height: 1.5;
    min-height: 50px;
  }

  .section-x {
    border: 2px solid black;
    margin-bottom: 6px;
  }

  .x-body {
    padding: 6px 8px;
    font-size: 8.5px;
    line-height: 1.5;
    min-height: 60px;
  }

  /* ===== ASSISTANCE SECTION ===== */
  .assistance-wrap {
    border: 2px solid black;
    margin-bottom: 0;
  }

  .assistance-header-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr 85px;
  }

  .assistance-header {
    background: #8eaac2;
    border-top: 2px solid black;
    border-bottom: 2px solid black;
    color: white;
    font-weight: bold;
    font-size: 8.5px;
    padding: 2px 5px;
    text-align: center;
    border-right: 1px solid black;
  }
  .assistance-header:last-child { border-right: none; }

  .assistance-body-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1fr 85px;
    min-height: 70px;
  }

  .assist-cell {
    padding: 4px 5px;
    
  }
  .assist-cell:last-child { border-right: none; }

  .financial-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1px 2px;
  }

  .referral-lines {
    padding: 2px 4px;
    font-size: 8px;
  }

  /* ===== PURPOSE OF ASSISTANCE TABLE ===== */
  .purpose-wrap {
    border: 1px solid black;
    border-top: none;
    margin-bottom: 6px;
  }

  .purpose-header-row {
    display: grid;
    grid-template-columns: 20px 1fr 120px 80px;
    background: #4a7a9b;
    color: white;
  }

  .purpose-data-row {
    display: grid;
    grid-template-columns: 20px 1fr 120px 80px;
    border-top: 1px solid black;
    min-height: 16px;
  }

  .purpose-cell {
    padding: 2px 4px;
    font-size: 8.5px;
    border-right: 1px solid black;
  }
  .purpose-cell:last-child { border-right: none; }

  .purpose-cell-num {
    padding: 2px 3px;
    font-size: 8.5px;
    border-right: 1px solid black;
    text-align: center;
  }

  .purpose-cell-label {
    padding: 2px 4px;
    font-size: 8.5px;
    border-right: 1px solid black;
    text-align: center;
    font-weight: bold;
  }

  .purpose-cell-amount {
    padding: 2px 4px;
    font-size: 8.5px;
    border-right: 1px solid black;
    text-align: center;
    font-weight: bold;
  }

  .purpose-cell-fund {
    padding: 2px 4px;
    font-size: 8.5px;
    font-weight: bold;
    text-align: center;
  }

  .text-center { text-align: center; }
  .text-right  { text-align: right; }
  .fw-bold     { font-weight: bold; }
  .border-r-black { border-right: 1px solid black; }
  .border-r-light { border-right: 1px solid #aab; }

  /* ===== SIGNATURE ===== */
  .sig-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 10px;
    margin-top: 8px;
    margin-bottom: 8px;
  }

  .sig-block { font-size: 8.5px; }

  .sig-label {
    font-weight: bold;
    margin-bottom: 20px;
  }

  .sig-line {
    border-top: 2px solid black;
    margin-bottom: 2px;
  }

  .sig-title { font-size: 8px; }

  .license-row {
    display: flex;
    align-items: center;
    gap: 3px;
    font-size: 8px;
    margin-top: 2px;
  }

  /* ===== FOOTER ===== */
  .page-number {
    font-weight: bold;
    font-size: 8px;
    text-align: center;
    margin-bottom: 3px;
  }

  .form-footer {
    text-align: center;
    font-size: 7.5px;
    color: #333;
    border-top: 2px solid black;
    padding-top: 4px;
    margin-top: 4px;
  }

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
    @page { size: A4; margin: 0; }
    body { padding: 10px; }
    .action-buttons { display: none !important; }
    .page { page-break-after: always; width: 210mm; margin: 0 auto; zoom: 0.90; }
    .page_2 { width: 210mm; margin: 0 auto; zoom: 0.90; }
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

<div class="page">

  <!-- HEADER -->
  <div class="header">
    <div class="header-logos">
      <div class="logo-dswd">
        <img src="../../assets/img/DSWD-Logo.png">
      </div>
      <!-- Seal 1 -->
      <div class="logo-circle">
        <img src="../../assets/img/AICS-Official-Logo.png">
      </div>
      <!-- Bagong Pilipinas -->
      <div class="logo-bagong">
        <img src="../../assets/img/Bagong_Pilipinas_logo.png">
      </div>
    </div>
  </div>

  <!-- TITLE -->
  <div class="title-bar">GENERAL INTAKE SHEET</div>

  <!-- TOP ROW -->
  <div class="top-row">
    <!-- Col 1: AICS / AKAP / Others -->
    <div class="top-cell">
      <label><input type="checkbox" <?= checked_if($intake['aics'] ?? 0) ?>> AICS</label>
      <label><input type="checkbox" <?= checked_if($intake['akap'] ?? 0) ?>> AKAP</label>
      <label><input type="checkbox" <?= checked_if(!empty($intake['others_program'])) ?>> Others: <input type="text" style="width:60px; border:none; border-bottom:1px solid #555; background:transparent;" value="<?= val($intake['others_program'] ?? '') ?>"></label>
    </div>
    <!-- Col 2: New / Returning -->
    <div class="top-cell">
      <label><input type="radio" name="status" <?= checked_if(($intake['visit_type'] ?? '') === 'New') ?>> New</label>
      <label><input type="radio" name="status" <?= checked_if(($intake['visit_type'] ?? '') === 'Returning') ?>> Returning</label>
    </div>
    <!-- Col 3: Onsite / Malasakit / Offsite -->
    <div class="top-cell">
      <label><input type="checkbox" <?= checked_if($intake['onsite'] ?? 0) ?>> Onsite</label>
      <label><input type="checkbox" <?= checked_if($intake['malasakit_center'] ?? 0) ?>> Malasakit Center</label>
      <label><input type="checkbox" <?= checked_if($intake['offsite'] ?? 0) ?>> Offsite</label>
    </div>
    <!-- Col 4: Walk-in / Referral / Date -->
    <div class="top-cell last_top_cell_box">
      <label><input type="radio" name="visit" <?= checked_if(($intake['client_source'] ?? '') === 'Walk-in') ?>> Walk-in</label>
      <label><input type="radio" name="visit" <?= checked_if(($intake['client_source'] ?? '') === 'Referral') ?>> Referral</label>
      <div style="margin-top:4px; font-size:10.5px;">
        <span>Date</span>
        <div style="display:flex; align-items:flex-end; gap:2px; margin-top:2px;">
          <div style="display:flex; flex-direction:column; align-items:center;">
            <input type="text" style="width:32px; border:none; border-bottom:1px solid #555; background:transparent; text-align:center; font-size:10.5px;" value="<?= val($mm) ?>">
            <span style="font-size:8px; color:#555;">MM</span>
          </div>
          <div style="display:flex; flex-direction:column; align-items:center;">
            <input type="text" style="width:32px; border:none; border-bottom:1px solid #555; background:transparent; text-align:center; font-size:10.5px;" value="<?= val($dd) ?>">
            <span style="font-size:8px; color:#555;">DD</span>
          </div>
          <div style="display:flex; flex-direction:column; align-items:center;">
            <input type="text" style="width:36px; border:none; border-bottom:1px solid #555; background:transparent; text-align:center; font-size:10.5px;" value="<?= val($yy) ?>">
            <span style="font-size:8px; color:#555;">YYYY</span>
          </div>
        </div>
      </div>
    </div>
  </div>

  <hr style="border:1px solid black; margin-bottom: 5px;">

  <!-- CLIENT NAME -->
  <div class="section-label">CLIENT'S NAME</div>
  <div class="name-row">
    <div class="name-field">
      <input type="text" value="<?= val($client['last_name'] ?? '') ?>">
      <div class="field-label">Last Name</div>
    </div>
    <div class="name-field">
      <input type="text" value="<?= val($client['first_name'] ?? '') ?>">
      <div class="field-label">First Name</div>
    </div>
    <div class="name-field">
      <input type="text" value="<?= val($client['middle_name'] ?? '') ?>">
      <div class="field-label">Middle Name</div>
    </div>
    <div class="name-field">
      <input type="text" value="<?= val($client['ext'] ?? '') ?>">
      <div class="field-label">Ext. (Sr,Jr,I,II)</div>
    </div>
  </div>

  <!-- BENEFICIARY NAME -->
  <div class="beneficiary-row">
    <span class="section-label">BENEFICIARY'S NAME</span>
    <div class="same-as">
      <input type="checkbox"> SAME AS ABOVE
    </div>
  </div>
  <div class="name-row">
    <div class="name-field">
      <input type="text" value="<?= val($beneficiary['last_name'] ?? '') ?>">
      <div class="field-label">Last Name</div>
    </div>
    <div class="name-field">
      <input type="text" value="<?= val($beneficiary['first_name'] ?? '') ?>">
      <div class="field-label">First Name</div>
    </div>
    <div class="name-field">
      <input type="text" value="<?= val($beneficiary['middle_name'] ?? '') ?>">
      <div class="field-label">Middle Name</div>
    </div>
    <div class="name-field">
      <input type="text" value="<?= val($beneficiary['ext'] ?? '') ?>">
      <div class="field-label">Ext. (Sr,Jr,I,II)</div>
    </div>
  </div>
  <hr style="border:1px solid black; margin: 10px 0 5px 0;">
  <!-- PURPOSE -->
  <div class="inline-field">
    <span>PURPOSE OF ASSISTANCE :</span>
    <input type="text" value="<?= val($intake['purpose_of_assistance'] ?? '') ?>">
  </div>

  <!-- DIAGNOSIS -->
  <div class="inline-field">
    <span>DIAGNOSIS/CAUSE OF DEATH <em>(if funeral)</em> :</span>
    <input type="text" value="<?= val($intake['diagnosis_or_cause_of_death'] ?? '') ?>">
  </div>

  <!-- MODE OF ASSISTANCE -->
  <?php $mode = $intake['mode_of_assistance'] ?? ''; ?>
  <div class="mode-row">
    <span>MODE OF ASSISTANCE :</span>
    <div class="mode-option"><input type="checkbox" <?= checked_if(strpos($mode,'Outright Cash') !== false) ?>> Outright Cash</div>
    <div class="mode-option"><input type="checkbox" <?= checked_if(strpos($mode,'Guarantee Letter') !== false) ?>> Guarantee Letter</div>
    <div class="mode-option"><input type="checkbox" <?= checked_if(strpos($mode,'Material Assistance') !== false) ?>> Material Assistance</div>
    <div class="mode-option"><input type="checkbox" <?= checked_if(strpos($mode,'Psychosocial Support') !== false) ?>> Psychosocial Support</div>
    <div class="mode-option"><input type="checkbox" <?= checked_if(strpos($mode,'Referral Service') !== false) ?>> Referral Service</div>
  </div>

  <!-- AMOUNT -->
  <div class="amount-row">
    <span>AMOUNT NEEDED :</span>
    <span>PhP</span>
    <input type="text" value="<?= val($intake['amount_needed'] ?? '') ?>" style="width:80px;">
  </div>

  <!-- TWO COLUMN SECTION -->
  <div class="two-col">
    <!-- LEFT COLUMN -->
    <div class="col-left">
      <div class="section-header">I. INCOME AND FINANCIAL RESOURCES</div>

      <div class="bold-item">Occupation/s of family member</div>
      <div class="check-item-inline">
        <input type="checkbox" <?= checked_if(!empty($intake['income_employed'])) ?>><label>Employed</label>
      </div>
      <div class="indent italic-note">(indicate number of members working)</div>
      <div class="indent"><input type="text" class="underline-field" value="<?= val($intake['income_employed'] ?? '') ?>"></div>

      <div class="check-item-inline">
        <input type="checkbox" <?= checked_if(!empty($intake['income_seasonal'])) ?>><label>Seasonal Employee</label>
      </div>
      <div class="indent italic-note">(indicate number of members working)</div>
      <div class="indent"><input type="text" class="underline-field" value="<?= val($intake['income_seasonal'] ?? '') ?>"></div>

      <div class="spacer"></div>
      <div class="check-item-inline">
        <input type="checkbox" <?= checked_if(!empty($intake['combined_family_income'])) ?>><label style="font-weight:bold;">Combined family income</label>
      </div>
      <input type="text" class="underline-field" style="margin-top:2px;" value="<?= val($intake['combined_family_income'] ?? '') ?>">

      <div class="spacer"></div>
      <div style="margin-left:10px; display:flex; align-items:center; gap:4px; margin-bottom:3px; font-size:10.5px;">
        <label>Insurance coverage</label>
        <input type="text" style="flex:1; border:none; border-bottom:1px solid #555; background:transparent; font-size:10.5px;" value="<?= val($intake['insurance'] ?? '') ?>">
      </div>
      <div style="margin-left:10px; display:flex; align-items:center; gap:4px; margin-bottom:3px; font-size:10.5px;">
        <label>Savings</label>
        <input type="text" style="flex:1; border:none; border-bottom:1px solid #555; background:transparent; font-size:10.5px;" value="<?= val($intake['savings'] ?? '') ?>">
      </div>

      <div class="sub-section-header">II. BUDGET AND EXPENSES</div>

      <div class="bold-item">Monthly expenses of the family</div>
      <div class="italic-note">(Utility bills, Maintenance and Medication,<br>Mortgage/Rent, Debt, and Others)</div>
      <input type="text" class="underline-field">
      <div class="check-item-inline" style="margin-top:4px;">
        <input type="checkbox"><label>Availability of emergency fund</label>
      </div>

      <div class="sub-section-header">III. SEVERITY OF THE CRISIS</div>

      <div class="bold-item">How long does the patient suffer from the disease?</div>
      <div class="check-item"><input type="checkbox"><label>Recently diagnosed (3mos &amp; below)</label></div>
      <div class="check-item"><input type="checkbox"><label>3 months to a year</label></div>
      <div class="check-item"><input type="checkbox"><label>chronic or lifelong</label></div>
      <div class="check-item"><input type="checkbox"><label>not applicable</label></div>

      <div class="spacer"></div>
      <div class="bold-item">In the past three (3) months, did the family experience at least one crisis?</div>
      <div class="yes-no-row">
        <div class="check-item-inline"><input type="checkbox"><label>YES</label></div>
        <div class="check-item-inline"><input type="checkbox"><label>NO</label></div>
      </div>

      <div class="spacer"></div>
      <div class="bold-item">If yes, which among the following crises did the family experience in the past three (3) months (check all that apply):</div>
      <div class="check-item"><input type="checkbox"><label>Hospitalization</label></div>
      <div class="check-item"><input type="checkbox"><label>Death of a family member</label></div>
      <div class="check-item"><input type="checkbox"><label>Catastrophic Event (fire, earthquake, flooding, etc.)</label></div>
      <div class="check-item"><input type="checkbox"><label>Disablement</label></div>
      <div class="check-item"><input type="checkbox"><label>Loss of Livelihood</label></div>
      <div class="check-item">
        <input type="checkbox"><label>Others, specify <input type="text" class="small-underline"></label>
      </div>
    </div>

    <!-- RIGHT COLUMN -->
    <div class="col-right">
      <div class="section-header">IV. AVAILABILITY OF SUPPORT SYSTEMS</div>

      <div class="check-item"><input type="checkbox"><label>Family</label></div>
      <div class="check-item"><input type="checkbox"><label>Relatives</label></div>
      <div class="check-item"><input type="checkbox"><label>Friend/s</label></div>
      <div class="check-item"><input type="checkbox"><label>Employer</label></div>
      <div class="check-item"><input type="checkbox"><label>Church/Community Organization</label></div>

      <div class="sub-section-header">V. EXTERNAL RESOURCES TAPPED BY THE FAMILY</div>

      <div class="check-item"><input type="checkbox"><label>Philhealth</label></div>
      <div class="check-item"><input type="checkbox"><label>Health Card</label></div>
      <div class="spacer"></div>
      <div class="check-item"><input type="checkbox"><label>Guarantee Letter from other agencies</label></div>
      <div class="check-item">
        <input type="checkbox"><label>MSS Discount <input type="text" class="small-underline"></label>
      </div>
      <div class="check-item"><input type="checkbox"><label>Senior Citizen Discount</label></div>
      <div class="check-item">
        <input type="checkbox"><label>PWD Discount <input type="text" class="small-underline"></label>
      </div>
      <div class="check-item">
        <input type="checkbox"><label>Others, specify <input type="text" class="small-underline"></label>
      </div>
      <div class="check-item"><input type="checkbox"><label>Not applicable</label></div>

      <div class="sub-section-header">VI. SELF HELP AND CLIENT EFFORTS</div>

      <div class="check-item">
        <input type="checkbox">
        <label>Successfully sought employment opportunities or explored additional income sources</label>
      </div>
      <div class="spacer"></div>
      <div class="check-item">
        <input type="checkbox">
        <label>Successfully reached out to relevant organizations</label>
      </div>

      <div class="sub-section-header">VII. VULNERABILITY AND RISK FACTORS</div>

      <div class="check-item">
        <input type="checkbox">
        <label>There are elderly/ Child in need/ PWD/ Pregnant in the household</label>
      </div>
      <div class="spacer"></div>
      <div class="check-item">
        <input type="checkbox">
        <label>A member is physically or mentally incapacitated to work</label>
      </div>
      <div class="spacer"></div>
      <div class="check-item">
        <input type="checkbox">
        <label>Inability to secure stable employment</label>
      </div>
    </div>
  </div>

  <!-- FOOTER -->
  <div class="footer">
    <div class="page-num">PAGE 1 of 2</div>
    <hr style="border:1px solid black; margin-bottom:5px;">
    <div>DSWD Field Office 1, Quezon Avenue, City of San Fernando, La Union, Philippines 2500</div>
    <div>Website: fo1.dswd.gov.ph &nbsp; Tel Nos.: (072)607-8000 &nbsp; Telefax: (072)888-2184</div>
  </div>

</div>

<!--===============Page 2===============-->
<div class="page_2">

  <!-- SECTION VIII -->
  <div class="section-viii">
    <div class="section-header">VIII. CLIENT SECTOR</div>
    <div class="viii-grid">

      <!-- Target Sector -->
      <div class="viii-col-target">
        <div class="col-label">Target Sector:</div>
        <div class="target-grid">
          <div class="checkbox-row"><input type="checkbox" <?= chk_in('FHONA', $sectors) ?>> <span>FHONA</span></div>
          <div class="checkbox-row"><input type="checkbox" <?= chk_in('SC', $sectors) ?>> <span>SC</span></div>
          <div class="checkbox-row"><input type="checkbox" <?= chk_in('WEDC', $sectors) ?>> <span>WEDC</span></div>
          <div class="checkbox-row"><input type="checkbox" <?= chk_in('YNSP', $sectors) ?>> <span>YNSP</span></div>
          <div class="checkbox-row"><input type="checkbox" <?= chk_in('PWD', $sectors) ?>> <span>PWD</span></div>
          <div class="checkbox-row"><input type="checkbox" <?= chk_in('PLHIV', $sectors) ?>> <span>PLHIV</span></div>
          <div class="checkbox-row"><input type="checkbox" <?= chk_in('CNSP', $sectors) ?>> <span>CNSP</span></div>
        </div>
      </div>

      <!-- Specify Sub-Category + Source of Income -->
      <div class="viii-col-sub">
        <div class="col-label">Specify Sub-Category:</div>
        <div class="checkbox-row"><input type="checkbox" <?= chk_in('Solo Parent', $subcategories) ?>> <span>Solo Parent</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= chk_in('Indigenous People', $subcategories) ?>> <span>Indigenous People</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= chk_in('Street Dwellers', $subcategories) ?>> <span>Street Dwellers</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= chk_in('KIA/WIA', $subcategories) ?>> <span>KIA/WIA</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= chk_in('4Ps Beneficiary', $subcategories) ?>> <span>4PS Beneficiary</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= chk_in('Stateless Person', $subcategories) ?>> <span>Stateless Person</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= chk_in('Asylum Seekers', $subcategories) ?>> <span>Asylum Seekers</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= chk_in('Refugees', $subcategories) ?>> <span>Refugees</span></div>

        <div class="sub-extra">
          <div class="checkbox-row"><input type="checkbox" <?= chk_in('Recovering PWUD', $subcategories) ?>> <span>Recovering Person Who Used Drugs</span></div>
          <div class="checkbox-row checkbox-row-mt"><input type="checkbox"> <span>Minimum Wage Earner</span></div>
          <div class="checkbox-row indent-row"><input type="checkbox"> <span>Below Minimum Wage Earner <span class="italic-note">(specify approximate monthly income)</span></span></div>
          <div class="income-php-row">Php <input type="text" class="line-input" value="<?= val($intake['total_income_6months'] ?? '') ?>"></div>
          <div class="checkbox-row"><input type="checkbox"> <span>No Regular Income</span></div>
          <div class="others-row"><input type="checkbox"> <span>Others:</span><input type="text" class="line-input" aria-label="Other sub-category"></div>
        </div>

        <div class="source-section">
          <div class="source-header-grid">
            <div class="source-label">Source of Income:</div>
            <div class="amount-header">Amount:</div>
          </div>
          <div class="source-row">
            <div class="source-row-left"><input type="checkbox"> Salaries/Wages from Employment</div>
            <div class="source-amount">Php <input type="text" class="line-input" aria-label="Salaries amount"></div>
          </div>
          <div class="source-row">
            <div class="source-row-left"><input type="checkbox"> Entrepreneurial income/profits</div>
            <div class="source-amount">Php <input type="text" class="line-input" aria-label="Entrepreneurial income amount"></div>
          </div>
          <div class="source-row">
            <div class="source-row-left"><input type="checkbox"> Cash assistance from domestic source</div>
            <div class="source-amount">Php <input type="text" class="line-input" aria-label="Domestic cash assistance amount"></div>
          </div>
          <div class="source-row">
            <div class="source-row-left"><input type="checkbox"> Cash assistance from abroad</div>
            <div class="source-amount">Php <input type="text" class="line-input" aria-label="Foreign cash assistance amount"></div>
          </div>
          <div class="source-row">
            <div class="source-row-left"><input type="checkbox"> Transfers from the government (e.g. 4Ps)</div>
            <div class="source-amount">Php <input type="text" class="line-input" aria-label="Government transfers amount"></div>
          </div>
          <div class="source-row">
            <div class="source-row-left"><input type="checkbox"> Pension</div>
            <div class="source-amount">Php <input type="text" class="line-input" aria-label="Pension amount"></div>
          </div>
          <div class="source-row">
            <div class="source-row-left"><input type="checkbox"> Other income</div>
            <div class="source-amount">Php <input type="text" class="line-input" aria-label="Other income amount"></div>
          </div>
          <div class="total-row">
            <span>Total income in the past 6 months</span>
            <div class="source-amount">Php <input type="text" class="line-input" aria-label="Total income past 6 months"></div>
          </div>
        </div>
      </div>

      <!-- Type of Disability -->
      <div class="viii-col-disability">
        <div class="col-label">Type of Disability:</div>
        <div class="disability-grid">
          <div class="checkbox-row"><input type="checkbox"> <span>Speech Impairment</span></div>
          <div class="checkbox-row"><input type="checkbox"> <span>Mental Disability</span></div>
          <div class="checkbox-row"><input type="checkbox"> <span>Learning Disability</span></div>
          <div class="checkbox-row"><input type="checkbox"> <span>Visual Disability</span></div>
          <div class="checkbox-row"><input type="checkbox"> <span>Psychosocial Disability</span></div>
          <div class="checkbox-row"><input type="checkbox"> <span>Intellectual Disability</span></div>
          <div class="checkbox-row"><input type="checkbox"> <span>Deaf/Hard-of-Hearing</span></div>
          <div class="checkbox-row"><input type="checkbox"> <span>Physical Disability</span></div>
          <div class="checkbox-row"><input type="checkbox"> <span>Cancer</span></div>
          <div class="checkbox-row"><input type="checkbox"> <span>Rare Disease</span></div>
        </div>
      </div>

    </div>
  </div>

  <!-- SECTION IX -->
  <div class="section-ix">
    <div class="section-header">IX. PROBLEM PRESENTED</div>
    <div class="ix-body">
      <p contenteditable="true" class="editable-block"><?= val($intake['problem_presented'] ?? 'Herein client was referred by the office to seek financial assistance to defray his/her basic necessities as disclosed that they are unable to find stable source of income.') ?></p>
    </div>
  </div>

  <!-- SECTION X -->
  <div class="section-x">
    <div class="section-header">X. SOCIAL WORKER'S ASSESSMENT</div>
    <div class="x-body">
      <p contenteditable="true" class="editable-block"><?= val($intake['social_worker_assessment'] ?? 'Client belongs to one of the marginalized sector in the community. They derived basic needs through a hand-to-mouth basis in which client disclosed difficulty in coping up with their current situation as they have already exhausted most of their internal and external resources. In view hereof, client is recommended to avail financial assistance.') ?></p>
    </div>
  </div>

  <!-- ASSISTANCE SECTION -->
  <div class="assistance-wrap">
    <div class="assistance-header-row">
      <div class="assistance-header">FINANCIAL ASSISTANCE</div>
      <div class="assistance-header">MATERIAL ASSISTANCE</div>
      <div class="assistance-header">PSYCHOSOCIAL SUPPORT</div>
      <div class="assistance-header">REFERRAL:</div>
    </div>
    <div class="assistance-body-row">
      <div class="assist-cell">
        <div class="financial-grid">
          <div class="checkbox-row"><input type="checkbox" <?= checked_if($intake['medical'] ?? 0) ?>> <span>Medical</span></div>
          <div class="checkbox-row"><input type="checkbox" <?= checked_if($intake['food_assistance'] ?? 0) ?>> <span>Food Assistance</span></div>
          <div class="checkbox-row"><input type="checkbox" <?= checked_if($intake['funeral'] ?? 0) ?>> <span>Funeral</span></div>
          <div class="checkbox-row"><input type="checkbox" <?= checked_if($intake['cash_relief'] ?? 0) ?>> <span>Cash Relief Assistance</span></div>
        </div>
        <div class="checkbox-row checkbox-row-mt"><input type="checkbox" <?= checked_if($intake['transportation'] ?? 0) ?>> <span>Transportation</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= checked_if($intake['educational'] ?? 0) ?>> <span>Educational</span></div>
      </div>
      <div class="assist-cell">
        <div class="checkbox-row"><input type="checkbox" <?= checked_if($intake['family_food_packs'] ?? 0) ?>> <span>Family Food Packs</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= checked_if($intake['other_food_items'] ?? 0) ?>> <span>Other Food Items</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= checked_if($intake['hygiene_sleeping_kits'] ?? 0) ?>> <span>Hygiene &amp; Sleeping Kits</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= checked_if($intake['assistive_devices'] ?? 0) ?>> <span>Assistive Devices &amp; Technologies</span></div>
        <div class="checkbox-row"><input type="checkbox" <?= checked_if($intake['rice'] ?? 0) ?>> <span>Rice</span></div>
      </div>
      <div class="assist-cell">
        <div class="checkbox-row"><input type="checkbox"> <span>Psychosocial First Aid (PFA)</span></div>
        <div class="checkbox-row"><input type="checkbox"> <span>Social Work Counseling</span></div>
      </div>
      <div class="referral-lines">
        <input type="text" class="line-input-ref" aria-label="Referral 1">
        <input type="text" class="line-input-ref" aria-label="Referral 2">
        <input type="text" class="line-input-ref" aria-label="Referral 3">
        <input type="text" class="line-input-ref" aria-label="Referral 4">
      </div>
    </div>
  </div>

  <!-- Purpose of Assistance Table -->
  <div class="purpose-wrap">
    <div class="purpose-header-row">
      <div class="purpose-cell-num"></div>
      <div class="purpose-cell-label">Purpose of Assistance</div>
      <div class="purpose-cell-amount">Amount</div>
      <div class="purpose-cell-fund">Fund Source</div>
    </div>
    <div class="purpose-data-row">
      <div class="purpose-cell-num">1</div>
      <div class="purpose-cell fw-bold"><input type="text" class="purpose-input fw-bold" value="<?= val($intake['purpose_of_assistance'] ?? 'DAILY NEEDS') ?>"></div>
      <div class="purpose-cell text-right"><input type="text" class="purpose-input text-right" value="<?= val($intake['amount_needed'] ?? '') ?>"></div>
      <div class="purpose-cell text-center"><input type="text" class="purpose-input text-center" value="<?= date('Y') ?>"></div>
    </div>
    <div class="purpose-data-row">
      <div class="purpose-cell-num">2</div>
      <div class="purpose-cell border-r-light"><input type="text" class="purpose-input" aria-label="Purpose 2"></div>
      <div class="purpose-cell border-r-light"><input type="text" class="purpose-input text-right" aria-label="Amount 2"></div>
      <div class="purpose-cell" style="border-right:none;"><input type="text" class="purpose-input text-center" aria-label="Fund source 2"></div>
    </div>
    <div class="purpose-data-row">
      <div class="purpose-cell-num border-r-light">3</div>
      <div class="purpose-cell"><input type="text" class="purpose-input" aria-label="Purpose 3"></div>
      <div class="purpose-cell"><input type="text" class="purpose-input text-right" aria-label="Amount 3"></div>
      <div class="purpose-cell" style="border-right:none;"><input type="text" class="purpose-input text-center" aria-label="Fund source 3"></div>
    </div>
  </div>

  <!-- Signature Section -->
  <div class="sig-section">
    <div class="sig-block">
      <div class="sig-label">Interviewed by:</div>
      <div class="sig-line"></div>
      <div class="sig-title">Social Worker</div>
      <div class="sig-title"><em>(Signature over Printed Name)</em></div>
      <div class="license-row">License no.: <input type="text" class="line-input-license" aria-label="License number"></div>
    </div>
    <div class="sig-block">
      <div class="sig-label">Reviewed &amp; Approved by:</div>
      <div class="sig-line"></div>
      <div class="sig-title">Approving Authority &nbsp;<em>(Signature over</em></div>
    </div>
  </div>

  <!-- Page Number & Footer -->
  <div class="page-number">PAGE 2 of 2</div>
  <div class="form-footer">
    DSWD Field Office 1 |Quezon Avenue, City of San Fernando, La Union, Philippines 2500<br>
    Website: fo1.dswd.gov.ph &nbsp; Tel Nos.: (072)687-8000 &nbsp; Telefax: (072)888-2184
  </div>

</div>
</body>
</html>