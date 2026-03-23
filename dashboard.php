<?php
session_start();
include 'config/db.php';

/* RBAC */
if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'MSWDO') {
    header("Location: login.php");
    exit();
}

$username = $_SESSION['username'] ?? 'Admin';

/* ── STATS ── */
$r = $conn->query("SELECT COUNT(*) AS c FROM beneficiaries WHERE status='active'");
$totalActive = (int)$r->fetch_assoc()['c'];

$r = $conn->query("SELECT COUNT(*) AS c FROM beneficiaries WHERE status='archived'");
$totalArchived = (int)$r->fetch_assoc()['c'];

$r = $conn->query("SELECT SUM(sex='Male') AS male, SUM(sex='Female') AS female FROM beneficiaries WHERE status='active'");
$gender = $r->fetch_assoc();

$r = $conn->query("SELECT COUNT(DISTINCT barangay) AS c FROM beneficiaries WHERE status='active' AND barangay != ''");
$barangays = (int)$r->fetch_assoc()['c'];

$r = $conn->query("SELECT COUNT(*) AS c FROM beneficiaries WHERE status='active' AND priority_score >= 6");
$highPriority = (int)$r->fetch_assoc()['c'];

$r = $conn->query("SELECT COUNT(*) AS c FROM beneficiaries WHERE status='active' AND is_4ps=1");
$fourps = (int)$r->fetch_assoc()['c'];

/* Recent intakes */
$recentStmt = $conn->prepare("
    SELECT b.first_name, b.last_name, b.barangay,
           gi.intake_date, gi.purpose_of_assistance, gi.status
    FROM general_intake gi
    JOIN beneficiaries b ON b.beneficiary_id = gi.beneficiary_id
    WHERE b.status = 'active'
    ORDER BY gi.created_at DESC
    LIMIT 5
");
$recentStmt->execute();
$recentIntakes = $recentStmt->get_result();

/* Top barangays */
$topBrgy = $conn->query("
    SELECT barangay, COUNT(*) AS cnt
    FROM beneficiaries
    WHERE status='active' AND barangay != ''
    GROUP BY barangay
    ORDER BY cnt DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Dashboard — AAPS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="css/bootstrap.min.css">
<link rel="stylesheet" href="css/bootstrap-icons-1.11.0/bootstrap-icons.css">
<link rel="stylesheet" href="css/style.css">
<style>
  /* ── HERO ── */
  .dashboard-hero {
    position: relative;
    min-height: 260px;
    background:
      linear-gradient(to bottom, rgba(10,25,45,0.70) 0%, rgba(13,33,55,0.90) 100%),
      url('assets/img/lidlidda_municipal_hall.jpg') center center / cover no-repeat;
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    overflow: hidden;
  }

  .dashboard-hero::before {
    content: '';
    position: absolute;
    inset: 0;
    background-image:
      linear-gradient(rgba(200,164,74,0.04) 1px, transparent 1px),
      linear-gradient(90deg, rgba(200,164,74,0.04) 1px, transparent 1px);
    background-size: 40px 40px;
    pointer-events: none;
  }

  .hero-content {
    position: relative;
    z-index: 1;
    padding: 32px 28px 76px;
  }

  .hero-label {
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 2.5px;
    text-transform: uppercase;
    color: #c8a44a;
    margin-bottom: 8px;
  }

  .hero-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 30px;
    font-weight: 700;
    color: #ffffff;
    line-height: 1.2;
    margin-bottom: 5px;
  }

  .hero-sub {
    font-size: 13px;
    color: rgba(255,255,255,0.55);
  }

  /* ── FLOATING STATS ── */
  .stats-float {
    position: relative;
    margin-top: -58px;
    padding: 0 28px;
    z-index: 2;
  }

  .stats-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 14px;
  }

  .stat-card-hero {
    background: #ffffff;
    border-radius: 10px;
    padding: 16px;
    box-shadow: 0 4px 20px rgba(0,0,0,0.12);
    border: 1px solid #e2e8f0;
    transition: transform 0.2s, box-shadow 0.2s;
    animation: fadeInUp 0.5s ease both;
  }

  .stat-card-hero:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 28px rgba(0,0,0,0.14);
  }

  .stat-card-hero:nth-child(1){animation-delay:0.05s}
  .stat-card-hero:nth-child(2){animation-delay:0.10s}
  .stat-card-hero:nth-child(3){animation-delay:0.15s}
  .stat-card-hero:nth-child(4){animation-delay:0.20s}
  .stat-card-hero:nth-child(5){animation-delay:0.25s}
  .stat-card-hero:nth-child(6){animation-delay:0.30s}

  .s-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    margin-bottom: 10px;
    flex-shrink: 0;
  }

  .s-navy   { background: rgba(13,33,55,0.08);   color: #1e4a72; }
  .s-blue   { background: rgba(59,130,246,0.10);  color: #2563eb; }
  .s-purple { background: rgba(139,92,246,0.10);  color: #7c3aed; }
  .s-green  { background: rgba(34,197,94,0.10);   color: #16a34a; }
  .s-red    { background: rgba(224,82,82,0.10);   color: #dc2626; }
  .s-gold   { background: rgba(200,164,74,0.12);  color: #c8a44a; }

  .s-value {
    font-size: 26px;
    font-weight: 700;
    color: #0d2137;
    line-height: 1;
    font-family: 'DM Sans', sans-serif;
  }

  .s-label {
    font-size: 11px;
    color: #64748b;
    margin-top: 3px;
    line-height: 1.3;
    font-family: 'DM Sans', sans-serif;
  }

  /* ── BODY ── */
  .dash-body { padding: 28px; }

  .section-head {
    font-size: 13px;
    font-weight: 700;
    color: #0d2137;
    border-left: 3px solid #c8a44a;
    padding-left: 10px;
    margin-bottom: 16px;
    font-family: 'DM Sans', sans-serif;
  }

  /* Recent intake badges */
  .intake-badge {
    font-size: 10px;
    padding: 2px 9px;
    border-radius: 20px;
    font-weight: 600;
    font-family: 'DM Sans', sans-serif;
    display: inline-block;
  }
  .ib-pending   { background:#fef9c3; color:#854d0e; }
  .ib-approved  { background:#dcfce7; color:#166534; }
  .ib-released  { background:#dbeafe; color:#1e40af; }
  .ib-cancelled { background:#fee2e2; color:#991b1b; }

  /* Barangay bars */
  .brgy-row { margin-bottom: 10px; }
  .brgy-top {
    display: flex;
    justify-content: space-between;
    font-size: 12px;
    font-weight: 500;
    color: #0d2137;
    margin-bottom: 4px;
    font-family: 'DM Sans', sans-serif;
  }
  .brgy-top span:last-child { color: #94a3b8; }
  .brgy-track {
    height: 8px;
    background: #f1f5f9;
    border-radius: 4px;
    overflow: hidden;
    border: 1px solid #e2e8f0;
  }
  .brgy-fill {
    height: 100%;
    background: linear-gradient(90deg, #163552, #1e4a72);
    border-radius: 4px;
  }

  /* Quick actions */
  .qa-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 13px 15px;
    background: #f8fafc;
    border: 1px solid #e2e8f0;
    border-radius: 9px;
    text-decoration: none;
    color: #0d2137;
    transition: all 0.2s;
    margin-bottom: 10px;
    font-size: 13px;
    font-weight: 500;
    font-family: 'DM Sans', sans-serif;
  }

  .qa-item:last-child { margin-bottom: 0; }

  .qa-item:hover {
    background: #ffffff;
    border-color: #1e4a72;
    color: #0d2137;
    transform: translateX(3px);
    box-shadow: 0 2px 8px rgba(0,0,0,0.07);
    text-decoration: none;
  }

  .qa-icon {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 16px;
    flex-shrink: 0;
  }

  .qa-arrow {
    margin-left: auto;
    color: #94a3b8;
    font-size: 11px;
  }

  @keyframes fadeInUp {
    from { opacity:0; transform:translateY(12px); }
    to   { opacity:1; transform:translateY(0); }
  }
</style>
</head>
<body>

<?php include 'includes/sidebar.php'; ?>

<div class="content">

  <?php include 'includes/topbar.php'; ?>

  <!-- HERO -->
  <div class="dashboard-hero">
    <div class="hero-content">
      <div class="hero-label">Municipal Social Welfare &amp; Development Office</div>
      <div class="hero-title">Welcome back, <?= htmlspecialchars($role) ?></div>
      <div class="hero-sub">Municipality of Lidlidda, Ilocos Sur &nbsp;·&nbsp; <?= date('F j, Y') ?></div>
    </div>
  </div>

  <!-- FLOATING STATS -->
  <div class="stats-float">
    <div class="stats-grid">

      <div class="stat-card-hero">
        <div class="s-icon s-navy"><i class="bi bi-people-fill"></i></div>
        <div class="s-value"><?= $totalActive ?></div>
        <div class="s-label">Active Beneficiaries</div>
      </div>

      <div class="stat-card-hero">
        <div class="s-icon s-blue"><i class="bi bi-gender-male"></i></div>
        <div class="s-value"><?= (int)($gender['male'] ?? 0) ?></div>
        <div class="s-label">Male</div>
      </div>

      <div class="stat-card-hero">
        <div class="s-icon s-purple"><i class="bi bi-gender-female"></i></div>
        <div class="s-value"><?= (int)($gender['female'] ?? 0) ?></div>
        <div class="s-label">Female</div>
      </div>

      <div class="stat-card-hero">
        <div class="s-icon s-green"><i class="bi bi-geo-alt-fill"></i></div>
        <div class="s-value"><?= $barangays ?></div>
        <div class="s-label">Barangays Covered</div>
      </div>

      <div class="stat-card-hero">
        <div class="s-icon s-red"><i class="bi bi-exclamation-triangle-fill"></i></div>
        <div class="s-value"><?= $highPriority ?></div>
        <div class="s-label">High Priority</div>
      </div>

      <div class="stat-card-hero">
        <div class="s-icon s-gold"><i class="bi bi-archive-fill"></i></div>
        <div class="s-value"><?= $totalArchived ?></div>
        <div class="s-label">Archived</div>
      </div>

    </div>
  </div>

  <!-- BODY -->
  <div class="dash-body">
    <div class="row g-4">

      <!-- Recent Intakes -->
      <div class="col-lg-7">
        <div class="card p-0" style="overflow:hidden; border:1px solid #e2e8f0; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06);">
          <div style="padding:16px 20px; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
            <div class="section-head" style="margin-bottom:0;">Recent Intakes</div>
            <a href="pages/beneficiary/beneficiary.php" style="font-size:12px; color:#1e4a72; text-decoration:none; font-weight:500; font-family:'DM Sans',sans-serif;">
              View All <i class="bi bi-arrow-right"></i>
            </a>
          </div>
          <div style="overflow-x:auto;">
            <table style="width:100%; border-collapse:collapse; font-family:'DM Sans',sans-serif;">
              <thead>
                <tr style="background:#f8fafc;">
                  <th style="padding:10px 16px; font-size:11px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:0.5px; border-bottom:1px solid #e2e8f0; text-align:left;">Beneficiary</th>
                  <th style="padding:10px 16px; font-size:11px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:0.5px; border-bottom:1px solid #e2e8f0; text-align:left;">Barangay</th>
                  <th style="padding:10px 16px; font-size:11px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:0.5px; border-bottom:1px solid #e2e8f0; text-align:left;">Purpose</th>
                  <th style="padding:10px 16px; font-size:11px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:0.5px; border-bottom:1px solid #e2e8f0; text-align:left;">Date</th>
                  <th style="padding:10px 16px; font-size:11px; font-weight:600; color:#64748b; text-transform:uppercase; letter-spacing:0.5px; border-bottom:1px solid #e2e8f0; text-align:left;">Status</th>
                </tr>
              </thead>
              <tbody>
                <?php if ($recentIntakes->num_rows > 0):
                  while ($row = $recentIntakes->fetch_assoc()):
                    $sc = match(strtolower($row['status'] ?? '')) {
                      'approved'  => 'ib-approved',
                      'released'  => 'ib-released',
                      'cancelled' => 'ib-cancelled',
                      default     => 'ib-pending'
                    };
                    $d = $row['intake_date'] ?? '';
                    $dateStr = (!empty($d) && $d !== '0000-00-00') ? date('M j, Y', strtotime($d)) : '—';
                ?>
                <tr style="border-bottom:1px solid #f1f5f9; transition:background 0.15s;" onmouseover="this.style.background='#f8fafc'" onmouseout="this.style.background='transparent'">
                  <td style="padding:10px 16px; font-size:13px; color:#0d2137; font-weight:500;"><?= htmlspecialchars($row['first_name'] . ' ' . $row['last_name']) ?></td>
                  <td style="padding:10px 16px; font-size:13px; color:#475569;"><?= htmlspecialchars($row['barangay'] ?? '—') ?></td>
                  <td style="padding:10px 16px; font-size:13px; color:#475569; max-width:130px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap;"><?= htmlspecialchars($row['purpose_of_assistance'] ?? '—') ?></td>
                  <td style="padding:10px 16px; font-size:12px; color:#64748b; white-space:nowrap;"><?= $dateStr ?></td>
                  <td style="padding:10px 16px;"><span class="intake-badge <?= $sc ?>"><?= htmlspecialchars($row['status'] ?? 'Pending') ?></span></td>
                </tr>
                <?php endwhile; else: ?>
                <tr><td colspan="5" style="padding:28px; text-align:center; color:#94a3b8; font-size:13px; font-family:'DM Sans',sans-serif;">No intake records yet</td></tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

      <!-- Right Column -->
      <div class="col-lg-5">

        <!-- Top Barangays -->
        <div class="card mb-4" style="border:1px solid #e2e8f0; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); padding:20px;">
          <div class="section-head">Top Barangays</div>
          <?php
          $rows = [];
          $max = 1;
          while ($row = $topBrgy->fetch_assoc()) {
              $rows[] = $row;
              if ($row['cnt'] > $max) $max = $row['cnt'];
          }
          if (empty($rows)): ?>
            <p style="font-size:13px; color:#94a3b8;">No data yet.</p>
          <?php else:
            foreach ($rows as $row):
              $pct = round(($row['cnt'] / $max) * 100);
          ?>
          <div class="brgy-row">
            <div class="brgy-top">
              <span><?= htmlspecialchars($row['barangay']) ?></span>
              <span><?= $row['cnt'] ?></span>
            </div>
            <div class="brgy-track">
              <div class="brgy-fill" style="width:<?= $pct ?>%"></div>
            </div>
          </div>
          <?php endforeach; endif; ?>
        </div>

        <!-- Quick Actions -->
        <div class="card" style="border:1px solid #e2e8f0; border-radius:10px; box-shadow:0 2px 8px rgba(0,0,0,0.06); padding:20px;">
          <div class="section-head">Quick Actions</div>

          <a href="pages/beneficiary/add_beneficiary.php" class="qa-item">
            <div class="qa-icon s-navy"><i class="bi bi-person-plus-fill"></i></div>
            <span>Add New Beneficiary</span>
            <i class="bi bi-chevron-right qa-arrow"></i>
          </a>

          <a href="pages/beneficiary/beneficiary.php" class="qa-item">
            <div class="qa-icon s-blue"><i class="bi bi-table"></i></div>
            <span>View Beneficiary List</span>
            <i class="bi bi-chevron-right qa-arrow"></i>
          </a>

          <a href="pages/beneficiary/archive/archived_beneficiaries.php" class="qa-item">
            <div class="qa-icon s-gold"><i class="bi bi-archive"></i></div>
            <span>Archived Beneficiaries</span>
            <i class="bi bi-chevron-right qa-arrow"></i>
          </a>

        </div>
      </div>
    </div>
  </div>

</div>
</body>
</html>
