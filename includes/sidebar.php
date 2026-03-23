<?php
$currentPage = basename($_SERVER['PHP_SELF']);

$scriptDir   = rtrim(str_replace(DIRECTORY_SEPARATOR, '/', dirname($_SERVER['SCRIPT_FILENAME'])), '/');
$projectRoot = rtrim(str_replace(DIRECTORY_SEPARATOR, '/', dirname(__FILE__)), '/');
$projectRoot = rtrim(str_replace(DIRECTORY_SEPARATOR, '/', dirname(dirname(__FILE__))), '/');
$relative    = ltrim(str_replace($projectRoot, '', $scriptDir), '/');
$depth       = ($relative === '') ? 0 : (substr_count($relative, '/') + 1);
$root        = str_repeat('../', $depth);

$beneficiaryPages = ['beneficiary.php','view_beneficiary_info.php','edit_beneficiary.php','add_beneficiary.php','archived_beneficiaries.php'];
$isBeneficiarySection = in_array($currentPage, $beneficiaryPages);

function isActive($pages) {
    global $currentPage;
    return in_array($currentPage, (array)$pages) ? 'active' : '';
}
?>
<style>
  .sidebar {
    position: fixed !important;
    left: 0 !important;
    top: 0 !important;
    height: 100vh !important;
    width: 240px !important;
    background: #0d2137 !important;
    display: flex !important;
    flex-direction: column !important;
    z-index: 1000 !important;
    box-shadow: 2px 0 12px rgba(0,0,0,0.25) !important;
    overflow: hidden !important;
    font-family: 'DM Sans', 'Segoe UI', sans-serif !important;
  }

  .sidebar-brand {
    padding: 0 16px 0 !important;
    border-bottom: 1px solid rgba(255,255,255,0.08) !important;
  }

  .sb-icon {
    width: 150px !important;
  }
  .sb-icon img {
    width: 100% !important;
    height: 100% !important;
  }

  .sidebar-nav {
    flex: 1 !important;
    padding: 12px 10px !important;
    overflow-y: auto !important;
    overflow-x: hidden !important;
  }

  .sidebar-nav::-webkit-scrollbar { width: 3px; }
  .sidebar-nav::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 2px; }

  .sb-section {
    font-size: 9px !important;
    font-weight: 600 !important;
    letter-spacing: 1.5px !important;
    text-transform: uppercase !important;
    color: rgba(255,255,255,0.3) !important;
    padding: 10px 10px 5px !important;
    display: block !important;
  }

  .sb-link {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    padding: 9px 12px !important;
    border-radius: 7px !important;
    color: rgba(255,255,255,0.6) !important;
    text-decoration: none !important;
    font-size: 13px !important;
    font-weight: 400 !important;
    margin-bottom: 2px !important;
    white-space: nowrap !important;
    position: relative !important;
    transition: all 0.2s !important;
    cursor: pointer !important;
  }

  .sb-link i.sb-icon-main {
    font-size: 15px !important;
    width: 18px !important;
    text-align: center !important;
    flex-shrink: 0 !important;
  }

  .sb-link:hover {
    background: rgba(255,255,255,0.08) !important;
    color: #ffffff !important;
    text-decoration: none !important;
  }

  .sb-link.active {
    background: rgba(200,164,74,0.15) !important;
    color: #e8c870 !important;
    font-weight: 500 !important;
  }

  .sb-link.active::before {
    content: '' !important;
    position: absolute !important;
    left: 0 !important;
    top: 20% !important;
    bottom: 20% !important;
    width: 3px !important;
    background: #c8a44a !important;
    border-radius: 0 2px 2px 0 !important;
  }

  /* Accordion parent */
  .sb-parent {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    padding: 9px 12px !important;
    border-radius: 7px !important;
    color: rgba(255,255,255,0.6) !important;
    font-size: 13px !important;
    font-weight: 400 !important;
    margin-bottom: 2px !important;
    cursor: pointer !important;
    transition: all 0.2s !important;
    user-select: none !important;
    position: relative !important;
  }

  .sb-parent:hover {
    background: rgba(255,255,255,0.08) !important;
    color: #ffffff !important;
  }

  .sb-parent.open {
    background: rgba(255,255,255,0.05) !important;
    color: #ffffff !important;
  }

  .sb-parent.section-active {
    color: #e8c870 !important;
  }

  .sb-parent i.sb-icon-main {
    font-size: 15px !important;
    width: 18px !important;
    text-align: center !important;
    flex-shrink: 0 !important;
  }

  .sb-chevron {
    margin-left: auto !important;
    font-size: 10px !important;
    transition: transform 0.25s !important;
    color: rgba(255,255,255,0.3) !important;
  }

  .sb-parent.open .sb-chevron {
    transform: rotate(90deg) !important;
    color: rgba(255,255,255,0.5) !important;
  }

  /* Submenu */
  .sb-submenu {
    overflow: hidden !important;
    max-height: 0 !important;
    transition: max-height 0.3s ease !important;
    padding-left: 14px !important;
  }

  .sb-submenu.open {
    max-height: 200px !important;
  }

  .sb-sub-link {
    display: flex !important;
    align-items: center !important;
    gap: 9px !important;
    padding: 7px 12px !important;
    border-radius: 6px !important;
    color: rgba(255,255,255,0.5) !important;
    text-decoration: none !important;
    font-size: 12.5px !important;
    margin-bottom: 1px !important;
    position: relative !important;
    transition: all 0.2s !important;
    white-space: nowrap !important;
  }

  .sb-sub-link::before {
    content: '' !important;
    width: 5px !important;
    height: 5px !important;
    border-radius: 50% !important;
    background: rgba(255,255,255,0.2) !important;
    flex-shrink: 0 !important;
    transition: background 0.2s !important;
  }

  .sb-sub-link:hover {
    background: rgba(255,255,255,0.06) !important;
    color: #ffffff !important;
    text-decoration: none !important;
  }

  .sb-sub-link:hover::before {
    background: rgba(255,255,255,0.5) !important;
  }

  .sb-sub-link.active {
    color: #e8c870 !important;
    font-weight: 500 !important;
  }

  .sb-sub-link.active::before {
    background: #c8a44a !important;
  }

  .sb-divider {
    height: 1px !important;
    background: rgba(255,255,255,0.07) !important;
    margin: 6px 10px !important;
  }

  .sidebar-footer {
    padding: 10px !important;
    border-top: 1px solid rgba(255,255,255,0.08) !important;
    flex-shrink: 0 !important;
  }

  .sb-logout {
    display: flex !important;
    align-items: center !important;
    gap: 10px !important;
    padding: 9px 12px !important;
    border-radius: 7px !important;
    color: rgba(255,255,255,0.45) !important;
    text-decoration: none !important;
    font-size: 13px !important;
    transition: all 0.2s !important;
    width: 100% !important;
    background: none !important;
    border: none !important;
    cursor: pointer !important;
  }

  .sb-logout:hover {
    background: rgba(224,82,82,0.15) !important;
    color: #fca5a5 !important;
    text-decoration: none !important;
  }

  .sb-logout i { font-size: 15px !important; width: 18px !important; text-align: center !important; }

  .content {
    margin-left: 240px !important;
    padding-top: 56px !important;
    min-height: 100vh !important;
  }
</style>

<div class="sidebar">

  <!-- Brand -->
  <div class="sidebar-brand">
    <div class="sb-icon"><img src="<?= $root ?>assets/img/AAPS LOGO.png" alt="Logo"></div>
  </div>

  <nav class="sidebar-nav">

    <span class="sb-section">Menu</span>

    <a href="<?= $root ?>dashboard.php" class="sb-link <?= isActive('dashboard.php') ?>">
      <i class="bi bi-speedometer2 sb-icon-main"></i>
      <span>Dashboard</span>
    </a>

    <div class="sb-divider"></div>
    <span class="sb-section">Management</span>

    <!-- Beneficiaries accordion -->
    <div class="sb-parent <?= $isBeneficiarySection ? 'open section-active' : '' ?>" id="benParent" onclick="toggleAccordion()">
      <i class="bi bi-people sb-icon-main"></i>
      <span>Beneficiaries</span>
      <i class="bi bi-chevron-right sb-chevron"></i>
    </div>

    <div class="sb-submenu <?= $isBeneficiarySection ? 'open' : '' ?>" id="benSubmenu">
      <a href="<?= $root ?>pages/beneficiary/beneficiary.php" class="sb-sub-link <?= isActive('beneficiary.php') ?>">
        Beneficiary List
      </a>
      <a href="<?= $root ?>pages/beneficiary/add_beneficiary.php" class="sb-sub-link <?= isActive('add_beneficiary.php') ?>">
        Add Beneficiary
      </a>
      <a href="<?= $root ?>pages/beneficiary/archive/archived_beneficiaries.php" class="sb-sub-link <?= isActive('archived_beneficiaries.php') ?>">
        Archived
      </a>
    </div>

    <a href="<?= $root ?>barangay_list.php" class="sb-link <?= isActive('barangay_list.php') ?>">
      <i class="bi bi-geo-alt sb-icon-main"></i>
      <span>Barangay List</span>
    </a>

    <div class="sb-divider"></div>
    <span class="sb-section">System</span>

    <a href="<?= $root ?>account.php" class="sb-link <?= isActive('account.php') ?>">
      <i class="bi bi-person-circle sb-icon-main"></i>
      <span>My Account</span>
    </a>

  </nav>

  <div class="sidebar-footer">
    <a href="<?= $root ?>logout.php" class="sb-logout">
      <i class="bi bi-box-arrow-right"></i>
      <span>Logout</span>
    </a>
  </div>

</div>

<script>
function toggleAccordion(){
    const parent  = document.getElementById('benParent');
    const submenu = document.getElementById('benSubmenu');
    const isOpen  = submenu.classList.contains('open');
    submenu.classList.toggle('open', !isOpen);
    parent.classList.toggle('open', !isOpen);
    sessionStorage.setItem('benMenuOpen', !isOpen ? '1' : '0');
}

window.addEventListener('DOMContentLoaded', function(){
    const parent  = document.getElementById('benParent');
    const submenu = document.getElementById('benSubmenu');
    if (submenu.classList.contains('open')) {
        sessionStorage.setItem('benMenuOpen', '1');
        return;
    }
    if (sessionStorage.getItem('benMenuOpen') === '1') {
        submenu.classList.add('open');
        parent.classList.add('open');
    }
});
</script>
