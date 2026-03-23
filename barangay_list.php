<?php
session_start();
include 'config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'MSWDO') {
    header("Location: login.php");
    exit();
}

/* Barangays with beneficiary stats */
$result = $conn->query("
    SELECT
        b.barangay,
        COUNT(*) AS total,
        SUM(b.sex = 'Male') AS male,
        SUM(b.sex = 'Female') AS female,
        SUM(b.is_4ps = 1) AS fourps,
        SUM(b.priority_score >= 6) AS high_prio,
        ROUND(AVG(b.monthly_income), 2) AS avg_income
    FROM beneficiaries b
    WHERE b.status = 'active' AND b.barangay != ''
    GROUP BY b.barangay
    ORDER BY total DESC
");

$totalBeneficiaries = 0;
$rows = [];
while ($row = $result->fetch_assoc()) {
    $rows[] = $row;
    $totalBeneficiaries += $row['total'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Barangay List — AAPS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" href="css/bootstrap-icons-1.11.0/bootstrap-icons.css">
<link rel="stylesheet" href="css/style.css">
<style>
  body { background: #f4f7fa; font-family: 'DM Sans', sans-serif; }

  .page-header {
    background: linear-gradient(135deg, #0d2137 0%, #1e4a72 100%);
    padding: 28px 28px 24px;
    margin-bottom: 0;
  }

  .page-header h4 {
    font-family: 'Playfair Display', serif;
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
    margin: 0 0 4px;
  }

  .page-header p {
    font-size: 12px;
    color: rgba(255,255,255,0.55);
    margin: 0;
  }

  .page-body { padding: 24px; }

  .summary-cards {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 16px;
    margin-bottom: 24px;
  }

  .sum-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 18px 20px;
    display: flex;
    align-items: center;
    gap: 14px;
    box-shadow: 0 2px 8px rgba(0,0,0,0.05);
  }

  .sum-icon {
    width: 42px;
    height: 42px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 18px;
    flex-shrink: 0;
  }

  .si-navy   { background: rgba(13,33,55,0.08);  color: #1e4a72; }
  .si-green  { background: rgba(34,197,94,0.10);  color: #16a34a; }
  .si-gold   { background: rgba(200,164,74,0.12); color: #c8a44a; }

  .sum-val { font-size: 24px; font-weight: 700; color: #0d2137; line-height: 1; }
  .sum-lbl { font-size: 11px; color: #64748b; margin-top: 3px; }

  .section-head {
    font-size: 13px;
    font-weight: 700;
    color: #0d2137;
    border-left: 3px solid #c8a44a;
    padding-left: 10px;
    margin-bottom: 16px;
  }

  .brgy-card {
    background: #ffffff;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    padding: 18px 20px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.05);
    transition: all 0.2s;
    cursor: pointer;
  }

  .brgy-card:hover {
    border-color: #1e4a72;
    box-shadow: 0 4px 16px rgba(0,0,0,0.10);
    transform: translateY(-2px);
  }

  .brgy-name {
    font-size: 14px;
    font-weight: 600;
    color: #0d2137;
    margin-bottom: 12px;
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    gap: 8px;
  }

  .brgy-name-text {
    flex: 1;
    min-width: 0;
    word-break: break-word;
  }

  .brgy-total-badge {
    background: #0d2137;
    color: #ffffff;
    font-size: 11px;
    font-weight: 600;
    padding: 3px 10px;
    border-radius: 20px;
    white-space: nowrap;
    flex-shrink: 0;
  }

  .brgy-stats {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 8px;
    margin-bottom: 12px;
  }

  .brgy-stat {
    text-align: center;
    background: #f8fafc;
    border-radius: 7px;
    padding: 8px 4px;
    border: 1px solid #f1f5f9;
  }

  .brgy-stat-val {
    font-size: 16px;
    font-weight: 700;
    color: #0d2137;
    line-height: 1;
  }

  .brgy-stat-lbl {
    font-size: 9.5px;
    color: #94a3b8;
    margin-top: 2px;
    text-transform: uppercase;
    letter-spacing: 0.3px;
  }

  .brgy-bar-track {
    height: 5px;
    background: #f1f5f9;
    border-radius: 3px;
    overflow: hidden;
  }

  .brgy-bar-fill {
    height: 100%;
    background: linear-gradient(90deg, #163552, #1e4a72);
    border-radius: 3px;
    transition: width 0.8s ease;
  }

  .brgy-bar-label {
    display: flex;
    justify-content: space-between;
    font-size: 10px;
    color: #94a3b8;
    margin-top: 4px;
  }

  /* Search */
  .section-head-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 16px;
  }

  .section-head-row .section-head {
    margin-bottom: 0;
  }

  .search-wrap {
    position: relative;
    max-width: 300px;
    margin-bottom: 0;
  }

  .search-wrap i {
    position: absolute;
    right: 13px;
    top: 50%;
    transform: translateY(-50%);
    color: #94a3b8;
    font-size: 13px;
  }

  .search-wrap input {
    width: 100%;
    padding: 8px 12px 8px 34px;
    border: 1.5px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
    font-family: 'DM Sans', sans-serif;
    color: #0d2137;
    background: white;
    outline: none;
    transition: border-color 0.2s;
  }

  .search-wrap input:focus { border-color: #1e4a72; }
</style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="content">
  <?php include 'includes/topbar.php'; ?>

  <!-- Page Header -->
  <div class="page-header">
    <h4>Barangay List</h4>
    <p>Beneficiary distribution across all barangays in Lidlidda, Ilocos Sur</p>
  </div>

  <div class="page-body">

    <!-- Summary Cards -->
    <div class="summary-cards">
      <div class="sum-card">
        <div class="sum-icon si-navy"><i class="bi bi-map"></i></div>
        <div>
          <div class="sum-val"><?= count($rows) ?></div>
          <div class="sum-lbl">Barangays with Beneficiaries</div>
        </div>
      </div>
      <div class="sum-card">
        <div class="sum-icon si-green"><i class="bi bi-people-fill"></i></div>
        <div>
          <div class="sum-val"><?= $totalBeneficiaries ?></div>
          <div class="sum-lbl">Total Active Beneficiaries</div>
        </div>
      </div>
      <div class="sum-card">
        <div class="sum-icon si-gold"><i class="bi bi-bar-chart-fill"></i></div>
        <div>
          <div class="sum-val"><?= count($rows) > 0 ? round($totalBeneficiaries / count($rows), 1) : 0 ?></div>
          <div class="sum-lbl">Avg. Beneficiaries per Barangay</div>
        </div>
      </div>
    </div>

    <div class="section-head-row">
      <div class="section-head">All Barangays</div>
      <div class="search-wrap">
        <i class="bi bi-search"></i>
        <input type="text" id="brgySearch" placeholder="Search barangay...">
      </div>
    </div>

    <!-- Barangay Cards Grid -->
    <?php if (empty($rows)): ?>
      <p style="color:#94a3b8; font-size:13px;">No barangay data found.</p>
    <?php else: ?>
    <div class="row g-3" id="brgyGrid">
      <?php
      $maxTotal = $rows[0]['total']; // already sorted DESC
      foreach ($rows as $row):
        $pct = $maxTotal > 0 ? round(($row['total'] / $maxTotal) * 100) : 0;
      ?>
      <div class="col-md-4 brgy-item" data-name="<?= strtolower(htmlspecialchars($row['barangay'])) ?>">
        <div class="brgy-card" onclick="window.location='pages/beneficiary/beneficiary.php?barangay=<?= urlencode($row['barangay']) ?>'">

          <div class="brgy-name">
            <span class="brgy-name-text"><?= htmlspecialchars($row['barangay']) ?></span>
            <span class="brgy-total-badge"><?= $row['total'] ?> beneficiaries</span>
          </div>

          <div class="brgy-stats">
            <div class="brgy-stat">
              <div class="brgy-stat-val" style="color:#2563eb;"><?= $row['male'] ?></div>
              <div class="brgy-stat-lbl">Male</div>
            </div>
            <div class="brgy-stat">
              <div class="brgy-stat-val" style="color:#7c3aed;"><?= $row['female'] ?></div>
              <div class="brgy-stat-lbl">Female</div>
            </div>
            <div class="brgy-stat">
              <div class="brgy-stat-val" style="color:#dc2626;"><?= $row['high_prio'] ?></div>
              <div class="brgy-stat-lbl">High Priority</div>
            </div>
            <div class="brgy-stat">
              <div class="brgy-stat-val" style="color:#c8a44a;"><?= $row['fourps'] ?></div>
              <div class="brgy-stat-lbl">4Ps</div>
            </div>
          </div>

          <div class="brgy-bar-track">
            <div class="brgy-bar-fill" style="width:<?= $pct ?>%"></div>
          </div>
          <div class="brgy-bar-label">
            <span><?= $pct ?>% of highest</span>
            <span>Avg income: ₱<?= number_format($row['avg_income'], 0) ?></span>
          </div>

        </div>
      </div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>

  </div>
</div>

<script>
document.getElementById('brgySearch').addEventListener('input', function(){
    const q = this.value.toLowerCase();
    document.querySelectorAll('.brgy-item').forEach(item => {
        item.style.display = item.dataset.name.includes(q) ? '' : 'none';
    });
});
</script>
</body>
</html>
