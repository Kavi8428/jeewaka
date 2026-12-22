<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../../../index.php");
    exit();
}
// Extract page title from old file if possible
$pageTitle = "GRN";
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
    <div class="container-fluid">
      <div class="row">
        <div class="col-12">
          <div class="card  ">
            <!-- Card header -->
            <div class="card-header pb-0"></div>
            <div class="card-body px-0 pb-0">
              <section>
              <table class="table-sm" id="products-list">
                  <thead class="thead-light">
                    <tr>
                    </tr>
                  </thead>
                  <tbody> 
                  </tbody>
                  <tfoot>
                  </tfoot>
              </table>
                <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>

                <script>

                document.addEventListener("DOMContentLoaded", function() {
                  if (document.getElementById('products-list')) {
                    // Fetch data from PHP script
                    fetch("../../../../attributes/fetchGrnData.php")
                      .then(response => response.json())
                      .then(data => {
                      // console.log("Data from fetchGrnData.php:", data); // Log the structure of the data

                        // Fetch data from the PHP script to get the complete list of grnNo and tc values
                        fetch('../../../../attributes/fetchGrnProducts.php')
                          .then(response => response.json())
                          .then(productData => {
                          //  console.log("Data from fetchGrnProducts.php:", productData); // Log the structure of the product data

                            // Create a map to store the total tc values for each grnNo
                            const tcMap = new Map();

                            // Iterate through the productData and calculate the total tc for each grnNo
                            productData.forEach(item => {
                              const grnNo = item.grnNo || item.grn_number || item.grn_no; // Ensure correct field name
                              if (grnNo) {
                                if (tcMap.has(grnNo)) {
                                //  console.log(`Adding ${item.tc} to existing total for grnNo ${grnNo}`);
                                  tcMap.set(grnNo, tcMap.get(grnNo) + parseFloat(item.tc));
                                } else {
                                //  console.log(`Creating new entry for grnNo ${grnNo} with value ${item.tc}`);
                                  tcMap.set(grnNo, parseFloat(item.tc));
                                }
                              } else {
                                console.error("grnNo is missing for item:", item);
                              }
                            });

                          // console.log("tcMap:", tcMap); // Log the total tc values map

                            // Map the data to the data table format
                            const mappedData = data.map(row => {
                              const grnNo = row.id || row.grn_number || row.grn_no; // Ensure correct field name
                            // console.log("row.grnNo:", grnNo); // Log to verify the value

                              if (grnNo === undefined || grnNo === null) {
                                console.error("grnNo is undefined for row:", row);
                              }

                              // Correct status and payment logic
                              let correctedStatus = (row.status === 'approved' || row.status === 'addMrToStock') ? 'COMPLETED' : (row.status === 'pending') ? 'NOT ADDED' : row.status;
                              let correctedPayment = (row.payment === 'done') ? 'DONE' : '';

                              // Get the total tc value for the current grnNo
                              const totalTc = tcMap.get(grnNo) || 0;
                          //   console.log(`Using totalTc: ${totalTc.toFixed(2)} for grnNo ${grnNo}`);

                              return [
                                row.id,
                                row.ivNumber,
                                row.company,
                                correctedStatus,
                                totalTc.toFixed(2),
                                correctedPayment,
                                `<div class="text-center">
                                  <button class="btn btn-sm mx-1 view-btn" data-action="view" data-id="${row.id}">
                                    <i class="bi bi-eye bi-lg"></i>
                                  </button>
                                  <button class="btn btn-sm mx-1 delete-btn" data-action="delete" disabled data-id="${row.id}">
                                    <i class="bi bi-trash bi-lg"></i>
                                  </button>
                                </div>`
                              ];
                            });

                            // Initialize the data table
                            const dataTableSearch = new simpleDatatables.DataTable("#products-list", {
                              data: {
                                headings: ['GRN NO', 'IV NUMBER', 'COMPANY', 'MRBONUS', '  TC', 'PAYMENT', 'ACTION'],
                                data: mappedData
                              },
                              searchable: true,
                              fixedHeight: false,
                              perPage: 7
                            });

                            // Export functionality
                            document.querySelectorAll(".export").forEach(function(el) {
                              el.addEventListener("click", function(e) {
                                var type = el.dataset.type;
                                var data = {
                                  type: type,
                                  filename: "material-" + type,
                                };
                                if (type === "csv") {
                                  data.columnDelimiter = "|";
                                }
                                dataTableSearch.export(data);
                              });
                            });

                            // Handle button clicks
                            document.querySelector("#products-list").addEventListener("click", function(e) {
                              const target = e.target.closest(".view-btn");
                              const target1 = e.target.closest(".delete-btn");

                              if (target) {
                                const grnId = target.getAttribute("data-id");
                                window.location.href = `newGrn.php?grnId=${grnId}`;
                              }
                              if (target1) {
                                if (confirm('Are you sure you want delete this?')) {
                                  const grnId = target1.getAttribute("data-id");

                                  // Create a FormData object to send data via POST request
                                  const formData = new FormData();
                                  formData.append('grnId', grnId);

                                  // Make an AJAX POST request to the PHP script
                                  fetch('../../../../attributes/deleteGrn.php', {
                                    method: 'POST',
                                    body: formData
                                  })
                                  .then(response => {
                                    if (response.ok) {
                                      // Handle success response if needed
                                      alert(grnId + ' Is deleted successfully!');
                                      // Optionally, you can redirect to another page after successful deletion
                                      window.location.href = '';
                                    } else {
                                      // Handle error response if needed
                                      alert('Something Went Wrong. Please Contact the developer');
                                      console.error('Error deleting row:', response.statusText);
                                    }
                                  })
                                  .catch(error => {
                                    alert('Something Went Wrong. Please Contact the developer');
                                    console.error('Error deleting row:', error);
                                  });
                                }
                              }
                            });
                          })
                          .catch(error => {
                            console.error('Error:', error);
                          });
                      })
                      .catch(error => {
                        console.error("Error fetching data:", error);
                      });
                  }
                });

                </script>
                </section>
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
  <script src="../../../assets/js/plugins/datatables.js"></script>
  <script>
    
  </script>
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
