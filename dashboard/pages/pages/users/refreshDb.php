<?php
session_start();

// Include connection file
include '../../../../connection.php';

// Check if user_id is set in session
if (isset($_SESSION["user_id"])) {


  // Get the user ID from the session
  $user_id = $_SESSION["user_id"];

  // Prepare SQL query
  $sql = "SELECT fullName FROM system_user WHERE id = ?";

  // Prepare and execute statement
  $stmt = $conn->prepare($sql);
  $stmt->bind_param("i", $user_id);
  $stmt->execute();

  // Get result
  $result = $stmt->get_result();

  // Check if data is found
  if ($row = $result->fetch_assoc()) {
    // Extract and display full name
    $fullName = $row["fullName"];
  } else {
    // User not found, display error message
    echo "Error: User information not found.";
  }
} else {
  // User not logged in, redirect to login page
  header("Location: ../../../../index.php");
  exit();
}
?>
<?php
// ... Your existing code ...

try {
  // Prepare the SQL statement to fetch the last ID
  $stmt = $conn->prepare("SELECT id FROM system_user ORDER BY id DESC LIMIT 1");

  // Execute the statement
  $stmt->execute();

  // Bind result variables
  $stmt->bind_result($lastId);
  //$lastId = $lastId + 1;

  // Fetch the result
  if ($stmt->fetch()) {
    //echo "The last ID value is: " . $lastId;
  } else {
    echo "No records found.";
  }

  // Close statement
  $stmt->close();
} catch (Exception $e) {
  // Handle any errors
  echo "Error: " . $e->getMessage();
}
?>







<!DOCTYPE html>
<html lang="en">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <link rel="apple-touch-icon" sizes="76x76" href="../../../assets/img/apple-icon.png">
  <link rel="icon" type="image/png" href="../../../assets/img/favicon.png">
  <title>
    User Details
  </title>
  <!--     Fonts and icons     -->
  <link rel="stylesheet" type="text/css" href="https://fonts.googleapis.com/css?family=Roboto:300,400,500,700,900|Roboto+Slab:400,700" />
  <!-- Nucleo Icons -->
  <link href="../../../assets/css/nucleo-icons.css" rel="stylesheet" />
  <link href="../../../assets/css/nucleo-svg.css" rel="stylesheet" />
  <!-- Font Awesome Icons -->
  <script src="https://kit.fontawesome.com/42d5adcbca.js" crossorigin="anonymous"></script>
  <!-- Material Icons -->
  <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Round" rel="stylesheet">
  <!-- CSS Files -->
  <link id="pagestyle" href="../../../assets/css/material-dashboard.css?v=3.0.6" rel="stylesheet" />
  <!-- Nepcha Analytics (nepcha.com) -->
  <!-- Nepcha is a easy-to-use web analytics. No cookies and fully compliant with GDPR, CCPA and PECR. -->
  <script defer data-site="YOUR_DOMAIN_HERE" src="https://api.nepcha.com/js/nepcha-analytics.js"></script>
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">

  <!-- Bootstrap JavaScript -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>

</head>

<body class="g-sidenav-show  bg-gray-200">
  <aside class="sidenav navbar navbar-vertical navbar-expand-xs border-0 border-radius-xl my-3 fixed-start ms-3   bg-gradient-dark" id="sidenav-main">
    <div class="sidenav-header">
      <i class="fas fa-times p-3 cursor-pointer text-white opacity-5 position-absolute end-0 top-0 d-none d-xl-none" aria-hidden="true" id="iconSidenav"></i>
      <a class="navbar-brand m-0" href="../../../dashboard.php" target="_blank">
        <span class="ms-1 font-weight-bold text-white">JEEWAKA MEDICAL CENTER</span>
      </a>
    </div>


    <div class="collapse navbar-collapse  w-auto h-auto" id="sidenav-collapse-main">
      <ul class="navbar-nav">
        <hr class="horizontal light mt-0 mb-2">


        <li class="nav-item mb-2 mt-0">
          <a data-bs-toggle="collapse" href="#ProfileNav" class="nav-link text-white" aria-controls="ProfileNav" role="button" aria-expanded="false">
            <i class="material-icons-round {% if page.brand == 'RTL' %}ms-2{% else %} me-2{% endif %}">receipt_long</i>
            <span class="nav-link-text ms-2 ps-1">REPORTS</span>
          </a>
          <div class="collapse" id="ProfileNav" style="">
            <ul class="nav ">
              <li class="nav-item" <?php if ($fullName != 'RAVI  NANAYAKKARA') {
                                      echo 'hidden';
                                    } ?>>
                <a class="nav-link text-white" href="./saleReport.php">
                  <span class="sidenav-mini-icon"> S </span>
                  <span class="sidenav-normal  ms-3  ps-1">SALE REPORT</span>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link text-white " href="./grnView.php">
                  <span class="sidenav-mini-icon"> GRN </span>
                  <span class="sidenav-normal  ms-3  ps-1">GRN REPORT</span>
                </a>
              </li>
            </ul>
          </div>
        </li>
        <li class="nav-item">
          <a class="nav-link " href="./reports.php" target="_blank">
            <i class=" fa fa-user "></i>
            <span class="nav-link-text ms-2 ps-1">USERS</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="./patients.php" target="_blank">
            <i class=" fa fa-user "></i>
            <span class="nav-link-text ms-2 ps-1">PATIENTS</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="./items.php" target="_blank">
            <i class="bi bi-capsule"></i>
            <span class="nav-link-text ms-2 ps-1">ITEMS</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="./medicalRep.php" target="_blank">
            <i class="bi bi-building"></i>
            <span class="nav-link-text ms-2 ps-1">MEDICAL REP</span>
          </a>
        </li>
        <li class="nav-item">
          <a class="nav-link " href="./companies.php" target="_blank">
            <i class="bi bi-building"></i>
            <span class="nav-link-text ms-2 ps-1">COMPANIES</span>
          </a>
        </li>
        <li class="nav-item">
          <a data-bs-toggle="collapse" href="#dashboardsExamples" class="nav-link text-white " aria-controls="dashboardsExamples" role="button" aria-expanded="false">
            <i class="material-icons-round opacity-10">inventory</i>
            <span class="nav-link-text ms-2 ps-1">INVENTORY</span>
          </a>
          <div class="collapse" id="dashboardsExamples">
            <ul class="nav ">
              <li class="nav-item ">
                <a class="nav-link text-white " href="./grn.php">
                  <span class="sidenav-mini-icon"> G</span>
                  <span class="sidenav-normal  ms-2  ps-1"> GRN </span>
                </a>
              </li>
              <li class="nav-item ">
                <a class="nav-link text-white " href="./stock.php">
                  <span class="sidenav-mini-icon"> S</span>
                  <span class="sidenav-normal  ms-2  ps-1"> STOCK </span>
                </a>
              </li>
              <li class="nav-item">
                <a class="nav-link text-white " href="./orderForcast.php">
                  <span class="sidenav-mini-icon">C</span>
                  <span class="sidenav-normal  ms-3  ps-1">ORDER FORCAST</span>
                </a>
              </li>
            </ul>
          </div>
        </li>
        <li class="nav-item">
          <a class="nav-link" href="./logs.php" target="_blank">
            <i class="material-icons-round {% if page.brand == 'RTL' %}ms-2{% else %} me-2{% endif %}">receipt_long</i>
            <span class="nav-link-text ms-2 ps-1">logs</span>
          </a>
        </li>
      </ul>
    </div>
  </aside>
  <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
    <main class="main-content position-relative max-height-vh-100 h-100 border-radius-lg ">
      <!-- Navbar -->
      <nav class="navbar navbar-main navbar-expand-lg position-sticky top-1 px-0 mx-4 shadow-none border-radius-xl z-index-sticky" id="navbarBlur" data-scroll="true">
        <div class="container-fluid py-1 px-3">

          <div class="sidenav-toggler sidenav-toggler-inner d-xl-block d-none ">
            <a href="javascript:;" class="nav-link text-body p-0">
              <div class="sidenav-toggler-inner">
                <i class="sidenav-toggler-line"></i>
                <i class="sidenav-toggler-line"></i>
                <i class="sidenav-toggler-line"></i>
              </div>
            </a>
          </div>

          <h5 class="m-2">REFRESH DATABASE</h5>

          <div class="collapse navbar-collapse mt-sm-0 mt-2 me-md-0 me-sm-4" id="navbar">

            <ul class="navbar-nav  justify-content-end">

              <li class="nav-item d-xl-none ps-3 d-flex align-items-center">
                <a href="javascript:;" class="nav-link text-body p-0" id="iconNavbarSidenav">
                  <div class="sidenav-toggler-inner">
                    <i class="sidenav-toggler-line"></i>
                    <i class="sidenav-toggler-line"></i>
                    <i class="sidenav-toggler-line"></i>
                  </div>
                </a>
              </li>
            </ul>
          </div>
          

          <ul class="navbar-nav  justify-content-end">
            <li class="nav-item px-3">
              <a href="../../../../index.php" class="nav-link text-body p-0" data-toggle="tooltip" data-placement="top" title="Log Out">
                <i class="fa fa-sign-out" aria-hidden="true"></i>
              </a>
            </li>
          </ul>
        </div>
      </nav>
      <!-- End Navbar -->
      <div class="container-fluid">
        <div class="card p-4">
          <div class="row">
            <div class="col-md-8 offset-md-2">
              <div class="alert alert-danger text-white mb-4" role="alert">
                <strong><i class="fa fa-exclamation-triangle"></i> WARNING:</strong> This action will permanently delete transactional data created BEFORE the selected date. This action cannot be undone!
              </div>

              <div class="form-group mb-3">
                <label class="form-label" style="font-weight: bold;">Select Cutoff Date</label>
                <input type="date" id="cutoffDate" class="form-control" style="border: 1px solid #ccc; padding: 10px; border-radius: 5px; background: white;">
                <small class="text-muted">All records strictly BEFORE this date will be removed.</small>
              </div>

              <div class="d-flex justify-content-between mb-4">
                <button type="button" class="btn btn-info w-100 me-2" id="previewBtn">Preview Records</button>
                <button type="button" class="btn btn-danger w-100 ms-2" id="refreshBtn" disabled>Refresh DB</button>
              </div>

              <div id="resultsArea" style="display: none;">
                <h6 class="mb-3">Affected Tables (Preview)</h6>
                <ul class="list-group mb-3" id="tablesList">
                </ul>
              </div>

            </div>
          </div>
        </div>
      </div>

      <!-- Confirmation Modal -->
      <div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmModalLabel" aria-hidden="true">
        <div class="modal-dialog">
          <div class="modal-content">
            <div class="modal-header bg-danger text-white">
              <h5 class="modal-title text-white" id="confirmModalLabel">Confirm Database Refresh</h5>
              <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
              <p>You are about to permanently delete <strong id="modalTotalCount">0</strong> records.</p>
              <p>To proceed, please type <strong>DELETE</strong> in the box below:</p>
              <input type="text" id="confirmInput" class="form-control" style="border: 1px solid #ccc; padding: 10px;" placeholder="Type DELETE here">
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
              <button type="button" class="btn btn-danger" id="executeRefreshBtn" disabled>Execute Refresh</button>
            </div>
          </div>
        </div>
      </div>

      <script>
        document.getElementById('previewBtn').addEventListener('click', async () => {
          const cutoffDate = document.getElementById('cutoffDate').value;
          if (!cutoffDate) {
            alert('Please select a date first.');
            return;
          }

          const previewBtn = document.getElementById('previewBtn');
          const originalText = previewBtn.innerText;
          previewBtn.disabled = true;
          previewBtn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span> Loading...';

          try {
            const res = await fetch('../../../../attributes/previewRefreshDb.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ cutoff_date: cutoffDate })
            });
            const data = await res.json();
            
            if (data.success) {
              const list = document.getElementById('tablesList');
              list.innerHTML = '';
              let total = 0;
              for (const [table, count] of Object.entries(data.counts)) {
                total += parseInt(count);
                list.innerHTML += `<li class="list-group-item d-flex justify-content-between align-items-center">
                  ${table}
                  <span class="badge bg-primary rounded-pill">${count} rows</span>
                </li>`;
              }
              document.getElementById('resultsArea').style.display = 'block';
              document.getElementById('modalTotalCount').innerText = total;

              if (total > 0) {
                document.getElementById('refreshBtn').disabled = false;
              } else {
                alert('No records found before this date.');
                document.getElementById('refreshBtn').disabled = true;
              }
            } else {
              alert(data.message || 'Error occurred during preview');
            }
          } catch (e) {
            alert('Network error');
          } finally {
            previewBtn.disabled = false;
            previewBtn.innerText = originalText;
          }
        });

        document.getElementById('refreshBtn').addEventListener('click', () => {
          document.getElementById('confirmInput').value = '';
          document.getElementById('executeRefreshBtn').disabled = true;
          const myModal = new bootstrap.Modal(document.getElementById('confirmModal'));
          myModal.show();
        });

        document.getElementById('confirmInput').addEventListener('input', (e) => {
          if (e.target.value === 'DELETE') {
            document.getElementById('executeRefreshBtn').disabled = false;
          } else {
            document.getElementById('executeRefreshBtn').disabled = true;
          }
        });

        document.getElementById('executeRefreshBtn').addEventListener('click', async () => {
          const cutoffDate = document.getElementById('cutoffDate').value;
          const btn = document.getElementById('executeRefreshBtn');
          btn.disabled = true;
          btn.innerText = 'Deleting...';

          try {
            const res = await fetch('../../../../attributes/refreshDb.php', {
              method: 'POST',
              headers: { 'Content-Type': 'application/json' },
              body: JSON.stringify({ cutoff_date: cutoffDate })
            });
            const data = await res.json();
            
            if (data.success) {
              alert(data.message + '\nRows deleted: ' + JSON.stringify(data.counts));
              window.location.reload();
            } else {
              alert(data.message || 'Error occurred');
              btn.disabled = false;
              btn.innerText = 'Execute Refresh';
            }
          } catch (e) {
            alert('Network error');
            btn.disabled = false;
            btn.innerText = 'Execute Refresh';
          }
        });
      </script>


