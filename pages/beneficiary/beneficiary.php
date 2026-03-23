<?php
session_start();
include '../../config/db.php';

if (!isset($_SESSION['user_id']) || !isset($_SESSION['role']) || $_SESSION['role'] !== 'MSWDO') {
    header("Location: ../../login.php");
    exit();
}

/* FETCH BARANGAYS */
$barangays = [];
$bResult = mysqli_query($conn, "SELECT DISTINCT barangay FROM beneficiaries WHERE status='active' AND barangay != '' ORDER BY barangay ASC");
while ($bRow = mysqli_fetch_assoc($bResult)) $barangays[] = $bRow['barangay'];

/* FETCH SECTORS */
$sectors = [];
$sResult = mysqli_query($conn, "SELECT DISTINCT sector_name FROM beneficiary_sectors ORDER BY sector_name ASC");
while ($sRow = mysqli_fetch_assoc($sResult)) $sectors[] = $sRow['sector_name'];

/* FETCH SUBCATEGORIES */
$subcategories = [];
$scResult = mysqli_query($conn, "SELECT DISTINCT subcategory_name FROM beneficiary_subcategories ORDER BY subcategory_name ASC");
while ($scRow = mysqli_fetch_assoc($scResult)) $subcategories[] = $scRow['subcategory_name'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Beneficiaries - MSWDO</title>
  <link rel="stylesheet" href="../../css/bootstrap.min.css">
  <link rel="stylesheet" href="../../css/bootstrap-icons-1.11.0/bootstrap-icons.css">
  <link rel="stylesheet" href="../../css/style.css">
  <script src="../../js/jquery-4.0.0.min.js"></script>
  <script src="../../js/bootstrap.bundle.min.js"></script>
  <style>
    #sectorMenu {
      max-height:250px;
      overflow-y:auto;
    }
    #sectorMenu .dropdown-item {
      font-size:10px;
      padding:4px 10px; }
    #sectorMenu .dropdown-item.active {
      background:#e8f0fe;
      color:#0d6efd;
      font-weight:600;
    }
    #advancedFilters {
      background:#f8f9fa;
      border:1px solid #dee2e6;
      border-radius:6px;
      padding:10px 14px;
      margin-bottom:10px;
    }
    .filter-badge {
      font-size:10px;
      vertical-align:middle;
      }
  </style>
</head>
<body>
  <div class="content">
    <?php include '../../includes/topbar.php'; ?>
    <?php include '../../includes/sidebar.php'; ?>

    <div class="container-fluid mt-3">

      <div class="d-flex justify-content-between align-items-center mb-2">
        <h4>Beneficiary List</h4>
        <div class="d-flex gap-2">
          <a href="add_beneficiary.php" class="btn btn-primary btn-sm">
            <i class="bi bi-person-plus"></i> Add Beneficiary
          </a>
          <button id="btnExport" class="btn btn-secondary btn-sm">
            <i class="bi bi-download"></i> Export CSV
          </button>
          <button id="btnPrint" class="btn btn-secondary btn-sm">
            <i class="bi bi-printer"></i> Print List
          </button>
        </div>
      </div>

      <!-- ALERTS -->
      <?php if(isset($_GET['success'])): ?>
      <div class="alert alert-success alert-dismissible fade show">
        <i class="bi bi-check-circle"></i> Beneficiary successfully added.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>
      <?php if(isset($_GET['duplicate'])): ?>
      <div class="alert alert-warning alert-dismissible fade show">
        <i class="bi bi-exclamation-triangle"></i>
        Warning: A beneficiary with the same name already exists. Please verify to avoid duplicates.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
      <?php endif; ?>

      <div class="card shadow p-3">

        <!-- ROW 1: MAIN FILTERS -->
        <div class="row g-2 mb-2 align-items-end">

          <!-- Search -->
          <div class="col-md-4">
            <input type="text" id="search" placeholder="Search name or barangay..." class="form-control form-control-sm">
          </div>

          <!-- Barangay -->
          <div class="col-md-2">
            <select id="barangay" class="form-control form-control-sm">
              <option value="">All Barangays</option>
              <?php foreach($barangays as $b): ?>
              <option value="<?= htmlspecialchars($b) ?>"><?= htmlspecialchars($b) ?></option>
              <?php endforeach; ?>
            </select>
          </div>

          <!-- Sector/Subcategory dropdown -->
          <div class="col-md-2">
            <div class="dropdown w-100">
              <button class="sectBTN btn btn-outline-secondary btn-sm dropdown-toggle w-100 text-start"
                      type="button" id="sectorDropdown" data-bs-toggle="dropdown">
                Select Sectors
              </button>
              <ul class="dropdown-menu p-2" id="sectorMenu" style="min-width:280px;">
                <li class="dropdown-header fw-bold">Sectors</li>
                <?php foreach($sectors as $sectorName): ?>
                <li>
                  <a class="dropdown-item sector-item" href="#" data-value="<?= htmlspecialchars($sectorName) ?>">
                    <?= htmlspecialchars($sectorName) ?>
                  </a>
                </li>
                <?php endforeach; ?>
                <li><hr class="dropdown-divider"></li>
                <li class="dropdown-header fw-bold">Sub Categories</li>
                <?php foreach($subcategories as $sub): ?>
                <li>
                  <a class="dropdown-item sector-item" href="#" data-value="<?= htmlspecialchars($sub) ?>">
                    <?= htmlspecialchars($sub) ?>
                  </a>
                </li>
                <?php endforeach; ?>
              </ul>
            </div>
          </div>

          <!-- Sort -->
          <div class="col-md-1">
            <select id="sortBy" class="form-control form-control-sm">
              <option value="">Sort By</option>
              <option value="az">Name A-Z</option>
              <option value="za">Name Z-A</option>
              <option value="high_priority">High Priority</option>
              <option value="low_priority">Low Priority</option>
              <option value="age_asc">Age (Young → Old)</option>
              <option value="age_desc">Age (Old → Young)</option>
            </select>
          </div>

          <!-- Advanced Filters Toggle -->
          <div class="col-md-3 d-flex justify-content-end">
            <button class="btn btn-outline-primary btn-sm" type="button" id="toggleAdvanced">
              <i class="bi bi-funnel"></i> Filters
              <span class="badge bg-primary ms-1 filter-badge d-none" id="filterCount">0</span>
            </button>
            <button class="btn btn-outline-danger btn-sm ms-2 d-none" id="btnClearFilters">
              <i class="bi bi-x-circle"></i> Clear
            </button>
          </div>

        </div>

        <!-- ROW 2: ADVANCED FILTERS (collapsible) -->
        <div id="advancedFilters" class="d-none">
          <div class="row g-2 align-items-end">

            <div class="col-md-1">
              <label class="form-label mb-0" style="font-size:11px;">Min Income</label>
              <input type="number" id="income_from" class="form-control form-control-sm" placeholder="₱">
            </div>
            <div class="col-md-1">
              <label class="form-label mb-0" style="font-size:11px;">Max Income</label>
              <input type="number" id="income_to" class="form-control form-control-sm" placeholder="₱">
            </div>
            <div class="col-md-1">
              <label class="form-label mb-0" style="font-size:11px;">Min Age</label>
              <input type="number" id="age_from" class="form-control form-control-sm" placeholder="0">
            </div>
            <div class="col-md-1">
              <label class="form-label mb-0" style="font-size:11px;">Max Age</label>
              <input type="number" id="age_to" class="form-control form-control-sm" placeholder="99">
            </div>
            <div class="col-md-1">
              <label class="form-label mb-0" style="font-size:11px;">Sex</label>
              <select id="sex_filter" class="form-control form-control-sm">
                <option value="">All</option>
                <option value="Male">Male</option>
                <option value="Female">Female</option>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label mb-0" style="font-size:11px;">Civil Status</label>
              <select id="civil" class="form-control form-control-sm">
                <option value="">All</option>
                <option value="Single">Single</option>
                <option value="Married">Married</option>
                <option value="Widowed">Widowed</option>
                <option value="Separated">Separated</option>
                <option value="Annulled">Annulled</option>
              </select>
            </div>
            <div class="col-md-1">
              <label class="form-label mb-0" style="font-size:11px;">4Ps</label>
              <select id="fourps" class="form-control form-control-sm">
                <option value="">All</option>
                <option value="1">Yes</option>
                <option value="0">No</option>
              </select>
            </div>
            <div class="col-md-2">
              <label class="form-label mb-0" style="font-size:11px;">PhilHealth</label>
              <select id="philhealth" class="form-control form-control-sm">
                <option value="">All</option>
                <option value="1">Member</option>
                <option value="0">Not Member</option>
              </select>
            </div>

          </div>
        </div>

        <!-- TABLE -->
        <div id="beneficiaryTable"></div>

      </div>
    </div>
  </div>

  <script>
    let selectedSectors = [];

    /* ── SECTOR DROPDOWN ── */
    $(document).on('click', '.sector-item', function(e){
        e.preventDefault();
        e.stopPropagation();
        let value = $(this).data('value');
        if (selectedSectors.includes(value)) {
            selectedSectors = selectedSectors.filter(v => v !== value);
            $(this).removeClass('active');
        } else {
            selectedSectors.push(value);
            $(this).addClass('active');
        }
        updateSectorButton();
        triggerLoad();
    });

    function updateSectorButton(){
        if (selectedSectors.length === 0) {
            $('#sectorDropdown').text('Select Sectors');
        } else if (selectedSectors.length === 1) {
            $('#sectorDropdown').text(selectedSectors[0]);
        } else {
            $('#sectorDropdown').text(selectedSectors.length + ' Sectors Selected');
        }
    }

    /* ── ADVANCED FILTERS TOGGLE ── */
    $('#toggleAdvanced').on('click', function(){
        $('#advancedFilters').toggleClass('d-none');
        let icon = $('#advancedFilters').hasClass('d-none') ? 'bi-funnel' : 'bi-funnel-fill';
        $(this).find('i').attr('class', 'bi ' + icon);
    });

    /* ── ACTIVE FILTER COUNT BADGE ── */
    function updateFilterBadge(){
        let count = 0;
        if ($('#income_from').val()) count++;
        if ($('#income_to').val()) count++;
        if ($('#age_from').val()) count++;
        if ($('#age_to').val()) count++;
        if ($('#sex_filter').val()) count++;
        if ($('#civil').val()) count++;
        if ($('#fourps').val()) count++;
        if ($('#philhealth').val()) count++;

        if (count > 0) {
            $('#filterCount').text(count).removeClass('d-none');
            $('#btnClearFilters').removeClass('d-none');
            if ($('#advancedFilters').hasClass('d-none')){
                $('#advancedFilters').removeClass('d-none');
                $('#toggleAdvanced i').attr('class', 'bi bi-funnel-fill');
            }
        } else {
            $('#filterCount').addClass('d-none');
            $('#btnClearFilters').addClass('d-none');
        }
    }

    /* ── CLEAR ALL FILTERS ── */
    $('#btnClearFilters').on('click', function(){
        $('#search,#income_from,#income_to,#age_from,#age_to').val('');
        $('#barangay,#sex_filter,#civil,#fourps,#philhealth,#sortBy').val('');
        selectedSectors = [];
        $('.sector-item').removeClass('active');
        updateSectorButton();
        updateFilterBadge();
        sessionStorage.clear();
        triggerLoad();
    });

    /* ── SAVE / LOAD FILTERS FROM SESSION STORAGE ── */
    function saveFilters(){
        sessionStorage.setItem('search',    $('#search').val());
        sessionStorage.setItem('barangay',  $('#barangay').val());
        sessionStorage.setItem('sector',    JSON.stringify(selectedSectors));
        sessionStorage.setItem('income_from',$('#income_from').val());
        sessionStorage.setItem('income_to',  $('#income_to').val());
        sessionStorage.setItem('age_from',   $('#age_from').val());
        sessionStorage.setItem('age_to',     $('#age_to').val());
        sessionStorage.setItem('sex_filter', $('#sex_filter').val());
        sessionStorage.setItem('civil',      $('#civil').val());
        sessionStorage.setItem('fourps',     $('#fourps').val());
        sessionStorage.setItem('philhealth', $('#philhealth').val());
        sessionStorage.setItem('sort',       $('#sortBy').val());
    }

    function loadSavedFilters(){
        let fields = ['search','barangay','income_from','income_to','age_from','age_to','sex_filter','civil','fourps','philhealth','sort'];
        fields.forEach(function(key){
            let val = sessionStorage.getItem(key);
            if (val) {
                let el = key === 'sort' ? $('#sortBy') : $('#' + key);
                el.val(val);
            }
        });
        let savedSector = sessionStorage.getItem('sector');
        if (savedSector) {
            selectedSectors = JSON.parse(savedSector);
            selectedSectors.forEach(s => $('.sector-item[data-value="' + s + '"]').addClass('active'));
            updateSectorButton();
        }
        updateFilterBadge();
    }

    /* ── LOAD BENEFICIARIES ── */
    function loadBeneficiaries(page = 1){
        saveFilters();
        updateFilterBadge();
        $.ajax({
            url: 'beneficiary_table.php',
            type: 'GET',
            data: {
                search:       $('#search').val(),
                barangay:     $('#barangay').val(),
                sector:       Array.isArray(selectedSectors) ? selectedSectors : [],
                income_from:  $('#income_from').val(),
                income_to:    $('#income_to').val(),
                age_from:     $('#age_from').val(),
                age_to:       $('#age_to').val(),
                sex_filter:   $('#sex_filter').val(),
                civil:        $('#civil').val(),
                fourps:       $('#fourps').val(),
                philhealth:   $('#philhealth').val(),
                sort:         $('#sortBy').val(),
                page:         page
            },
            success: function(data){ $('#beneficiaryTable').html(data); }
        });
    }

    function triggerLoad(){ loadBeneficiaries(1); }

    /* ── EVENTS ── */
    $('#search,#barangay,#income_from,#income_to,#age_from,#age_to,#sex_filter,#civil,#fourps,#philhealth,#sortBy')
        .on('input change', function(){ triggerLoad(); });

    $(document).on('click', '.pagination a', function(e){
        e.preventDefault();
        loadBeneficiaries($(this).data('page'));
    });

    /* ── EXPORT CSV ── */
    $('#btnExport').on('click', function(){
        const params = new URLSearchParams({
            search:      $('#search').val(),
            barangay:    $('#barangay').val(),
            income_from: $('#income_from').val(),
            income_to:   $('#income_to').val(),
            age_from:    $('#age_from').val(),
            age_to:      $('#age_to').val(),
            sex_filter:  $('#sex_filter').val(),
            civil:       $('#civil').val(),
            fourps:      $('#fourps').val(),
            philhealth:  $('#philhealth').val(),
            sort:        $('#sortBy').val(),
            export:      'csv'
        });
        selectedSectors.forEach(s => params.append('sector[]', s));
        window.open('beneficiary_table.php?' + params.toString(), '_blank');
    });

    /* ── PRINT ── */
    $('#btnPrint').on('click', function(){
        const params = new URLSearchParams({
            search:      $('#search').val(),
            barangay:    $('#barangay').val(),
            income_from: $('#income_from').val(),
            income_to:   $('#income_to').val(),
            age_from:    $('#age_from').val(),
            age_to:      $('#age_to').val(),
            sex_filter:  $('#sex_filter').val(),
            civil:       $('#civil').val(),
            fourps:      $('#fourps').val(),
            philhealth:  $('#philhealth').val(),
            sort:        $('#sortBy').val()
        });
        selectedSectors.forEach(s => params.append('sector[]', s));
        window.open('../print/print_beneficiaries.php?' + params.toString(), '_blank');
    });

    /* ── AUTO HIDE ALERTS ── */
    setTimeout(function(){ $('.alert').fadeOut('slow'); }, 3000);

    /* ── INIT ── */
    loadSavedFilters();
    loadBeneficiaries(1);
  </script>
</body>
</html>
