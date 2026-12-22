<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../../../index.php");
    exit();
}
// Extract page title from old file if possible
$pageTitle = "GRNVIEW";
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
          <div class="card  ">
            <!-- Card header -->
            <div class="card-header pb-0">
              <div class="d-lg-flex">
                <div>
                  <h5 class="mb-0">GRN REPORT</h5>
                </div>
                <div class="ms-auto  my-auto mt-lg-0 mt-4">
                  <div class="ms-auto my-auto ">
                   <!-- <a class="btn bg-gradient-info btn-sm mb-0" href="./newGrn.php"   >+&nbsp; NEW GRN</a> -->
                   <button type="button" id="export" class="btn bg-gradient-info btn-sm mb-0">DOWNLOAD</button>
                   
                </div>
              </div>
            </div>
           <!-- <button class="btn btn-outline-info btn-sm export mb-0 mt-sm-0 mt-1" data-type="csv" type="button" name="button">Export</button>-->

        </div>
            <div class="card-body px-0 pb-0">
              <div class="table-responsive">
              <!-- Add this dropdown above the table -->
              <div>
              <select class="form-select" id="companyFilter">
                <option value="all">All Companies</option>
              </select>
            </div>

                        <table class="table table-flush" id="products-list">
                        <thead class="thead-light">
                          <tr>
                            <th>GRN NO</th>
                            <th>IV NUMBER</th>
                            <th>COMPANY</th>
                            <th>MRBONUS</th>
                            <th>PAYMENT</th>
                            <th>P_VALUE</th>
                            <th>DATE</th>
                          </tr>
                        </thead>
                        <tbody></tbody>
                        <tfoot></tfoot>
                      </table>
                      <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.19/jspdf.plugin.autotable.min.js"></script>
    <script>
    
    document.addEventListener("DOMContentLoaded", function() {
  if (document.getElementById('products-list')) {
    fetch("../../../../attributes/fetchGrnProducts.php")
      .then(response => {
        if (!response.ok) {
          throw new Error('Network response was not ok');
        }
        return response.json();
      })
      .then(grnProduct => {
        const grnGroups = grnProduct.reduce((groups, row) => {
          if (!groups[row.grnNo]) {
            groups[row.grnNo] = 0;
          }
          groups[row.grnNo] += parseFloat(row.tc);
          return groups;
        }, {});

        fetch("../../../../attributes/fetchGrnData.php")
          .then(response => response.json())
          .then(data => {
            const uniqueCompanies = [...new Set(data.map(row => row.company))].sort();
            const companyFilter = document.getElementById('companyFilter');

            uniqueCompanies.forEach(company => {
              const option = document.createElement('option');
              option.value = company;
              option.textContent = company;
              companyFilter.appendChild(option);
            });

            const createTable = (filteredData) => {
              filteredData.sort((a, b) => a.company.localeCompare(b.company));

              if (window.dataTableInstance) {
                window.dataTableInstance.destroy();
              }

              window.dataTableInstance = new simpleDatatables.DataTable("#products-list", {
                data: {
                  headings: ['GRN NO', 'IV NUMBER', 'COMPANY', 'MRBONUS', 'PAYMENT', 'P_VALUE', 'DATE'],
                  data: filteredData.map(row => {
                    let correctedStatus;
                    if (row.status === 'approved') {
                      correctedStatus = 'COMPLETED';
                    } else if (row.status === 'pending') {
                      correctedStatus = 'NOT ADDED';
                    } else if (row.status === 'addMrToStock') {
                      correctedStatus = 'COMPLETED';
                    } else {
                      correctedStatus = row.status;
                    }

                    let correctedPayment;
                    if (row.payment === 'done') {
                      correctedPayment = 'DONE';
                    } else {
                      correctedPayment = '';
                    }

                    const totalTc = grnGroups[row.id] || 0;

                    return [
                      row.id,
                      row.ivNumber,
                      row.company,
                      correctedStatus,
                      correctedPayment,
                      totalTc.toFixed(2),
                      row.created_at,
                    ];
                  })
                },
                searchable: true,
                fixedHeight: false,
                perPage: 100,
                perPageSelect: [25, 50, 100]
              });

              const dataTableWrapper = document.querySelector('.dataTable-top .dataTable-search');
              if (dataTableWrapper) {
                dataTableWrapper.style.display = 'flex';
                dataTableWrapper.style.alignItems = 'center';

                if (!document.getElementById('companyFilterContainer')) {
                  const companyFilterContainer = document.createElement('div');
                  companyFilterContainer.id = 'companyFilterContainer';
                  companyFilterContainer.style.marginRight = '10px';
                  companyFilterContainer.appendChild(companyFilter);
                  dataTableWrapper.prepend(companyFilterContainer);
                }
              }
            };

            createTable(data);

            companyFilter.addEventListener('change', function() {
              const selectedCompany = this.value;
              if (selectedCompany === 'all') {
                createTable(data);
              } else {
                const filteredData = data.filter(row => row.company === selectedCompany);
                createTable(filteredData);
                console.log('filteredData', filteredData);
              }
            });

            document.getElementById('export').addEventListener('click', function() {
              const { jsPDF } = window.jspdf;
              const doc = new jsPDF();

              const rows = [];
              let totalPValue = 0; // Initialize total P_VALUE

              document.querySelectorAll('#products-list tbody tr').forEach(tr => {
                const row = [];
                tr.querySelectorAll('td').forEach((td, index) => {
                  row.push(td.textContent);
                  // Add P_VALUE to total if it's the correct column (P_VALUE column index is 5)
                  if (index === 5) {
                    totalPValue += parseFloat(td.textContent);
                  }
                });
                rows.push(row);
              });

              // Add total P_VALUE row
              rows.push(['', '', '', '', 'Total P_VALUE', totalPValue.toFixed(2), '']);

              doc.autoTable({
                head: [['GRN NO', 'IV NUMBER', 'COMPANY', 'MRBONUS', 'PAYMENT', 'P_VALUE', 'DATE']],
                body: rows,
                foot: [['', '', '', '', 'Total P_VALUE', totalPValue.toFixed(2), '']]
              });

              const currentDate = new Date().toISOString().split('T')[0];
              const fileName = `GRN Report ${currentDate}.pdf`;
              doc.save(fileName);
            });
          })
          .catch(error => {
            alert('Something went wrong. Please contact the developer.');
            console.error("Error fetching data:", error);
          });
      })
      .catch(error => {
        console.error('Error fetching the GRN products:', error);
      });
  }
});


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
