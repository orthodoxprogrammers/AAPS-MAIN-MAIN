<?php
$username = $_SESSION['username'] ?? 'Admin';
$role     = $_SESSION['role']     ?? '';
$initial  = strtoupper(substr($username, 0, 1));

// Calculate root path - works on Windows and Linux
$scriptDir   = rtrim(str_replace(DIRECTORY_SEPARATOR, '/', dirname($_SERVER['SCRIPT_FILENAME'])), '/');
$projectRoot = rtrim(str_replace(DIRECTORY_SEPARATOR, '/', dirname(dirname(__FILE__))), '/');
$relative    = ltrim(str_replace($projectRoot, '', $scriptDir), '/');
$depth       = ($relative === '') ? 0 : (substr_count($relative, '/') + 1);
$root        = str_repeat('../', $depth);

$currentPage = basename($_SERVER['PHP_SELF']);
$pageNames = [
    'dashboard.php'              => 'Dashboard',
    'beneficiary.php'            => 'Beneficiary List',
    'add_beneficiary.php'        => 'Add Beneficiary',
    'edit_beneficiary.php'       => 'Edit Beneficiary',
    'view_beneficiary_info.php'  => 'Beneficiary Profile',
    'archived_beneficiaries.php' => 'Archived Beneficiaries',
    'print_beneficiaries.php'    => 'Print List',
    'barangay_list.php'          => 'Barangay List',
    'account.php'                => 'My Account',
];
$pageTitle = $pageNames[$currentPage] ?? 'AAPSystem';
?>
<style>
  .topbar {
    position: fixed !important;
    top: 0 !important;
    left: 240px !important;
    right: 0 !important;
    height: 56px !important;
    background: #163552 !important;
    display: flex !important;
    align-items: center !important;
    justify-content: space-between !important;
    padding: 0 24px !important;
    z-index: 999 !important;
    box-shadow: 0 2px 8px rgba(0,0,0,0.2) !important;
    border-bottom: 1px solid rgba(255,255,255,0.06) !important;
    font-family: 'DM Sans', 'Segoe UI', sans-serif !important;
  }

  .tb-title {
    font-size: 13.5px !important;
    font-weight: 500 !important;
    color: rgba(255,255,255,0.75) !important;
    letter-spacing: 0.3px !important;
  }

  .tb-user {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
  }

  .tb-avatar {
    width: 34px !important;
    height: 34px !important;
    border-radius: 50% !important;
    background: #c8a44a !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-size: 14px !important;
    font-weight: 700 !important;
    color: #0d2137 !important;
    flex-shrink: 0 !important;
    border: 2px solid #c8a44a !important;
  }
  .tb-avatar img {
    width: 100% !important;
    height: 100% !important;
    object-fit: cover !important;
    border-radius: 50% !important;
  }

  .tb-info { line-height: 1.2 !important; }

  .tb-username {
    display: block !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    color: #ffffff !important;
  }

  .tb-role {
    display: block !important;
    font-size: 10px !important;
    color: #c8a44a !important;
    font-weight: 500 !important;
    text-transform: uppercase !important;
    letter-spacing: 0.5px !important;
  }
</style>

<div class="topbar">
  <div class="tb-title"><?= htmlspecialchars($pageTitle) ?></div>
  <div class="tb-user">
    <div class="tb-avatar"><img src="<?= $root ?>assets/img/mswdo_lidlidda_logo.png" alt=""></div>
    <div class="tb-info">
      <span class="tb-username"><?= strtoupper(htmlspecialchars($username)) ?></span>
      <span class="tb-role">MSWDO &middot; Lidlidda</span>
    </div>
  </div>
</div>