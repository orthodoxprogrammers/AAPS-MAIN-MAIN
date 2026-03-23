<?php
session_start();
include '../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'MSWDO') {
    die("Access Denied");
}

/* FILTERS — now includes all new filter fields */
$search      = $_GET['search']      ?? '';
$barangay    = $_GET['barangay']    ?? '';
$sector      = $_GET['sector']      ?? [];
$income_from = ($_GET['income_from'] ?? '') !== '' ? (int)$_GET['income_from'] : '';
$income_to   = ($_GET['income_to']   ?? '') !== '' ? (int)$_GET['income_to']   : '';
$fourps      = $_GET['fourps']      ?? '';
$philhealth  = $_GET['philhealth']  ?? '';
$sex_filter  = $_GET['sex_filter']  ?? '';
$civil       = $_GET['civil']       ?? '';
$age_from    = ($_GET['age_from'] ?? '') !== '' ? (int)$_GET['age_from'] : '';
$age_to      = ($_GET['age_to']   ?? '') !== '' ? (int)$_GET['age_to']   : '';
$sort        = $_GET['sort']        ?? '';

$where  = ["b.status='active'"];
$params = [];
$types  = '';

if ($search !== '') {
    $where[]  = "(b.first_name LIKE ? OR b.middle_name LIKE ? OR b.last_name LIKE ? OR b.barangay LIKE ?)";
    $params   = array_merge($params, ["%$search%","%$search%","%$search%","%$search%"]);
    $types   .= "ssss";
}
if ($barangay !== '') { $where[] = "b.barangay=?"; $params[] = $barangay; $types .= "s"; }
if (!empty($sector)) {
    $ph = implode(',', array_fill(0, count($sector), '?'));
    $where[] = "(EXISTS(SELECT 1 FROM beneficiary_sectors s WHERE s.beneficiary_id=b.beneficiary_id AND s.sector_name IN ($ph)) OR EXISTS(SELECT 1 FROM beneficiary_subcategories sc WHERE sc.beneficiary_id=b.beneficiary_id AND sc.subcategory_name IN ($ph)))";
    foreach ($sector as $s) { $params[] = $s; $types .= "s"; }
    foreach ($sector as $s) { $params[] = $s; $types .= "s"; }
}
if ($income_from !== '' && $income_to !== '') { $where[] = "b.monthly_income BETWEEN ? AND ?"; $params[] = $income_from; $params[] = $income_to; $types .= "ii"; }
elseif ($income_from !== '') { $where[] = "b.monthly_income >= ?"; $params[] = $income_from; $types .= "i"; }
elseif ($income_to !== '')   { $where[] = "b.monthly_income <= ?"; $params[] = $income_to;   $types .= "i"; }
if ($fourps     !== '') { $where[] = "b.is_4ps=?";           $params[] = (int)$fourps;    $types .= "i"; }
if ($philhealth !== '') { $where[] = "b.philhealth_member=?"; $params[] = (int)$philhealth; $types .= "i"; }
if ($sex_filter !== '') { $where[] = "b.sex=?";              $params[] = $sex_filter;     $types .= "s"; }
if ($civil      !== '') { $where[] = "b.civil_status=?";     $params[] = $civil;          $types .= "s"; }
if ($age_from !== '' && $age_to !== '') { $where[] = "b.age BETWEEN ? AND ?"; $params[] = $age_from; $params[] = $age_to; $types .= "ii"; }
elseif ($age_from !== '') { $where[] = "b.age >= ?"; $params[] = $age_from; $types .= "i"; }
elseif ($age_to   !== '') { $where[] = "b.age <= ?"; $params[] = $age_to;   $types .= "i"; }

$orderMap = ['az'=>"b.last_name ASC",'za'=>"b.last_name DESC",'high_priority'=>"b.priority_score DESC",'low_priority'=>"b.priority_score ASC",'age_asc'=>"b.age ASC",'age_desc'=>"b.age DESC"];
$order = $orderMap[$sort] ?? "b.last_name ASC";

$whereSQL = "WHERE " . implode(" AND ", $where);

$query = "
    SELECT b.*,
        GROUP_CONCAT(DISTINCT bs.sector_name SEPARATOR ', ') AS sectors,
        GROUP_CONCAT(DISTINCT bc.subcategory_name SEPARATOR ', ') AS subcategories
    FROM beneficiaries b
    LEFT JOIN beneficiary_sectors bs ON b.beneficiary_id=bs.beneficiary_id
    LEFT JOIN beneficiary_subcategories bc ON b.beneficiary_id=bc.beneficiary_id
    $whereSQL
    GROUP BY b.beneficiary_id
    ORDER BY $order
";

$stmt = $conn->prepare($query);
if ($params) $stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();
$count = 1;
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Relief Distribution Sheet</title>
<link rel="stylesheet" href="../../css/bootstrap.min.css">
<link rel="stylesheet" href="../../css/bootstrap-icons-1.11.0/bootstrap-icons.css">
<style>
  * { margin:0; padding:0; box-sizing:border-box; }

  body {
    font-family: Arial, Helvetica, sans-serif;
    font-size: 10px;
    background: white;
    padding: 10px 16px;
  }

  /* ── ACTION BUTTONS ── */
  .controls {
    position: fixed;
    top: 12px;
    right: 16px;
    display: flex;
    gap: 6px;
    z-index: 999;
  }
  .controls .btn { font-size:11px; padding:4px 10px; }

  /* ── PAGE HEADER ── */
  .doc-header {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    margin-bottom: 4px;
  }

  .logo-placeholder {
    width: 70px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 7px;
    color: #aaa;
    text-align: center;
    flex-shrink: 0;
  }
  .logo-placeholder img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
  }

  .doc-title-block {
    flex: 1;
    text-align: center;
    line-height: 1.5;
  }
  .doc-title-block .agency { font-size: 10px; font-weight: bold; }
  .doc-title-block .sub    { font-size: 9px; }
  .doc-title-block .form-title { font-size: 13px; font-weight: 900; letter-spacing: 1px; margin-top: 4px; }

  .doc-ref-block {
    text-align: right;
    font-size: 7.5px;
    border: 1px solid #555;
    padding: 3px 6px;
    min-width: 110px;
    line-height: 1.6;
  }
  .doc-ref-block .ref-line { border-bottom: 1px solid #555; margin-top: 2px; height: 12px; }

  /* ── CONTROL NUMBER ── */
  .control-row {
    text-align: right;
    font-size: 9px;
    margin-bottom: 4px;
  }
  .control-row span { border-bottom: 1px solid #333; display: inline-block; min-width: 120px; }

  /* ── EVENT / DATE ROW ── */
  .event-row {
    display: flex;
    justify-content: space-between;
    font-size: 9px;
    margin-bottom: 4px;
    gap: 20px;
  }
  .event-row .event-field { flex: 1; }
  .event-row .date-field  { white-space: nowrap; }
  .event-row .underline   { border-bottom: 1px solid #333; display: inline-block; min-width: 200px; }
  .event-row .date-underline { border-bottom: 1px solid #333; display: inline-block; min-width: 100px; }

  /* ── TABLE ── */
  table {
    width: 100%;
    border-collapse: collapse;
    table-layout: fixed;
  }

  th, td {
    border: 1px solid #333;
    padding: 2px 3px;
    font-size: 8px;
    text-align: center;
    vertical-align: middle;
    word-wrap: break-word;
  }

  thead th { background: #fff; font-weight: bold; font-size: 7.5px; }
  td.left   { text-align: left; }

  /* Column widths */
  .col-num  { width: 22px; }
  .col-ln   { width: 6.5%; }
  .col-fn   { width: 6.5%; }
  .col-mn   { width: 5.5%; }
  .col-ext  { width: 2.8%; }
  .col-sex  { width: 1.8%; }
  .col-bd   { width: 5%; }
  .col-cs   { width: 4.5%; }
  .col-sec  { width: 6%; }
  .col-ip   { width: 4%; }
  .col-fni  { width: 2.8%; }
  .col-brgy { width: 5.5%; }
  .col-city { width: 5.5%; }
  .col-prov { width: 5%; }
  .col-sig  { width: 6%; }

  td[contenteditable="true"] { background: #fffdf2; cursor: text; }
  td[contenteditable="true"]:focus { outline: 1.5px solid #4CAF50; background: white; }

  tr.selected-row { background: #ffd6d6 !important; }

  /* ── FOOTER SIGNATURES ── */
  .sig-footer {
    margin-top: 18px;
    display: flex;
    justify-content: space-between;
    font-size: 9px;
  }
  .sig-block { width: 200px; }
  .sig-block .sig-caption { margin-bottom: 16px; }
  .sig-block .sig-line { border-bottom: 1px solid #333; padding-top: 2px; font-weight: bold; text-align: center; font-size: 9px; }
  .sig-block .sig-title { text-align: center; font-size: 8.5px; }

  /* ── PRINT ── */
  @media print {
    @page { size: landscape; margin: 15mm 18mm; }
    body { padding: 0; font-size: 9px; }
    .controls { display: none !important; }
    td[contenteditable="true"] { background: white !important; }
    tr.selected-row { background: white !important; }
    .sig-footer { page-break-inside: avoid; break-inside: avoid; margin-top: 24px; }
  }
</style>
</head>
<body>

<!-- ACTION BUTTONS -->
<div class="controls d-print-none">
  <button class="btn btn-success btn-sm" onclick="addRow()"><i class="bi bi-plus-circle"></i> Add Row</button>
  <button class="btn btn-danger btn-sm" onclick="removeRow()"><i class="bi bi-dash-circle"></i> Remove Row</button>
  <button class="btn btn-primary btn-sm" onclick="window.print()"><i class="bi bi-printer"></i> Print</button>
  <button class="btn btn-secondary btn-sm" onclick="window.close()"><i class="bi bi-x-circle"></i> Cancel</button>
</div>

<!-- DOCUMENT HEADER -->
<div class="doc-header">
  <div class="logo-placeholder"><img src="../../assets/img/DSWD_(3).png" alt="Logo"></div>

  <div class="doc-title-block">
    <div class="agency">DEPARTMENT OF SOCIAL WELFARE AND DEVELOPMENT</div>
    <div class="sub">Field Office I</div>
    <div class="sub">Quezon Avenue, City of San Fernando, La Union 2500</div>
    <div class="form-title">RELIEF DISTRIBUTION SHEET</div>
  </div>

  <div class="doc-ref-block">
    <div>F01-RRCS-001</div>
    <div>REV 01 / 01-08-2022</div>
    <div class="ref-line"></div>
  </div>
</div>

<!-- CONTROL NUMBER -->
<div class="control-row">
  <strong>Control Number:</strong> <span contenteditable="true">&nbsp;</span>
</div>

<!-- EVENT / DATE ROW -->
<div class="event-row">
  <div class="event-field">
    <strong>Name of Event / Nature of Augmentation:</strong>
    <span class="underline" contenteditable="true">&nbsp;</span>
  </div>
  <div class="date-field">
    <strong>Date of Distribution:</strong>
    <span class="date-underline" contenteditable="true">&nbsp;</span>
  </div>
</div>

<!-- MAIN TABLE -->
<table id="beneficiaryTable">
<thead>
  <tr>
    <th rowspan="3" class="col-num">#</th>
    <th colspan="4">NAME</th>
    <th colspan="2">SEX</th>
    <th rowspan="3" class="col-bd">BIRTHDAY<br>(mm/dd/yyyy)</th>
    <th rowspan="3" class="col-cs">CIVIL<br>STATUS<br><span style="font-weight:normal;font-size:6.5px;">(Single, Married,<br>Separated,<br>Widowed)</span></th>
    <th rowspan="3" class="col-sec">SECTORS<br><span style="font-weight:normal;font-size:6.5px;">(Child, Youth, Senior<br>Citizen, PWD,<br>Pregnant, Solo Parent,<br>4P's Member)</span></th>
    <th rowspan="3" class="col-ip">Member of<br>Indigenous<br>People<br>(specify)</th>
    <th colspan="6">QUANTITY AND KIND OF FOOD / NON-FOOD<br>ITEMS (FNI) RECEIVED</th>
    <th rowspan="3" class="col-brgy">BARANGAY</th>
    <th rowspan="3" class="col-city">CITY /<br>MUNICIPALITY</th>
    <th rowspan="3" class="col-prov">PROVINCE</th>
    <th rowspan="3" class="col-sig">SIGNATURE /<br>THUMBMARK</th>
  </tr>
  <tr>
    <th rowspan="2" class="col-ln">Last Name</th>
    <th rowspan="2" class="col-fn">First Name</th>
    <th rowspan="2" class="col-mn">Middle Name</th>
    <th rowspan="2" class="col-ext">Ext<br><span style="font-weight:normal;font-size:6px;">(Jr.,<br>Sr., III)</span></th>
    <th rowspan="2" class="col-sex">M</th>
    <th rowspan="2" class="col-sex">F</th>
    <th class="col-fni">FFP<br><span style="font-weight:normal;font-size:6px;">(Family<br>Food<br>Pack)</span></th>
    <th class="col-fni">HK<br><span style="font-weight:normal;font-size:6px;">(Hygiene<br>Kit)</span></th>
    <th class="col-fni">FK<br><span style="font-weight:normal;font-size:6px;">(Family<br>Kit)</span></th>
    <th class="col-fni">KK<br><span style="font-weight:normal;font-size:6px;">(Kitchen<br>Kit)</span></th>
    <th class="col-fni">SK<br><span style="font-weight:normal;font-size:6px;">(Sleeping<br>Kit)</span></th>
    <th class="col-fni">Others<br><span style="font-weight:normal;font-size:6px;">(Laminated Sacks,<br>Malongs, etc.)</span></th>
  </tr>
  <tr>
    <th></th><th></th><th></th><th></th><th></th><th></th>
  </tr>
</thead>
<tbody>
<?php while ($row = $result->fetch_assoc()):
    $sex = strtolower(trim($row['sex'] ?? ''));
    $isMale   = ($sex === 'm' || $sex === 'male');
    $isFemale = ($sex === 'f' || $sex === 'female');
    $birthdate = (!empty($row['birthdate']) && $row['birthdate'] !== '0000-00-00')
                 ? date('m/d/Y', strtotime($row['birthdate'])) : '';

    /* check if indigenous people in subcategories */
    $subs = array_map('trim', explode(',', $row['subcategories'] ?? ''));
    $isIndigenous = in_array('Indigenous People', $subs) ? '✔' : '';
?>
<tr>
  <td class="col-num"><?= $count++ ?></td>
  <td class="col-ln left" contenteditable="true"><?= htmlspecialchars($row['last_name'] ?? '') ?></td>
  <td class="col-fn left" contenteditable="true"><?= htmlspecialchars($row['first_name'] ?? '') ?></td>
  <td class="col-mn left" contenteditable="true"><?= htmlspecialchars($row['middle_name'] ?? '') ?></td>
  <td class="col-ext" contenteditable="true"><?= htmlspecialchars($row['ext'] ?? '') ?></td>
  <td class="col-sex" contenteditable="true"><?= $isMale ? '✔' : '' ?></td>
  <td class="col-sex" contenteditable="true"><?= $isFemale ? '✔' : '' ?></td>
  <td class="col-bd" contenteditable="true"><?= $birthdate ?></td>
  <td class="col-cs" contenteditable="true"><?= htmlspecialchars($row['civil_status'] ?? '') ?></td>
  <td class="col-sec" contenteditable="true"><?= htmlspecialchars($row['sectors'] ?? '') ?></td>
  <td class="col-ip" contenteditable="true"><?= $isIndigenous ?></td>
  <td class="col-fni" contenteditable="true"></td>
  <td class="col-fni" contenteditable="true"></td>
  <td class="col-fni" contenteditable="true"></td>
  <td class="col-fni" contenteditable="true"></td>
  <td class="col-fni" contenteditable="true"></td>
  <td class="col-fni" contenteditable="true"></td>
  <td class="col-brgy" contenteditable="true"><?= htmlspecialchars($row['barangay'] ?? '') ?></td>
  <td class="col-city" contenteditable="true"><?= htmlspecialchars($row['city'] ?? '') ?></td>
  <td class="col-prov" contenteditable="true"><?= htmlspecialchars($row['province'] ?? '') ?></td>
  <td class="col-sig" contenteditable="true"></td>
</tr>
<?php endwhile; ?>
</tbody>
</table>

<!-- SIGNATURE FOOTER -->
<div class="sig-footer">
  <div class="sig-block">
    <div class="sig-caption">Distributed by:</div>
    <div style="margin-top:8px;">
      <div class="sig-line" contenteditable="true">&nbsp;</div>
      <div class="sig-title" contenteditable="true">Title / Position</div>
    </div>
  </div>
  <div class="sig-block" style="text-align:right;">
    <div class="sig-caption">Requested by:</div>
    <div style="margin-top:8px;">
      <div class="sig-line" contenteditable="true">&nbsp;</div>
      <div class="sig-title" contenteditable="true">Title / Position</div>
    </div>
  </div>
</div>

<script>
let selectedRows = [];

function attachRowClick(row){
    row.addEventListener("click", function(e){
        if (e.ctrlKey || e.metaKey){
            row.classList.toggle("selected-row");
            if (row.classList.contains("selected-row")) selectedRows.push(row);
            else selectedRows = selectedRows.filter(r => r !== row);
        } else {
            document.querySelectorAll("#beneficiaryTable tbody tr").forEach(r => r.classList.remove("selected-row"));
            selectedRows = [];
            row.classList.add("selected-row");
            selectedRows.push(row);
        }
    });
}

function addRow(){
    const tbody = document.querySelector("#beneficiaryTable tbody");
    const tr = document.createElement("tr");
    const cols = 21;
    // first cell is row number
    for (let i = 0; i < cols; i++){
        const td = document.createElement("td");
        td.contentEditable = "true";
        td.innerHTML = "";
        tr.appendChild(td);
    }
    tbody.appendChild(tr);
    attachRowClick(tr);
    updateNumbers();
}

function removeRow(){
    if (selectedRows.length === 0){ alert("Select row(s) to remove (click to select, Ctrl+click for multiple)."); return; }
    selectedRows.forEach(r => r.remove());
    selectedRows = [];
    updateNumbers();
}

function updateNumbers(){
    document.querySelectorAll("#beneficiaryTable tbody tr").forEach((row, i) => {
        row.cells[0].innerText = i + 1;
    });
}

window.onload = function(){
    document.querySelectorAll("#beneficiaryTable tbody tr").forEach(row => attachRowClick(row));
};
</script>
</body>
</html>
