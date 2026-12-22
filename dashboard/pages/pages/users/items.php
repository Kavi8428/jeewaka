<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../../../index.php");
    exit();
}
// Extract page title from old file if possible
$pageTitle = "ITEMS";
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
          <div class="card ">
            <!-- Card header -->
            <div class="card-header pb-0">
              <div class="d-lg-flex">
                <div class="ms-auto  my-auto mt-lg-0">
                  <div class="ms-auto my-auto ">
                    <form methq="post" id="addUserForm">
                    <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
                    <div class="modal-dialog  modal-xl ">
                      
                      <div class="modal-content w-100">
                        <div class="modal-header">
                          <h5 class="modal-title" id="addUserModalLabel">Add Items</h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="container">
                                <div class="row">
                                    
                                </div>
                                <div class="row ">
                                    <div class="col-12">
                                        <table class="">
                                            <thead>
                                                <tr>
                                                    <th></th>
                                                    <th>Item Name</th>
                                                    <th>Generic</th>
                                                    <th>Remarks</th>
                                                    <th>Quantity</th>
                                                </tr>
                                            </thead>
                                            <tbody id="userRows">
                                                <!-- User rows will be dynamically added here -->
                                                
                                            </tbody>
                                        </table>
                                        <div class="text-end" >
                                        <button type="button" class="btn btn-transparent" id="addModelRow"> <i class="fa fa-plus" aria-hidden="true"></i> </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                            <button type="submit" class="btn btn-info" id="saveUser">Save Item</button>

                        </div>
                      </div>
                      <!-- Add more input fields for other user information as needed -->
                  </div>
                
                  </form>
                </div>
              </div>

            </div>
           <!-- <button class="btn btn-outline-info btn-sm export mb-0 mt-sm-0 mt-1" data-type="csv" type="button" name="button">Export</button> -->

        </div>
        
    </div>
            <div class="card-body px-0 pb-0">
              <div >
              <table class="table table-bordered text-sm ms-1 " id="products-list">
                  <thead class="thead-light">
                    <tr>
                      <th>ID</th>
                      <th>INAME</th>
                      <th>MREP</th>
                      <th>GEN</th>
                      <th>RP(Rs)</th>
                      <th>QT</th>
                      <th>REMARKS</th>
                      <th class="text-center" >ACTION</th>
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

 // Define a function to fetch data from the PHP script and populate the HTML table
 function fetchDataAndPopulateTable() {
  // Make an AJAX request to fetch the main data
  var xhr = new XMLHttpRequest();
  xhr.open('GET', '../../../../attributes/fetchMedi4Grn.php', true);
  xhr.onreadystatechange = function() {
    if (xhr.readyState === 4) {
      if (xhr.status === 200) {
        var responseData = JSON.parse(xhr.responseText);

        // Create a map for item names to rep codes and names
        var itemRepMap = {};

        // Fetch all necessary data in parallel
        Promise.all([
          fetch('../../../../attributes/fetchMediRepItem.php').then(response => response.json()),
          fetch('../../../../attributes/fetchMedicalRep.php').then(response => response.json())
        ]).then(([repItemData, medicalRepData]) => {
          // Map item names to rep codes
          repItemData.forEach(item => {
            if (!itemRepMap[item.mediItem.trim()]) {
              itemRepMap[item.mediItem.trim()] = [];
            }
            itemRepMap[item.mediItem.trim()].push(item.repCode);
          });

          // Map rep codes to rep names
          var repNameMap = {};
          medicalRepData.forEach(rep => {
            repNameMap[rep.id] = rep.name;
          });

          // Get the table body element
          var tbody = document.querySelector('#products-list tbody');
          tbody.innerHTML = '';

          // Build the table rows
          var rowsHtml = responseData.map(rowData => {
            var id = rowData.id;
            var iname = rowData.name;
            var gen = rowData.mediName;
            var remarks = rowData.remark;
            var rp = rowData.cost;
            var qt = rowData.qt;
            var mrep = '';

            // Get the representative names if available
            if (itemRepMap[iname.trim()]) {
              mrep = itemRepMap[iname.trim()]
                .map(repCode => repNameMap[repCode])
                .filter(Boolean)
                .join(', ');
            }

            // Build the row HTML
            return `
              <tr>
                <td>${id}</td>
                <td>${iname}</td>
                <td>${mrep || ''}</td>
                <td>${gen}</td>
                <td>${rp}</td>
                <td>${qt}</td>
                <td>${remarks}</td>
                <td class="text-sm text-start">
                  <a href="javascript:;" class="edit mx-3" data-bs-toggle="tooltip" data-bs-original-title="Edit product">
                    <i class="material-icons text-secondary position-relative text-lg">drive_file_rename_outline</i>
                  </a>
                  <a href="javascript:;" class="delete" data-bs-toggle="tooltip" data-bs-original-title="Delete product">
                    <i class="material-icons text-secondary position-relative text-lg">delete</i>
                  </a>
                </td>
              </tr>`;
          }).join('');

          // Update the table body in one go
          tbody.innerHTML = rowsHtml;

          // Attach event listeners for edit and delete buttons
          tbody.querySelectorAll('.edit').forEach((editBtn, index) => {
            editBtn.addEventListener('click', function() {
              openModalIfAllowed(responseData[index]);
            });
          });
          tbody.querySelectorAll('.delete').forEach((deleteBtn, index) => {
            deleteBtn.addEventListener('click', function() {
              deleteRow(responseData[index]);
            });
          });

        }).catch(error => {
          console.error('Error fetching additional data:', error);
          alert('SOMETHING NOT CORRECT. PLEASE CONTACT DEVELOPER');
        });

      } else {
        console.error('Error fetching data. Status code: ' + xhr.status);
        alert('SOMETHING NOT CORRECT. PLEASE CONTACT DEVELOPER');
      }
    }
  };
  xhr.send();
}


// Helper function to create a table cell with the given content
function createCell(content) {
  var cell = document.createElement('td');
  cell.textContent = content;
  return cell;
}




// Call the function to fetch data and populate the table
fetchDataAndPopulateTable();

 myModal = new bootstrap.Modal(document.getElementById('addUserModal'));

// Function to open the modal if 'a' is greater than or equal to 0
function openModalIfAllowed(rowData) {
  console.log("rowData",rowData)
      document.getElementById('id').value = rowData.id;
      document.getElementById('itemName').value = rowData.name;
      document.getElementById('generic').value = rowData.mediName;
      document.getElementById("remarks").value = rowData.remark;
      document.getElementById("quantity").value = rowData.qt;
      myModal.show();
}



function deleteRow(rowData) {
  // Confirm deletion with the user
  
    confirm('Are you sure you want to delete this?')
    const id = rowData.id;
    const table = 'medicines';
    const primaryKey = 'id';

    // Create a FormData object to send data via POST request
    const formData = new FormData();

    // Append individual fields to the FormData object
    formData.append('id', id);
    formData.append('table', table);
    formData.append('primaryKey', primaryKey);

    // Make an AJAX POST request to the PHP script
    fetch('../../../../attributes/publicDelete.php', {
      method: 'POST',
      body: formData
    })
      .then(response => {
        if (response.ok) {
          console.log('response', response);

          // Handle success response if needed
          alert(id + ' is deleted successfully!');
          // Optionally, you can redirect to another page after successful deletion
         window.location.href = '';
        } else {
          // Handle error response if needed
          alert('Something went wrong. Please contact the developer.');
          console.error('Error deleting row:', response.statusText);
        }
      })
      .catch(error => {
        alert('Something went wrong. Please contact the developer.');
        console.error('Error deleting row:', error);
      });
  }




// Function to add a new row
function addModelRow() {
   // console.log("Adding a new row...");
    var newRow = `
        <tr>
            <td><input type="text" name="id" id="id" class="form-control" hidden ></td>
            <td><input type="text" name="itemName" id="itemName" class="form-control" placeholder="Item Name"></td>
            <td><input type="text" name="generic" id="generic" class="form-control" placeholder="Generic"></td>
            <td><input type="text" name="remarks" id="remarks" class="form-control" placeholder="Remarks"></td>
            <td>
              <input type="text" name="quantity" id="quantity" class="form-control"  
                      <?php if ($fullName !== 'RAVI  NANAYAKKARA') {
                          echo 'disabled';
                      } ?> 
              >
            </td>
        </tr>
    `;
    $('#userRows').append(newRow);}

// Function to remove a row
$(document).on('click', '.removeRow', function () {
   // console.log("Removing a row...");
    $(this).closest('.row').remove();
});

// Add row button click event
$('#addModelRow').click(function () {
   // console.log("Add Row button clicked.");
    addModelRow();
});

// Initially add one row
$(document).ready(function () {
   // console.log("Document ready.");
});
addModelRow();


$(document).ready(function () {
    $('#addUserForm').submit(function (event) {
        event.preventDefault(); // Prevent default form submission
        
        // Initialize an array to store form data for each row
        var formDataArray = [];

        document.getElementById("quantity").value

        // Iterate over each table row
        $('#userRows tr').each(function () {
            // Find input fields within the current row
            var id = $(this).find('input[name="id"]').val();
            var itemName = $(this).find('input[name="itemName"]').val();
            var generic = $(this).find('input[name="generic"]').val();
            var remarks = $(this).find('input[name="remarks"]').val();
            var quantity = $(this).find('input[name="quantity"]').val();


            // Create an object with the retrieved data
            var rowData = {
                'id': id,
                'itemName': itemName,
                'generic': generic,
                'quantity': quantity,
                'remarks': remarks
            };

            // Only add row data to formDataArray if all fields are not empty
            if (itemName.trim() !== '' && generic.trim() !== '' && remarks.trim() !== '') {
                formDataArray.push(rowData);
                //console.log('formDataArray',formDataArray)
            }
        });
        
        // Send AJAX request with formDataArray
        $.ajax({
            type: 'POST',
            url: '../../../../attributes/sendMedicines.php',
            data: { rows: formDataArray }, // Pass formDataArray as rows parameter
            dataType: 'json',
            encode: true
        })
        .done(function (data) {
            console.log(data);
            alert('Data saved successfully!');
            location.reload()
        })
        .fail(function (data) {
            console.log(data);
            alert('Error occurred while saving data.');
            location.reload()

        });
    });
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
