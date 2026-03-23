<?php
session_start();
include __DIR__ . '/../../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'MSWDO') {
    header("Location: ../../../login.php");
    exit();
}

$search = $_GET['search'] ?? '';
$whereSQL = "WHERE status='archived'";
$params = [];

if ($search !== '') {
    $whereSQL .= " AND (first_name LIKE ? OR last_name LIKE ? OR middle_name LIKE ? OR barangay LIKE ?)";
    $params = ["%$search%","%$search%","%$search%","%$search%"];
}

$stmt = $conn->prepare("
    SELECT beneficiary_id,
        CONCAT(last_name,', ',first_name,' ',IFNULL(middle_name,'')) AS name,
        barangay, archived_reason, archived_at
    FROM beneficiaries
    $whereSQL
    ORDER BY archived_at DESC
");
if ($params) $stmt->bind_param('ssss', ...$params);
$stmt->execute();
$result = $stmt->get_result();

/* Count */
$countStmt = $conn->prepare("SELECT COUNT(*) AS c FROM beneficiaries $whereSQL");
if ($params) $countStmt->bind_param('ssss', ...$params);
$countStmt->execute();
$total = $countStmt->get_result()->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Archived Beneficiaries — AAPS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@600;700&family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../../css/bootstrap.min.css">
<link rel="stylesheet" href="../../../css/bootstrap-icons-1.11.0/bootstrap-icons.css">
<link rel="stylesheet" href="../../../css/style.css">
<style>
  body { background:#f4f7fa; font-family:'DM Sans',sans-serif; }

  .page-header {
    background: linear-gradient(135deg, #0d2137 0%, #1e4a72 100%);
    padding: 22px 28px;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 12px;
  }
  .page-header h4 { font-family:'Playfair Display',serif; font-size:20px; font-weight:700; color:#fff; margin:0; }
  .page-header p  { font-size:12px; color:rgba(255,255,255,0.55); margin:2px 0 0; }

  .btn-back {
    height:36px; padding:0 16px; border-radius:7px; font-size:12.5px; font-weight:600;
    font-family:'DM Sans',sans-serif; cursor:pointer; display:inline-flex; align-items:center;
    gap:6px; background:rgba(255,255,255,0.12); color:rgba(255,255,255,0.85);
    border:1px solid rgba(255,255,255,0.2); text-decoration:none; transition:all 0.2s;
  }
  .btn-back:hover { background:rgba(255,255,255,0.2); color:#fff; text-decoration:none; }

  .btn-purge {
    height:36px; padding:0 16px; border-radius:7px; font-size:12.5px; font-weight:600;
    font-family:'DM Sans',sans-serif; cursor:pointer; display:inline-flex; align-items:center;
    gap:6px; background:rgba(220,38,38,0.15); color:#fca5a5;
    border:1px solid rgba(220,38,38,0.3); transition:all 0.2s;
  }
  .btn-purge:hover { background:rgba(220,38,38,0.28); color:#fff; border-color:rgba(220,38,38,0.5); }

  /* PURGE MODAL */
  .purge-overlay {
    display:none; position:fixed; inset:0; background:rgba(0,0,0,0.55);
    z-index:2000; align-items:center; justify-content:center;
  }
  .purge-overlay.open { display:flex; }
  .purge-modal {
    background:#fff; border-radius:14px; width:100%; max-width:420px;
    box-shadow:0 8px 32px rgba(0,0,0,0.18); overflow:hidden;
    animation:modalIn 0.2s ease;
  }
  @keyframes modalIn { from{opacity:0;transform:scale(0.95)} to{opacity:1;transform:scale(1)} }
  .purge-modal-header {
    background:linear-gradient(135deg,#7f1d1d,#dc2626);
    padding:20px 24px; display:flex; align-items:center; gap:12px;
  }
  .purge-modal-icon {
    width:38px; height:38px; border-radius:50%; background:rgba(255,255,255,0.15);
    display:flex; align-items:center; justify-content:center; font-size:17px; color:#fff; flex-shrink:0;
  }
  .purge-modal-title { font-size:16px; font-weight:700; color:#fff; margin:0; }
  .purge-modal-sub   { font-size:11.5px; color:rgba(255,255,255,0.7); margin:2px 0 0; }
  .purge-modal-body  { padding:22px 24px; }
  .purge-warning-box {
    background:#fef2f2; border:1px solid #fecaca; border-radius:8px;
    padding:12px 14px; margin-bottom:18px; font-size:13px; color:#991b1b;
    display:flex; align-items:flex-start; gap:8px;
  }
  .purge-warning-box i { font-size:15px; flex-shrink:0; margin-top:1px; }
  .purge-count-box {
    background:#f8fafc; border:1px solid #e2e8f0; border-radius:8px;
    padding:12px 16px; margin-bottom:20px; display:flex; align-items:center;
    justify-content:space-between;
  }
  .purge-count-label { font-size:12px; color:#64748b; font-family:'DM Sans',sans-serif; }
  .purge-count-val   { font-size:22px; font-weight:700; color:#dc2626; font-family:'DM Sans',sans-serif; }
  .purge-modal-footer { display:flex; gap:10px; }
  .btn-purge-confirm {
    flex:1; height:42px; background:linear-gradient(135deg,#b91c1c,#dc2626);
    border:none; border-radius:8px; color:#fff; font-size:13.5px; font-weight:600;
    font-family:'DM Sans',sans-serif; cursor:pointer; display:flex; align-items:center;
    justify-content:center; gap:7px; transition:all 0.2s; box-shadow:0 3px 10px rgba(220,38,38,0.3);
  }
  .btn-purge-confirm:hover { transform:translateY(-1px); box-shadow:0 5px 16px rgba(220,38,38,0.4); }
  .btn-purge-confirm:disabled { opacity:0.6; cursor:not-allowed; transform:none; }
  .btn-purge-cancel {
    height:42px; padding:0 20px; background:#f1f5f9; border:none; border-radius:8px;
    color:#475569; font-size:13.5px; font-weight:600; font-family:'DM Sans',sans-serif;
    cursor:pointer; transition:background 0.2s;
  }
  .btn-purge-cancel:hover { background:#e2e8f0; }

  .filter-bar {
    background:#fff;
    border-bottom:1px solid #e2e8f0;
    padding:12px 24px;
    display:flex;
    align-items:center;
    justify-content:space-between;
    gap:12px;
  }

  .filter-bar-left {
    display:flex;
    align-items:center;
    gap:10px;
  }
  .search-wrap {
    position:relative;
    width:260px; display:flex;
    align-items:center;
  }
  .search-wrap i {
    position:absolute;
    right:13px; top:0;
    bottom:0; margin:auto;
    height:fit-content;
    color:#94a3b8;
    font-size:13px;
    pointer-events:none;
  }
  .search-input {
    width:100%; 
    height:36px; 
    padding:0 12px 0 34px;
    border:1.5px solid #e2e8f0; 
    border-radius:7px;
    font-size:13px; 
    font-family:'DM Sans',sans-serif;
    color:#0d2137; 
    outline:none; 
    transition:border-color 0.2s;
    box-sizing:border-box;
  }
  .search-input:focus { border-color:#1e4a72; }

  .total-badge {
    background:#f1f5f9; border:1px solid #e2e8f0; border-radius:20px;
    padding:4px 12px; font-size:12px; font-weight:600; color:#475569;
    white-space:nowrap;
  }

  .table-card {
    margin:20px 24px;
    background:#fff;
    border:1px solid #e2e8f0;
    border-radius:10px;
    box-shadow:0 2px 8px rgba(0,0,0,0.05);
    overflow:hidden;
  }

  .arch-table { width:100%; border-collapse:collapse; font-family:'DM Sans',sans-serif; }
  .arch-table th {
    background:#f8fafc; color:#64748b; font-size:10.5px; font-weight:600;
    letter-spacing:0.5px; text-transform:uppercase; padding:10px 16px;
    border-bottom:1px solid #e2e8f0; white-space:nowrap; text-align:left;
  }
  .arch-table td {
    padding:11px 16px; font-size:13px; color:#0d2137;
    border-bottom:1px solid #f1f5f9; vertical-align:middle;
  }
  .arch-table tbody tr:hover { background:#f8fafc; }
  .arch-table tbody tr:last-child td { border-bottom:none; }

  .reason-cell { max-width:200px; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; color:#64748b; font-size:12.5px; }

  .date-cell { color:#94a3b8; font-size:12px; white-space:nowrap; }

  .btn-view {
    background:#dbeafe; color:#1e40af; border:none; border-radius:6px;
    padding:4px 10px; font-size:11.5px; font-weight:600; cursor:pointer;
    text-decoration:none; display:inline-flex; align-items:center; gap:4px; transition:background 0.15s;
  }
  .btn-view:hover { background:#bfdbfe; color:#1e40af; text-decoration:none; }

  .btn-restore {
    background:#dcfce7; color:#166534; border:none; border-radius:6px;
    padding:4px 10px; font-size:11.5px; font-weight:600; cursor:pointer;
    text-decoration:none; display:inline-flex; align-items:center; gap:4px; transition:background 0.15s;
  }
  .btn-restore:hover { background:#bbf7d0; color:#166534; text-decoration:none; }

  .btn-purge-row {
    background:#fee2e2; color:#991b1b; border:none; border-radius:6px;
    padding:4px 10px; font-size:11.5px; font-weight:600; cursor:pointer;
    display:inline-flex; align-items:center; gap:4px; transition:background 0.15s;
  }
  .btn-purge-row:hover { background:#fecaca; }

  .empty-state { text-align:center; padding:52px 20px; }
  .empty-icon { width:60px; height:60px; background:#f1f5f9; border-radius:50%; display:flex; align-items:center; justify-content:center; font-size:24px; color:#94a3b8; margin:0 auto 14px; }
  .empty-title { font-size:15px; font-weight:600; color:#0d2137; margin-bottom:4px; }
  .empty-sub   { font-size:13px; color:#94a3b8; }
</style>
</head>
<body>

<?php include '../../../includes/sidebar.php'; ?>

<div class="content">
  <?php include '../../../includes/topbar.php'; ?>

  <!-- Page Header -->
  <div class="page-header">
    <div>
      <h4><i class="bi bi-archive" style="font-size:18px;margin-right:6px;"></i>Archived Beneficiaries</h4>
      <p>Records that have been archived from the active list</p>
    </div>
    <a href="../../beneficiary.php" class="btn-back">
      <i class="bi bi-arrow-left"></i> Back to List
    </a>

  </div>

  <!-- Filter Bar -->
  <div class="filter-bar">
    <div class="filter-bar-left">
      <div class="search-wrap">
        <i class="bi bi-search"></i>
        <input type="text" id="archSearch" class="search-input" placeholder="Search archived beneficiaries..." value="<?= htmlspecialchars($search) ?>">
      </div>
    </div>
    <div class="total-badge">
      <i class="bi bi-archive" style="font-size:11px;"></i>
      <?= $total ?> archived
    </div>
  </div>

  <!-- Table -->
  <div class="table-card">
    <?php if ($result->num_rows > 0): ?>
    <table class="arch-table">
      <thead>
        <tr>
          <th>Name</th>
          <th>Barangay</th>
          <th>Reason</th>
          <th>Date Archived</th>
          <th>Action</th>
        </tr>
      </thead>
      <tbody>
        <?php while ($row = $result->fetch_assoc()):
          $archDate = !empty($row['archived_at']) ? date('M j, Y', strtotime($row['archived_at'])) : '—';
        ?>
        <tr>
          <td style="font-weight:500;"><?= htmlspecialchars($row['name']) ?></td>
          <td><?= htmlspecialchars($row['barangay'] ?? '—') ?></td>
          <td>
            <div class="reason-cell" title="<?= htmlspecialchars($row['archived_reason'] ?? '') ?>">
              <?= htmlspecialchars($row['archived_reason'] ?? '—') ?>
            </div>
          </td>
          <td class="date-cell"><?= $archDate ?></td>
          <td style="white-space:nowrap; display:flex; gap:6px;">
            <a href="../../../pages/beneficiary/view_beneficiary_info.php?id=<?= $row['beneficiary_id'] ?>" class="btn-view">
              <i class="bi bi-eye"></i> View
            </a>
            <a href="restore_beneficiary.php?id=<?= $row['beneficiary_id'] ?>"
               class="btn-restore"
               onclick="return confirm('Restore this beneficiary to active status?');">
              <i class="bi bi-arrow-counterclockwise"></i> Restore
            </a>
            <button class="btn-purge-row"
                    onclick="confirmPurgeOne(<?= $row['beneficiary_id'] ?>, '<?= htmlspecialchars(addslashes($row['name'])) ?>')">
              <i class="bi bi-trash3"></i> Purge
            </button>
          </td>
        </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
    <?php else: ?>
    <div class="empty-state">
      <div class="empty-icon"><i class="bi bi-archive"></i></div>
      <div class="empty-title">No archived beneficiaries</div>
      <div class="empty-sub"><?= $search ? 'No results match your search.' : 'All beneficiaries are currently active.' ?></div>
    </div>
    <?php endif; ?>
  </div>

</div>

<script>
let searchTimer;

document.getElementById('archSearch').addEventListener('input', function(){
    clearTimeout(searchTimer);
    const q = encodeURIComponent(this.value);
    searchTimer = setTimeout(() => {
        window.location.href = 'archived_beneficiaries.php?search=' + q;
    }, 400);
});
</script>
<!-- PURGE SINGLE RECORD MODAL -->
<div class="purge-overlay" id="purgeOverlay">
  <div class="purge-modal">
    <div class="purge-modal-header">
      <div class="purge-modal-icon"><i class="bi bi-trash3-fill"></i></div>
      <div>
        <div class="purge-modal-title">Purge Record</div>
        <div class="purge-modal-sub">This action is permanent and cannot be undone</div>
      </div>
    </div>
    <div class="purge-modal-body">
      <div class="purge-warning-box">
        <i class="bi bi-exclamation-triangle-fill"></i>
        <span>You are about to permanently delete all data for:</span>
      </div>
      <div class="purge-count-box">
        <span class="purge-count-label">Beneficiary</span>
        <span id="purgeTargetName" style="font-size:14px;font-weight:700;color:#0d2137;font-family:'DM Sans',sans-serif;"></span>
      </div>
      <div class="purge-modal-footer">
        <button class="btn-purge-cancel" onclick="closePurge()">Cancel</button>
        <button class="btn-purge-confirm" id="btnPurgeConfirm" onclick="executePurge()">
          <i class="bi bi-trash3"></i> Confirm Purge
        </button>
      </div>
    </div>
  </div>
</div>

<script>
let purgeTargetId = null;

function confirmPurgeOne(id, name){
    purgeTargetId = id;
    document.getElementById('purgeTargetName').textContent = name;
    document.getElementById('purgeOverlay').classList.add('open');
}

function closePurge(){
    document.getElementById('purgeOverlay').classList.remove('open');
    purgeTargetId = null;
}

function executePurge(){
    if (!purgeTargetId) return;
    const btn = document.getElementById('btnPurgeConfirm');
    btn.disabled = true;
    btn.innerHTML = '<i class="bi bi-hourglass-split"></i> Purging...';

    fetch('purge_archived.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: 'id=' + purgeTargetId
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            btn.innerHTML = '<i class="bi bi-check-circle"></i> Done!';
            setTimeout(() => { window.location.reload(); }, 800);
        } else {
            alert('Error: ' + data.message);
            btn.disabled = false;
            btn.innerHTML = '<i class="bi bi-trash3"></i> Confirm Purge';
        }
    })
    .catch(() => {
        alert('Request failed. Please try again.');
        btn.disabled = false;
        btn.innerHTML = '<i class="bi bi-trash3"></i> Confirm Purge';
    });
}

document.getElementById('purgeOverlay').addEventListener('click', function(e){
    if (e.target === this) closePurge();
});
</script>
</body>
</html>
