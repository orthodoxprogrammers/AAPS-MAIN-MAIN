<?php
session_start();
include __DIR__ . '/../../../config/db.php';

if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'MSWDO') {
    header("Location: ../../../login.php");
    exit();
}

if (!isset($_GET['id'])) die("Invalid request.");
$id = (int)$_GET['id'];

$stmt = $conn->prepare("SELECT CONCAT(last_name,', ',first_name,' ',IFNULL(middle_name,'')) AS name FROM beneficiaries WHERE beneficiary_id=? AND status='active'");
$stmt->bind_param("i", $id);
$stmt->execute();
$beneficiary = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$beneficiary) die("Beneficiary not found or already archived.");
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Archive Beneficiary — AAPS</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@300;400;500;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="../../../css/bootstrap.min.css">
<link rel="stylesheet" href="../../../css/bootstrap-icons-1.11.0/bootstrap-icons.css">
<style>
  body { background:#f4f7fa; font-family:'DM Sans',sans-serif; min-height:100vh; display:flex; align-items:center; justify-content:center; padding:20px; }
  .archive-card { background:#fff; border-radius:14px; box-shadow:0 4px 24px rgba(0,0,0,0.10); width:100%; max-width:480px; overflow:hidden; }
  .archive-header { background:linear-gradient(135deg,#7f1d1d,#dc2626); padding:24px 28px 20px; }
  .archive-header h5 { color:#fff; font-size:17px; font-weight:700; margin:0 0 4px; }
  .archive-header p  { color:rgba(255,255,255,0.7); font-size:12px; margin:0; }
  .archive-body { padding:28px; }
  .bene-name-box { background:#fef2f2; border:1px solid #fecaca; border-radius:8px; padding:12px 16px; margin-bottom:20px; display:flex; align-items:center; gap:10px; }
  .bene-name-box i { color:#dc2626; font-size:18px; }
  .bene-name-box span { font-size:14px; font-weight:600; color:#7f1d1d; }
  .field-label { font-size:11px; font-weight:600; text-transform:uppercase; letter-spacing:0.4px; color:#64748b; margin-bottom:6px; display:block; }
  .reason-input { width:100%; border:1.5px solid #e2e8f0; border-radius:8px; padding:10px 14px; font-size:13.5px; font-family:'DM Sans',sans-serif; color:#0d2137; resize:vertical; min-height:100px; outline:none; transition:border-color 0.2s; }
  .reason-input:focus { border-color:#dc2626; box-shadow:0 0 0 3px rgba(220,38,38,0.08); }
  .btn-archive { width:100%; height:44px; background:linear-gradient(135deg,#b91c1c,#dc2626); border:none; border-radius:8px; color:#fff; font-family:'DM Sans',sans-serif; font-size:14px; font-weight:600; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:7px; transition:all 0.2s; box-shadow:0 3px 10px rgba(220,38,38,0.25); margin-bottom:10px; }
  .btn-archive:hover { transform:translateY(-1px); box-shadow:0 5px 16px rgba(220,38,38,0.35); }
  .btn-cancel { width:100%; height:44px; background:#f1f5f9; border:none; border-radius:8px; color:#475569; font-family:'DM Sans',sans-serif; font-size:14px; font-weight:500; cursor:pointer; transition:background 0.2s; text-decoration:none; display:flex; align-items:center; justify-content:center; gap:7px; }
  .btn-cancel:hover { background:#e2e8f0; color:#0d2137; text-decoration:none; }
</style>
</head>
<body>
<div class="archive-card">
  <div class="archive-header">
    <h5><i class="bi bi-archive"></i> Archive Beneficiary</h5>
    <p>This record will be moved to the archive. You can restore it later.</p>
  </div>
  <div class="archive-body">
    <div class="bene-name-box">
      <i class="bi bi-person-fill"></i>
      <span><?= htmlspecialchars($beneficiary['name']) ?></span>
    </div>
    <form method="POST" action="process_archive_beneficiary.php">
      <input type="hidden" name="beneficiary_id" value="<?= $id ?>">
      <div class="mb-4">
        <label class="field-label">Reason for Archiving <span style="color:#dc2626;">*</span></label>
        <textarea name="reason" class="reason-input" required placeholder="Enter the reason for archiving this beneficiary record..."></textarea>
      </div>
      <button type="submit" class="btn-archive">
        <i class="bi bi-archive"></i> Confirm Archive
      </button>
      <a href="../beneficiary.php" class="btn-cancel">
        <i class="bi bi-x-circle"></i> Cancel
      </a>
    </form>
  </div>
</div>
</body>
</html>
