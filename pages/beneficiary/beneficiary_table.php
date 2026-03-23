<?php
session_start();
include __DIR__ . '/../../config/db.php';

/* RBAC */
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'MSWDO') {
    echo "<tr><td colspan='9' class='text-center'>Access Denied</td></tr>";
    exit();
}

/* FILTERS */
$search      = $_GET['search'] ?? '';
$barangay    = $_GET['barangay'] ?? '';
$sector      = $_GET['sector'] ?? [];
$income_from = ($_GET['income_from'] ?? '') !== '' ? (int)$_GET['income_from'] : '';
$income_to   = ($_GET['income_to']   ?? '') !== '' ? (int)$_GET['income_to']   : '';
$fourps      = $_GET['fourps']      ?? '';
$philhealth  = $_GET['philhealth']  ?? '';
$sex_filter  = $_GET['sex_filter']  ?? '';
$civil       = $_GET['civil']       ?? '';
$age_from    = ($_GET['age_from'] ?? '') !== '' ? (int)$_GET['age_from'] : '';
$age_to      = ($_GET['age_to']   ?? '') !== '' ? (int)$_GET['age_to']   : '';
$sort        = $_GET['sort'] ?? '';
$export      = $_GET['export']      ?? '';

$page   = max(1, (int)($_GET['page'] ?? 1));
$limit  = 8;
$offset = ($page - 1) * $limit;

/* BUILD WHERE */
$where  = ["b.status='active'"];
$params = [];
$types  = '';

/* SEARCH */
if ($search !== '') {
    $where[] = "(b.first_name LIKE ? OR b.middle_name LIKE ? OR b.last_name LIKE ? OR b.barangay LIKE ?)";
    $params  = array_merge($params, ["%$search%", "%$search%", "%$search%", "%$search%"]);
    $types  .= "ssss";
}

/* BARANGAY */
if ($barangay !== '') {
    $where[]  = "b.barangay=?";
    $params[] = $barangay;
    $types   .= "s";
}

/* SECTOR / SUBCATEGORY */
if (!empty($sector)) {
    $ph = implode(',', array_fill(0, count($sector), '?'));
    $where[] = "(
        EXISTS(SELECT 1 FROM beneficiary_sectors s WHERE s.beneficiary_id=b.beneficiary_id AND s.sector_name IN ($ph))
        OR
        EXISTS(SELECT 1 FROM beneficiary_subcategories sc WHERE sc.beneficiary_id=b.beneficiary_id AND sc.subcategory_name IN ($ph))
    )";
    foreach ($sector as $s) { $params[] = $s; $types .= "s"; }
    foreach ($sector as $s) { $params[] = $s; $types .= "s"; }
}

/* INCOME RANGE */
if ($income_from !== '' && $income_to !== '') {
    $where[] = "b.monthly_income BETWEEN ? AND ?";
    $params[] = $income_from; $params[] = $income_to;
    $types .= "ii";
} elseif ($income_from !== '') {
    $where[] = "b.monthly_income >= ?";
    $params[] = $income_from; $types .= "i";
} elseif ($income_to !== '') {
    $where[] = "b.monthly_income <= ?";
    $params[] = $income_to; $types .= "i";
}

/* 4PS FILTER — uses actual b.is_4ps column */
if ($fourps !== '') {
    $where[]  = "b.is_4ps=?";
    $params[] = (int)$fourps;
    $types   .= "i";
}

/* PHILHEALTH FILTER — uses actual b.philhealth_member column */
if ($philhealth !== '') {
    $where[]  = "b.philhealth_member=?";
    $params[] = (int)$philhealth;
    $types   .= "i";
}

/* SEX FILTER */
if ($sex_filter !== '') {
    $where[]  = "b.sex=?";
    $params[] = $sex_filter;
    $types   .= "s";
}

/* CIVIL STATUS FILTER */
if ($civil !== '') {
    $where[]  = "b.civil_status=?";
    $params[] = $civil;
    $types   .= "s";
}

/* AGE RANGE */
if ($age_from !== '' && $age_to !== '') {
    $where[] = "b.age BETWEEN ? AND ?";
    $params[] = $age_from; $params[] = $age_to;
    $types .= "ii";
} elseif ($age_from !== '') {
    $where[] = "b.age >= ?";
    $params[] = $age_from; $types .= "i";
} elseif ($age_to !== '') {
    $where[] = "b.age <= ?";
    $params[] = $age_to; $types .= "i";
}

$whereSQL = "WHERE " . implode(" AND ", $where);

/* COUNT */
$countSQL = "SELECT COUNT(DISTINCT b.beneficiary_id) AS total
             FROM beneficiaries b
             LEFT JOIN beneficiary_sectors bs ON b.beneficiary_id=bs.beneficiary_id
             LEFT JOIN beneficiary_subcategories bc ON b.beneficiary_id=bc.beneficiary_id
             $whereSQL";

$countStmt = $conn->prepare($countSQL);
if ($params) $countStmt->bind_param($types, ...$params);
$countStmt->execute();
$totalRows  = $countStmt->get_result()->fetch_assoc()['total'];
$totalPages = ceil($totalRows / $limit);
$countStmt->close();

/* SORTING */
$orderMap = [
    'az'            => "b.last_name ASC",
    'za'            => "b.last_name DESC",
    'high_priority' => "b.priority_score DESC",
    'low_priority'  => "b.priority_score ASC",
    'age_asc'       => "b.age ASC",
    'age_desc'      => "b.age DESC",
];
$order = $orderMap[$sort] ?? "b.last_name ASC";



/* ── CSV EXPORT ── */
if ($export === 'csv') {
    $expSQL = "
        SELECT b.beneficiary_id,
            CONCAT(b.last_name,', ',b.first_name,' ',IFNULL(b.middle_name,'')) AS full_name,
            b.sex, b.age, b.birthdate, b.civil_status, b.barangay,
            b.city, b.province, b.mobile_number, b.monthly_income,
            b.is_4ps, b.philhealth_member, b.priority_score,
            GROUP_CONCAT(DISTINCT bs.sector_name SEPARATOR ', ') AS sectors,
            GROUP_CONCAT(DISTINCT bc.subcategory_name SEPARATOR ', ') AS subcategories
        FROM beneficiaries b
        LEFT JOIN beneficiary_sectors bs ON b.beneficiary_id=bs.beneficiary_id
        LEFT JOIN beneficiary_subcategories bc ON b.beneficiary_id=bc.beneficiary_id
        $whereSQL GROUP BY b.beneficiary_id ORDER BY $order
    ";
    $expStmt = $conn->prepare($expSQL);
    if ($params) $expStmt->bind_param($types, ...$params);
    $expStmt->execute();
    $expResult = $expStmt->get_result();
    header('Content-Type: text/csv');
    header('Content-Disposition: attachment; filename="beneficiaries_' . date('Y-m-d') . '.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['#','Full Name','Sex','Age','Birthdate','Civil Status','Barangay','City','Province','Mobile','Monthly Income','4Ps','PhilHealth','Priority Score','Sectors','Subcategories']);
    $i = 1;
    while ($row = $expResult->fetch_assoc()) {
        fputcsv($out, [
            $i++, $row['full_name'], $row['sex'], $row['age'],
            ($row['birthdate'] !== '0000-00-00' ? $row['birthdate'] : ''),
            $row['civil_status'], $row['barangay'], $row['city'] ?? '',
            $row['province'] ?? '', $row['mobile_number'] ?? '',
            $row['monthly_income'], $row['is_4ps'] ? 'Yes' : 'No',
            $row['philhealth_member'] ? 'Yes' : 'No',
            $row['priority_score'], $row['sectors'] ?? '', $row['subcategories'] ?? '',
        ]);
    }
    fclose($out);
    exit();
}

/* MAIN QUERY */
$query = "
    SELECT
        b.beneficiary_id,
        CONCAT(b.last_name,', ',b.first_name,' ',IFNULL(b.middle_name,''),' ',IFNULL(b.ext,'')) AS full_name,
        b.sex, b.age, b.birthdate, b.civil_status, b.barangay,
        b.is_4ps, b.philhealth_member, b.priority_score,
        GROUP_CONCAT(DISTINCT bs.sector_name SEPARATOR ', ') AS sectors,
        GROUP_CONCAT(DISTINCT bc.subcategory_name SEPARATOR ', ') AS subcategories
    FROM beneficiaries b
    LEFT JOIN beneficiary_sectors bs ON b.beneficiary_id=bs.beneficiary_id
    LEFT JOIN beneficiary_subcategories bc ON b.beneficiary_id=bc.beneficiary_id
    $whereSQL
    GROUP BY b.beneficiary_id
    ORDER BY $order
    LIMIT ?,?
";

$stmt = $conn->prepare($query);
if (!$stmt) die("SQL ERROR: " . $conn->error);

$bindParams   = array_merge($params, [$offset, $limit]);
$bindTypes    = $types . "ii";
if (!empty($bindParams)) $stmt->bind_param($bindTypes, ...$bindParams);
$stmt->execute();
$result = $stmt->get_result();
?>
<style>
  .scroll-box { max-width:6rem; overflow-x:auto; white-space:nowrap; }
  .scroll-box::-webkit-scrollbar { height:6px; }
  .scroll-box::-webkit-scrollbar-thumb { background:#bbb; border-radius:3px; }
  .pointer { cursor:pointer; }
</style>

<?php
$start = $totalRows > 0 ? $offset + 1 : 0;
$end   = min($offset + $limit, $totalRows);
?>
<div style="font-size:12px;color:#64748b;padding:8px 4px 0;font-family:'DM Sans',sans-serif;">
  <?php if($totalRows > 0): ?>
    Showing <strong><?= $start ?>–<?= $end ?></strong> of <strong><?= $totalRows ?></strong> beneficiaries
  <?php else: ?>
    No results found
  <?php endif; ?>
</div>

<table class="table table-sm table-hover mt-2">
<thead class="table-light">
<tr>
  <th>Full Name</th>
  <th>Sex</th>
  <th>Age</th>
  <th>Civil Status</th>
  <th>Sectors</th>
  <th>Subcategories</th>
  <th>Barangay</th>
  <th>Priority</th>
  <th>Action</th>
</tr>
</thead>
<tbody>
<?php if ($result->num_rows > 0): ?>
<?php while ($row = $result->fetch_assoc()): ?>
<?php
    /* AGE — use computed from birthdate if valid, else fallback to stored age */
    $age = '';
    if (!empty($row['birthdate']) && $row['birthdate'] !== '0000-00-00') {
        $birth = new DateTime($row['birthdate']);
        $age   = (new DateTime())->diff($birth)->y;
    } elseif (!empty($row['age'])) {
        $age = $row['age'];
    }

    $sectors = $row['sectors'] ?: '—';
    $subs    = $row['subcategories'] ?: '—';
?>
<tr class="beneficiary-row pointer" data-id="<?= $row['beneficiary_id'] ?>">
  <td><?= htmlspecialchars(trim($row['full_name'])) ?></td>
  <td><?= htmlspecialchars($row['sex']) ?></td>
  <td><?= $age ?></td>
  <td><?= htmlspecialchars($row['civil_status']) ?></td>
  <td><div class="scroll-box"><?= htmlspecialchars($sectors) ?></div></td>
  <td><div class="scroll-box"><?= htmlspecialchars($subs) ?></div></td>
  <td><?= htmlspecialchars($row['barangay']) ?></td>
  <td>
    <span class="badge <?= $row['priority_score'] >= 6 ? 'bg-danger' : ($row['priority_score'] >= 3 ? 'bg-warning text-dark' : 'bg-secondary') ?>">
      <?= $row['priority_score'] ?>
    </span>
  </td>
  <td onclick="event.stopPropagation();" style="white-space:nowrap;">
    <a href="../../pages/beneficiary/edit_beneficiary.php?id=<?= $row['beneficiary_id'] ?>" class="btn btn-warning btn-sm"><i class="bi bi-pencil"></i></a>
    <a href="../../pages/beneficiary/archive/archive_beneficiary.php?id=<?= $row['beneficiary_id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Archive this beneficiary record?');"><i class="bi bi-archive"></i></a>
  </td>
</tr>
<?php endwhile; ?>
<?php else: ?>
<tr><td colspan="9" class="text-center text-muted py-4"><i class="bi bi-people" style="font-size:24px;display:block;margin-bottom:8px;color:#cbd5e1;"></i>No beneficiaries found</td></tr>
<?php endif; ?>
</tbody>
</table>

<?php if ($totalPages > 1): ?>
<nav>
  <ul class="pagination justify-content-center">
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
    <li class="page-item <?= ($i == $page) ? 'active' : '' ?>">
      <a href="#" class="page-link" data-page="<?= $i ?>"><?= $i ?></a>
    </li>
    <?php endfor; ?>
  </ul>
</nav>
<?php endif; ?>

<script>
document.querySelectorAll(".beneficiary-row").forEach(row => {
    row.addEventListener("click", function () {
        window.location.href = "../../pages/beneficiary/view_beneficiary_info.php?id=" + this.dataset.id;
    });
});
</script>
