<?php
session_start();
include __DIR__ . '/../../config/db.php';

/* RBAC */
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'MSWDO') {
    header("Location: ../../login.php");
    exit();
}

if (!isset($_POST['beneficiary_id'])) die("Invalid request.");
$beneficiary_id = (int)$_POST['beneficiary_id'];

$conn->begin_transaction();

try {

/* =========================
   CLIENT INFORMATION
========================= */
$c_last         = trim($_POST['c_last'] ?? '');
$c_first        = trim($_POST['c_first'] ?? '');
$c_middle       = trim($_POST['c_middle'] ?? '');
$c_ext          = trim($_POST['c_ext'] ?? '');
$c_street       = trim($_POST['c_street'] ?? '');
$c_barangay     = trim($_POST['c_barangay'] ?? '');
$c_city         = trim($_POST['c_city'] ?? '');
$c_province     = trim($_POST['c_province'] ?? '');
$c_region       = trim($_POST['c_region'] ?? '');
$c_mobile       = trim($_POST['c_mobile'] ?? '');
$c_birthdate    = !empty($_POST['c_birthdate']) ? $_POST['c_birthdate'] : null;
$c_age          = isset($_POST['c_age']) && $_POST['c_age'] !== '' ? (int)$_POST['c_age'] : null;
$c_sex          = $_POST['c_sex'] ?? '';
$c_civil        = trim($_POST['c_civil'] ?? '');
$c_occupation   = trim($_POST['c_occupation'] ?? '');
$c_income       = isset($_POST['c_income']) && $_POST['c_income'] !== '' ? (float)$_POST['c_income'] : 0;
$c_relationship = trim($_POST['c_relationship'] ?? '');

/* get existing client_id */
$stmt = $conn->prepare("SELECT client_id FROM beneficiaries WHERE beneficiary_id=?");
$stmt->bind_param("i", $beneficiary_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
$stmt->close();
$client_id = $res['client_id'] ?? null;

if (!empty($c_last) && !empty($c_first)) {
    if ($client_id) {
        /* UPDATE existing client
           Types: s s s s  s s s s  s s  s  i  s  s  s  d  s  i
                  ln fn mn ext st br cy pr rg mb bd ag sx ci oc in rl id */
        $stmt = $conn->prepare("UPDATE clients SET
            last_name=?,first_name=?,middle_name=?,ext=?,
            street_address=?,barangay=?,city=?,province=?,region=?,
            mobile_number=?,birthdate=?,age=?,sex=?,civil_status=?,
            occupation=?,monthly_income=?,relationship_to_beneficiary=?
            WHERE client_id=?");
        $stmt->bind_param(
            "sssssssssssisssdsi",
            $c_last,$c_first,$c_middle,$c_ext,
            $c_street,$c_barangay,$c_city,$c_province,$c_region,
            $c_mobile,$c_birthdate,$c_age,$c_sex,$c_civil,
            $c_occupation,$c_income,$c_relationship,$client_id
        );
        $stmt->execute();
        $stmt->close();
    } else {
        /* INSERT new client
           Types: s s s s  s s s s  s s  s  i  s  s  s  d  s */
        $stmt = $conn->prepare("INSERT INTO clients(
            last_name,first_name,middle_name,ext,
            street_address,barangay,city,province,region,
            mobile_number,birthdate,age,sex,civil_status,
            occupation,monthly_income,relationship_to_beneficiary
        ) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?,?)");
        $stmt->bind_param(
            "sssssssssssisssds",
            $c_last,$c_first,$c_middle,$c_ext,
            $c_street,$c_barangay,$c_city,$c_province,$c_region,
            $c_mobile,$c_birthdate,$c_age,$c_sex,$c_civil,
            $c_occupation,$c_income,$c_relationship
        );
        $stmt->execute();
        $new_client_id = $stmt->insert_id;
        $stmt->close();

        /* link to beneficiary */
        $upd = $conn->prepare("UPDATE beneficiaries SET client_id=? WHERE beneficiary_id=?");
        $upd->bind_param("ii", $new_client_id, $beneficiary_id);
        $upd->execute();
        $upd->close();
    }
}

/* =========================
   BENEFICIARY UPDATE
========================= */
$b_last       = trim($_POST['b_last'] ?? '');
$b_first      = trim($_POST['b_first'] ?? '');
$b_middle     = trim($_POST['b_middle'] ?? '');
$b_ext        = trim($_POST['b_ext'] ?? '');
$b_street     = trim($_POST['b_street'] ?? '');
$b_barangay   = trim($_POST['b_barangay'] ?? '');
$b_city       = trim($_POST['b_city'] ?? '');
$b_province   = trim($_POST['b_province'] ?? '');
$b_region     = trim($_POST['b_region'] ?? '');
$b_mobile     = trim($_POST['b_mobile'] ?? '');
$b_birthdate  = !empty($_POST['b_birthdate']) ? $_POST['b_birthdate'] : null;
$b_age        = isset($_POST['b_age']) && $_POST['b_age'] !== '' ? (int)$_POST['b_age'] : null;
$b_sex        = $_POST['b_sex'] ?? '';
$b_civil      = trim($_POST['b_civil'] ?? '');
$b_occupation = trim($_POST['b_occupation'] ?? '');
$b_income     = isset($_POST['b_income']) && $_POST['b_income'] !== '' ? (float)$_POST['b_income'] : 0;
$b_is_4ps     = isset($_POST['b_is_4ps']) ? (int)$_POST['b_is_4ps'] : 0;
$b_philhealth = isset($_POST['b_philhealth']) ? (int)$_POST['b_philhealth'] : 0;

if (empty($b_last) || empty($b_first)) {
    throw new Exception("Beneficiary last name and first name are required.");
}

/* Types: s s s s  s s s s  s s  s  i  s  s  s  d  i  i  i
          ln fn mn ex st br cy pr rg mb bd ag sx ci oc in 4p ph id */
$stmt = $conn->prepare("UPDATE beneficiaries SET
    last_name=?,first_name=?,middle_name=?,ext=?,
    street_address=?,barangay=?,city=?,province=?,region=?,
    mobile_number=?,birthdate=?,age=?,sex=?,civil_status=?,
    occupation=?,monthly_income=?,is_4ps=?,philhealth_member=?
    WHERE beneficiary_id=?");
$stmt->bind_param(
    "ssssssssssssissdiii",
    $b_last,$b_first,$b_middle,$b_ext,
    $b_street,$b_barangay,$b_city,$b_province,$b_region,
    $b_mobile,$b_birthdate,$b_age,$b_sex,$b_civil,
    $b_occupation,$b_income,$b_is_4ps,$b_philhealth,$beneficiary_id
);
$stmt->execute();
$stmt->close();

/* =========================
   PRIORITY SCORE RECALCULATE
========================= */
$priority = 0;
if ($b_income == 0)             $priority += 4;
elseif ($b_income < 5000)       $priority += 3;
elseif ($b_income < 10400)      $priority += 2;
elseif ($b_income < 20000)      $priority += 1;
if ($b_age >= 60)               $priority += 2;

$subs_post = array_merge($_POST['subcategory'] ?? [], $_POST['tags'] ?? []);
foreach ($subs_post as $sub) {
    if ($sub == "Street Dwellers")  $priority = max($priority, $priority + 4);
    elseif ($sub == "Solo Parent")  $priority += 2;
    elseif ($sub == "Indigenous People") $priority += 2;
    elseif ($sub == "4Ps Beneficiary")   $priority += 1;
    elseif ($sub == "Recovering PWUD")   $priority += 2;
}

$stmt = $conn->prepare("UPDATE beneficiaries SET priority_score=? WHERE beneficiary_id=?");
$stmt->bind_param("ii", $priority, $beneficiary_id);
$stmt->execute();
$stmt->close();

/* =========================
   FAMILY COMPOSITION
========================= */
$del = $conn->prepare("DELETE FROM family_composition WHERE beneficiary_id=?");
$del->bind_param("i", $beneficiary_id);
$del->execute();
$del->close();

if (!empty($_POST['fam_name'])) {
    $stmt = $conn->prepare("INSERT INTO family_composition(beneficiary_id,full_name,relationship_to_beneficiary,age,occupation,monthly_income) VALUES (?,?,?,?,?,?)");
    foreach ($_POST['fam_name'] as $i => $name) {
        $name = trim($name);
        if ($name === '') continue;
        $relation   = $_POST['fam_relation'][$i] ?? '';
        $age        = (int)($_POST['fam_age'][$i] ?? 0);
        $occupation = $_POST['fam_occupation'][$i] ?? '';
        $income     = (float)($_POST['fam_income'][$i] ?? 0);
        $stmt->bind_param("issisd", $beneficiary_id, $name, $relation, $age, $occupation, $income);
        $stmt->execute();
    }
    $stmt->close();
}

/* =========================
   DSWD ASSISTANCE
========================= */
$del = $conn->prepare("DELETE FROM dswd_assistance WHERE beneficiary_id=?");
$del->bind_param("i", $beneficiary_id);
$del->execute();
$del->close();

if (!empty($_POST['assist_type'])) {
    $stmt = $conn->prepare("INSERT INTO dswd_assistance(beneficiary_id,assistance_type,date_received) VALUES (?,?,?)");
    foreach ($_POST['assist_type'] as $i => $type) {
        $type = trim($type);
        if ($type === '') continue;
        $date = !empty($_POST['assist_date'][$i]) ? $_POST['assist_date'][$i] : null;
        $stmt->bind_param("iss", $beneficiary_id, $type, $date);
        $stmt->execute();
    }
    $stmt->close();
}

/* =========================
   GENERAL INTAKE
========================= */
$aics     = isset($_POST['aics']) ? 1 : 0;
$akap     = isset($_POST['akap']) ? 1 : 0;
$onsite   = isset($_POST['onsite']) ? 1 : 0;
$malasakit= isset($_POST['malasakit_center']) ? 1 : 0;
$offsite  = isset($_POST['offsite']) ? 1 : 0;
$others   = trim($_POST['others_program'] ?? '');
$visit    = $_POST['visit_type'] ?? '';
$source   = $_POST['client_source'] ?? '';
$idate    = !empty($_POST['intake_date']) ? $_POST['intake_date'] : null;
$purpose  = trim($_POST['purpose'] ?? '');
$diagnosis= trim($_POST['diagnosis'] ?? '');
$amount   = isset($_POST['amount']) && $_POST['amount'] !== '' ? (float)$_POST['amount'] : 0;

$del = $conn->prepare("DELETE FROM general_intake WHERE beneficiary_id=?");
$del->bind_param("i", $beneficiary_id);
$del->execute();
$del->close();

/* 13 params */
$stmt = $conn->prepare("INSERT INTO general_intake(
    beneficiary_id,aics,akap,others_program,
    onsite,malasakit_center,offsite,
    visit_type,client_source,intake_date,
    purpose_of_assistance,diagnosis_or_cause_of_death,amount_needed
) VALUES (?,?,?,?,?,?,?,?,?,?,?,?,?)");
$stmt->bind_param(
    "iiisiiisssssd",
    $beneficiary_id,$aics,$akap,$others,
    $onsite,$malasakit,$offsite,
    $visit,$source,$idate,
    $purpose,$diagnosis,$amount
);
$stmt->execute();
$stmt->close();

/* =========================
   SECTORS
========================= */
$del = $conn->prepare("DELETE FROM beneficiary_sectors WHERE beneficiary_id=?");
$del->bind_param("i", $beneficiary_id);
$del->execute();
$del->close();

if (!empty($_POST['sector'])) {
    $stmt = $conn->prepare("INSERT INTO beneficiary_sectors(beneficiary_id,sector_name) VALUES (?,?)");
    foreach ($_POST['sector'] as $sector) {
        $sector = trim($sector);
        if ($sector === '') continue;
        $stmt->bind_param("is", $beneficiary_id, $sector);
        $stmt->execute();
    }
    $stmt->close();
}

/* =========================
   SUBCATEGORIES & TAGS
========================= */
$del = $conn->prepare("DELETE FROM beneficiary_subcategories WHERE beneficiary_id=?");
$del->bind_param("i", $beneficiary_id);
$del->execute();
$del->close();

$stmt = $conn->prepare("INSERT INTO beneficiary_subcategories(beneficiary_id,subcategory_name) VALUES (?,?)");

foreach (array_merge($_POST['subcategory'] ?? [], $_POST['tags'] ?? []) as $sub) {
    $sub = trim($sub);
    if ($sub === '') continue;
    $stmt->bind_param("is", $beneficiary_id, $sub);
    $stmt->execute();
}
$stmt->close();

/* =========================
   COMMIT
========================= */
$conn->commit();
header("Location: ../../pages/beneficiary/view_beneficiary_info.php?id=" . $beneficiary_id);
exit();

} catch (Exception $e) {
    $conn->rollback();
    echo "Error: " . htmlspecialchars($e->getMessage());
}
?>
