<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../../../index.php");
    exit();
}
// Extract page title from old file if possible
$pageTitle = "STOCK";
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
    <div class="">
      <div class="row">
        <div class="col-12">
          <div class="card  ">
            <!-- Card header -->
            <div class="card-body">

              <div class="table-responsive">
              <table class="table table-bordered table-sm text-sm " id="products-list">
                  <thead class="thead-light">
                    <tr>
                      <th>NAME</th>
                      <th>GENERIC</th>
                      <th>M REP</th>
                      <th>P SIZE</th>
                      <th>RETAIL P</th>
                      <th>FP(%)</th>
                      <th >QTY</th> 
                      <th>EXP</th>
                    </tr>
                  </thead>
                  <tbody>
                    
                  </tbody>
                  <tfoot>
                    
                  </tfoot>
                </table>
                <div id="toast"></div>
                <div id="spinner-overlay" class="hidden">
                    <div class="spinner-border text-primary" role="status">
                        <span class="sr-only">Loading...</span>
                    </div>
                    <div id="progress-counter">0%</div>
                </div>        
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

  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
                <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" integrity="sha512-BNaRQnYJYiPSqHHDb58B0yaPfCu+Wgds8Gp/gU33kqBtgNS4tSPHuGibyoeqMV/TJlSKda6FXzoEyYGjTe+vXA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
                <script>




    document.getElementById('search-input').addEventListener('keyup', function() {
        var input, filter, table, tr, td, i, j, txtValue;
        input = document.getElementById('search-input');
        filter = input.value.toUpperCase();
        table = document.getElementById('products-list');
        tr = table.getElementsByTagName('tr');

        for (i = 1; i < tr.length; i++) {
            tr[i].style.display = 'none';
            td = tr[i].getElementsByTagName('td');
            for (j = 0; j < td.length; j++) {
                if (td[j]) {
                    txtValue = td[j].textContent || td[j].innerText;
                    if (txtValue.toUpperCase().indexOf(filter) > -1) {
                        tr[i].style.display = '';
                        break;
                    }
                }
            }
        }
    });

    // Public array to hold the combined data
    let tableData = [];

    // Function to fetch data from the medicines endpoint
    function fetchMedicines() {
        fetch('../../../../attributes/fetchMedi4Grn.php')
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok ' + response.statusText);
                }
                return response.json();
            })
            .then(medicines => {
                // Log name, mediName, and qt to the console
                medicines.forEach(medicine => {
                    // console.log(`NAME: ${medicine.name}, GENERIC: ${medicine.mediName}, QTY: ${medicine.qt}`);
                    tableData.push({
                        id  : medicine.id,
                        name: medicine.name,
                        generic: medicine.mediName,
                        qty: medicine.qt,
                        mediRep: null,
                        saleP: null,
                        profitP: null,
                        expiryDate: null, // Initialize with null
                        packSize: null,
                        cost: null // Initialize with null
                    });
                });
                // Fetch GRN products after medicines data is processed
                fetchGrnProducts();
            })
            .catch(error => {
                console.error('Error fetching medicines:', error);
            alert('Please check your internet connection');

            });
    }

    // Function to fetch data from the grnproducts endpoint
    function fetchGrnProducts() {
    fetch('../../../../attributes/fetchGrnProducts.php')
        .then(response => {
            if (!response.ok) {
                throw new Error('Network response was not ok ' + response.statusText);
            }
            return response.json();
        })
        .then(grnProducts => {
            // Process grnProducts to keep only the newest entries
            const productMap = new Map();
            grnProducts.forEach(product => {
                const key = `${product.name.trim().toLowerCase()}|${product.generic.trim().toLowerCase()}`;
                if (!productMap.has(key) || new Date(product.created_at) > new Date(productMap.get(key).created_at)) {
                    productMap.set(key, product);
                }
            });

            // Convert the map back to an array
            const newestGrnProducts = Array.from(productMap.values());

            newestGrnProducts.forEach(product => {
                // Match products with tableData
                tableData.forEach(item => {
                    if (item.name.trim().toLowerCase() === product.name.trim().toLowerCase() &&
                        item.generic.trim().toLowerCase() === product.generic.trim().toLowerCase()) {
                        
                        // Debugging statements
                      //  console.log(`Before division: item.qty = ${item.qty}, product.pSize = ${product.pSize}`);

                        // Ensure product.pSize is a valid number and not zero
                        if (product.pSize && !isNaN(product.pSize) && product.pSize != 0) {
                            item.qty = item.qty / product.pSize;
                        } else {
                            console.warn(`Invalid product.pSize for ${item.name}: ${product.pSize}`);
                        }
                        
                       // console.log(`After division: item.qty = ${item.qty}`);
                        item.packSize = product.pSize;
                        item.mediRep = product.mediRep;
                        item.expiryDate = product.expiryDate;
                        item.saleP = product.sp;
                        item.profitP = product.profit;
                        item.cost = product.retailP; // Assuming 'costPI' is the cost from fetchGrnProducts
                    }
                });
            });
           // console.log('newestGrnProducts', newestGrnProducts);

            // Render the table after processing the data
            renderTable();
        })
        .catch(error => {
            console.error('Error fetching GRN products:', error);
            alert('Please check your internet connection');
        });
}

// Function to check if the expiry date is within the next month
function isExpiringSoon(expiryDate) {
    if (!expiryDate) return false;

    const [month, year] = expiryDate.split('/').map(Number);

    const now = new Date();
    const currentYear = now.getFullYear() % 100; // Get the last two digits of the current year

    // Adjust the year to be in the 21st century (2000s) if necessary
    const fullYear = (year < 50 ? 2000 + year : 1900 + year);

    const expiry = new Date(fullYear, month - 1);
    const nextMonth = new Date(now.getFullYear(), now.getMonth() + 3);

    return expiry <= nextMonth;
}

// Function to render table rows
// Function to render table rows
function renderTable() {
    const tbody = document.querySelector("#products-list tbody");
    tbody.innerHTML = ""; // Clear previous content
    
    // Sort tableData by item.name in ascending order
    tableData.sort((a, b) => {
        if (a.name < b.name) return -1;
        if (a.name > b.name) return 1;
        return 0;
    });
    
    tableData.forEach((item, index) => {
        const tr = document.createElement("tr");

        if (isExpiringSoon(item.expiryDate)) {
            tr.classList.add('expiring-soon');
        }
        if (item.qty == null) {
            item.qty = 0;
        }
        if (item.qty <= 0) {
            tr.classList.add('outOfStock');
        }
        
        // Ensure item.cost is a valid number
        var retailPrice = item.cost != null ? parseFloat(item.cost) : 0;

        // Ensure item.qty is a valid number
        var quantity = item.qty != null ? parseFloat(item.qty) : 0;

        tr.innerHTML = `
            <td hidden>${item.id} </td>
            <td>${item.name}</td>
            <td>${item.generic}</td>
            <td style="text-align:center; margin:0px 2px 0px 2px">${item.mediRep || ""}</td>
            <td style="text-align:center;">${item.packSize || ""}</td>
            <td style="text-align:center;">${retailPrice.toFixed(1)}</td>
            <td style="text-align:center;">${item.profitP || ""}</td>
            <td style="text-align:center;">
                <input class="w-75 bg-transparent border-0 text-center" type="number" id="qt-${index}" value="${quantity.toFixed(1)}" <?php if ($fullName !== 'RAVI  NANAYAKKARA') {echo 'disabled';} ?>>
            </td>
            <td style="text-align:center;">${item.expiryDate || ""}</td>
        `;
        tbody.appendChild(tr);

        // Add event listener to log the row details when input value changes
        const qtyInput = tr.querySelector(`#qt-${index}`);
        qtyInput.addEventListener('change', () => {
            logRowDetails(item, qtyInput.value);
        });
    });
}

// Function to log the row details
function logRowDetails(item, newQty) {
    console.log("itemName:", item.name);
    console.log("generic:", item.generic);
    console.log("packSize:", item.packSize);
    console.log("quantity:", newQty);
    
    let packSize = item.packSize;
    let updatedQt;

    if (packSize === null || packSize === '' || packSize === 'null' || packSize <= 0) {
        updatedQt = parseFloat(newQty);
    } else {
        updatedQt = parseFloat(newQty) * parseFloat(item.packSize);
    }

    console.log('updatedQt', updatedQt);

    const rowData = {
        id: item.id || "",
        itemName: item.name,
        generic: item.generic,
        quantity: updatedQt,
        remarks: item.remarks || "" 
    };

    const formData = new URLSearchParams();
    formData.append("rows[0][id]", rowData.id);
    formData.append("rows[0][itemName]", rowData.itemName);
    formData.append("rows[0][generic]", rowData.generic);
    formData.append("rows[0][quantity]", rowData.quantity);
    formData.append("rows[0][remarks]", rowData.remarks);

    fetch('../../../../attributes/sendMedicines.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: formData.toString(),
    })
    .then(response => response.text())
    .then(text => {
        try {
            const data = JSON.parse(text);
            
            // Check if data is an array or an object
            if (Array.isArray(data)) {
                data.forEach(response => handleServerResponse(response));
            } else {
                handleServerResponse(data);
            }
        } catch (error) {
            console.error('Failed to parse JSON:', error);
            showToast('Failed To Update');
        }
    })
    .catch((error) => {
        console.error('Fetch Error:', error);
    });
}

function handleServerResponse(response) {
    if (response.success) {
        console.log('Server Response:', response.message || 'Success');
        console.log('Received Data:', response.received || 'No data received');
        showToast('Stock Updated Successfully');
    } else {
        console.error('Server Error:', response.error);
        console.log('Received Data:', response.received || 'No data received');
        showToast('Failed To Update');
    }
}



function showToast(message, duration = 3000) {
            const toast = document.getElementById('toast');
            toast.textContent = message;
            toast.className = 'show';
            setTimeout(() => {
                toast.className = toast.className.replace('show', '');
            }, duration);
        }





    // Call fetchMedicines function to fetch and process the data
    fetchMedicines();
    const tbody = document.querySelector('#products-list tbody');
        for (let i = 1; i <= 350; i++) {
            const row = document.createElement('tr');
            row.innerHTML = `
                <td>Product ${i}</td>
                <td>${Math.floor(Math.random() * 100)}</td>
                <td>$${(Math.random() * 1000).toFixed(2)}</td>
            `;
            tbody.appendChild(row);
        }

        document.getElementById('export').addEventListener('click', function() {
            const { jsPDF } = window.jspdf;
            const doc = new jsPDF('p', 'pt', 'a4');
            const table = document.getElementById('products-list');

            const pageHeight = doc.internal.pageSize.height;
            const margin = 20; // Margin at the top and bottom of each page
            const lineHeight = 15; // Approximate height of each row
            const headerHeight = 30; // Height of the table header
            const maxRowsPerPage = Math.floor((pageHeight - 2 * margin - headerHeight) / lineHeight);

            const rows = table.querySelectorAll('tbody tr');
            const totalRows = rows.length;
            const totalPages = Math.ceil(totalRows / maxRowsPerPage);

            const spinnerOverlay = document.getElementById('spinner-overlay');
            const progressCounter = document.getElementById('progress-counter');
            spinnerOverlay.classList.remove('hidden');

            let processedPages = 0;

            function updateProgress() {
                const progress = Math.round((processedPages / totalPages) * 100);
                progressCounter.textContent = `${progress}%`;
            }

            function addEmptyColumns(row) {
                const emptyColumn1 = document.createElement('td');
                const emptyColumn2 = document.createElement('td');
                emptyColumn1.style.width = '150px';
                emptyColumn2.style.width = '150px';
                row.appendChild(emptyColumn1);
                row.appendChild(emptyColumn2);
            }

            function capturePage(pageIndex) {
                const startRow = pageIndex * maxRowsPerPage;
                const endRow = Math.min(startRow + maxRowsPerPage, totalRows);
                const pageRows = Array.from(rows).slice(startRow, endRow);

                const pageTable = document.createElement('table');
                pageTable.style.width = '100%';
                pageTable.style.borderCollapse = 'collapse';
                pageTable.style.border = '1px solid black';
                const headerRow = table.querySelector('thead tr').cloneNode(true);
                addEmptyColumns(headerRow);
                Array.from(headerRow.cells).forEach(cell => {
                    cell.style.textAlign = 'center';
                    cell.style.border = '1px solid black';
                });
                pageTable.innerHTML = `<thead class="m-1" >${headerRow.outerHTML}</thead>`;
                const pageBody = document.createElement('tbody');

                pageRows.forEach(row => {
                    const clonedRow = row.cloneNode(true);
                    addEmptyColumns(clonedRow);
                    Array.from(clonedRow.cells).forEach(cell => {
                        cell.style.border = '1px solid black';
                    });
                    pageBody.appendChild(clonedRow);
                });

                pageTable.appendChild(pageBody);

                const hiddenDiv = document.createElement('div');
                hiddenDiv.style.position = 'absolute';
                hiddenDiv.style.left = '-9999px';
                document.body.appendChild(hiddenDiv);
                hiddenDiv.appendChild(pageTable);

                setTimeout(() => {
                    html2canvas(pageTable, {
                        useCORS: true,
                        scale: 1
                    }).then(canvas => {
                        const imgData = canvas.toDataURL('image/png');
                        const imgWidth = doc.internal.pageSize.getWidth() - 2 * margin;
                        const imgHeight = (canvas.height * imgWidth) / canvas.width;

                        if (pageIndex > 0) {
                            doc.addPage();
                        }
                        doc.addImage(imgData, 'PNG', margin, margin, imgWidth, imgHeight);

                        processedPages++;
                        updateProgress();

                        if (processedPages === totalPages) {
                            const currentDate = new Date().toISOString().split('T')[0];
                            const fileName = `STOCK ${currentDate}.pdf`;
                            doc.save(fileName);
                            document.body.removeChild(hiddenDiv);
                            spinnerOverlay.classList.add('hidden');
                        } else {
                            capturePage(pageIndex + 1);
                        }
                    }).catch(error => {
                        console.error('Error capturing page:', error);
                        spinnerOverlay.classList.add('hidden');
                    });
                }, 500);
            }

            capturePage(0);
        });     
           </script> 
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
