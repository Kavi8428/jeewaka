<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../../../index.php");
    exit();
}
// Extract page title from old file if possible
$pageTitle = "LOGS";
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
  <title><?= $pageTitle ?></title>
  <?php include '../../../includes/head.php'; ?>
  <!-- Retain original Head scripts (Handsontable, etc.) if any were present -->
  <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/handsontable/dist/handsontable.full.min.css">
  <script src="https://cdn.jsdelivr.net/npm/handsontable/dist/handsontable.full.min.js"></script>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased overflow-x-hidden">
  
  <?php include '../../../includes/sidebar.php'; ?>
  <?php include '../../../includes/navbar.php'; ?>

  <main class="xl:ml-64 pt-16 min-h-screen flex flex-col transition-all duration-300">
    <div class="p-6 flex-grow">
      
      <!-- Start Migrated Content -->
      <!-- End Navbar -->
    <div class="container-fluid py-4">
      <div class="row">
        <div class="col-12">
            <div class="search-bar row">
                <div class="col-9"></div>
                <div class="col-1 mt-2"> <label></label> </div>
                <div class="col-2"><input  class="form-control border-1  " type="text" id="search-input" placeholder="Search..."></div>
            </div>
            <div class="card-body px-0 pb-0">
              <div class="table-responsive">
              <table class="table table-responsive" id="products-list">
                  <thead class="thead-light">
                    <tr>
                      <th>ID</th>
                      <th>TASK</th>
                      <th>OTHER</th>
                      <th>DATE&TIME</th>
                    </tr>
                  </thead>
                  <tbody>
                  </tbody>
                  <tfoot> 
                  </tfoot>
                </table>
                <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

                <script>

                document.getElementById('search-input').addEventListener('keyup', function() {
                    const query = this.value.toLowerCase();
                    const rows = document.querySelectorAll('#products-list tbody tr');
                    
                    rows.forEach(row => {
                    const cells = row.querySelectorAll('td');
                    let match = false;
                    cells.forEach(cell => {
                        if (cell.textContent.toLowerCase().includes(query)) {
                        match = true;
                        }
                    });
                    row.style.display = match ? '' : 'none';
                    });
                });

                // Function to fetch data from fetchLogs.php
                async function fetchLogs() {
            try {
                const response = await fetch('../../../../attributes/fetchLogs.php');
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                const data = await response.text();
                displayLogs(data);
            } catch (error) {
                console.error('There was a problem with the fetch operation:', error);
            }
        }

        function convertToSLST(dateTimeStr) {
            const utcDate = new Date(dateTimeStr + ' UTC');
            const offset = 5.5 * 60; // SLST is UTC+5:30, convert to minutes
            const slstDate = new Date(utcDate.getTime() + offset * 60000);
            return slstDate.toISOString().replace('T', ' ').split('.')[0];
        }

        function displayLogs(data) {
            const rows = data.split('<br>').filter(row => row.trim() !== '');
            const tableBody = document.querySelector('#products-list tbody');
            tableBody.innerHTML = ''; // Clear any existing rows
            
            const logEntries = rows.map(row => {
                const columns = row.split(' - ');
                const id = columns[0].split(': ')[1];
                const task = columns[1].split(': ')[1];
                const other = columns[2].split(': ')[1];
                const dateTime = columns[3].split(': ')[1];
                const slstDateTime = convertToSLST(dateTime);

                return {
                    id,
                    task,
                    other,
                    dateTime: slstDateTime,
                    originalDateTime: new Date(dateTime + ' UTC')
                };
            });

            // Sort log entries by the original UTC date-time in descending order
            logEntries.sort((a, b) => b.originalDateTime - a.originalDateTime);

            logEntries.forEach(entry => {
                const tr = document.createElement('tr');
                tr.innerHTML = `
                    <td>${entry.id}</td>
                    <td>${entry.task}</td>
                    <td>${entry.other}</td>
                    <td>${entry.dateTime}</td>
                `;
                tableBody.appendChild(tr);
            });
        }

        fetchLogs();


                </script>
                </div>
              </div>
            </div>
            </div>
          </div>
        </div>
      </div>
      <footer class="footer py-4  ">
  <div class="container-fluid">
    <div class="row align-items-center justify-content-lg-between">
      <div class="col-lg-6 mb-lg-0 mb-4">
        <div class="copyright text-center text-sm text-muted text-lg-start">
          © <script>
            document.write(new Date().getFullYear())
          </script>,
          made with <i class="fa fa-heart"></i> by
          <a class="font-weight-bold" target="_blank">Cryptech Solutions</a>
          for a better web.
        </div>
      </div>
      </div>
    </div>
  </div>
</footer>
    </div>
  </main>
  <div class="fixed-plugin">
    <a class="fixed-plugin-button text-dark position-fixed px-3 py-2">
      <i class="material-icons py-2">settings</i>
    </a>
    <div class="card shadow-lg">
      <div class="card-header pb-0 pt-3">
        <div class="float-start">
          <h5 class="mt-3 mb-0">Cryptech Configurator</h5>
          <p>See our dashboard options.</p>
        </div>
        <div class="float-end mt-4">
          <button class="btn btn-link text-dark p-0 fixed-plugin-close-button">
            <i class="material-icons">clear</i>
          </button>
        </div>
        <!-- End Toggle Button -->
      </div>
      <hr class="horizontal dark my-1">
      <div class="card-body pt-sm-3 pt-0">
        <!-- Sidebar Backgrounds -->
        <div>
          <h6 class="mb-0">Sidebar Colors</h6>
        </div>
        <a href="javascript:void(0)" class="switch-trigger background-color">
          <div class="badge-colors my-2 text-start">
            <span class="badge filter bg-gradient-primary active" data-color="primary" onclick="sidebarColor(this)"></span>
            <span class="badge filter bg-gradient-dark" data-color="dark" onclick="sidebarColor(this)"></span>
            <span class="badge filter bg-gradient-info" data-color="info" onclick="sidebarColor(this)"></span>
            <span class="badge filter bg-gradient-success" data-color="success" onclick="sidebarColor(this)"></span>
            <span class="badge filter bg-gradient-warning" data-color="warning" onclick="sidebarColor(this)"></span>
            <span class="badge filter bg-gradient-danger" data-color="danger" onclick="sidebarColor(this)"></span>
          </div>
        </a>
        <!-- Sidenav Type -->
        <div class="mt-3">
          <h6 class="mb-0">Sidenav Type</h6>
          <p class="text-sm">Choose between 2 different sidenav types.</p>
        </div>
        <div class="d-flex">
          <button class="btn bg-gradient-dark px-3 mb-2 active" data-class="bg-gradient-dark" onclick="sidebarType(this)">Dark</button>
          <button class="btn bg-gradient-dark px-3 mb-2 ms-2" data-class="bg-transparent" onclick="sidebarType(this)">Transparent</button>
          <button class="btn bg-gradient-dark px-3 mb-2 ms-2" data-class="bg-white" onclick="sidebarType(this)">White</button>
        </div>
        <p class="text-sm d-xl-none d-block mt-2">You can change the sidenav type just on desktop view.</p>
        <!-- Navbar Fixed -->
        <div class="mt-3 d-flex">
          <h6 class="mb-0">Navbar Fixed</h6>
          <div class="form-check form-switch ps-0 ms-auto my-auto">
            <input class="form-check-input mt-1 ms-auto" type="checkbox" id="navbarFixed" onclick="navbarFixed(this)">
          </div>
        </div>
        <hr class="horizontal dark my-3">
        <div class="mt-2 d-flex">
          <h6 class="mb-0">Sidenav Mini</h6>
          <div class="form-check form-switch ps-0 ms-auto my-auto">
            <input class="form-check-input mt-1 ms-auto" type="checkbox" id="navbarMinimize" onclick="navbarMinimize(this)">
          </div>
        </div>
        <hr class="horizontal dark my-3">
        <div class="mt-2 d-flex">
          <h6 class="mb-0">Light / Dark</h6>
          <div class="form-check form-switch ps-0 ms-auto my-auto">
            <input class="form-check-input mt-1 ms-auto" type="checkbox" id="dark-version" onclick="darkMode(this)">
          </div>
        </div>
        
        </div>
      </div>
    </div>
  </div>
  <!--   Core JS Files   -->
  <script src="../../../assets/js/core/popper.min.js"></script>

  <script src="../../../assets/js/plugins/perfect-scrollbar.min.js"></script>
  <script src="../../../assets/js/plugins/smooth-scrollbar.min.js"></script>

  <!-- Kanban scripts -->
  <script src="../../../assets/js/plugins/dragula/dragula.min.js"></script>
  <script src="../../../assets/js/plugins/jkanban/jkanban.js"></script>
  <script>
    var win = navigator.platform.indexOf('Win') > -1;
    if (win && document.querySelector('#sidenav-scrollbar')) {
      var options = {
        damping: '0.5'
      }
      Scrollbar.init(document.querySelector('#sidenav-scrollbar'), options);
    }
  </script>
  <!-- Github buttons -->
  <script async defer src="https://buttons.github.io/buttons.js"></script>
  <!-- Control Center for Material Dashboard: parallax effects, scripts for the example pages etc -->
  <script src="../../../assets/js/material-dashboard.min.js?v=3.0.6"></script>
      <!-- End Migrated Content -->

    </div>
  </main>

  <?php include '../../../includes/footer.php'; ?>
