<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../../../index.php");
    exit();
}
// Extract page title from old file if possible
$pageTitle = "REPORTS";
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
        <div class="card  ">
          <!-- Card header -->
          <div class="d-lg-flex">
            <div class="ms-auto  my-auto">
              <div class="ms-auto my-auto">
                <form methq="post" id="addUserForm">
                  <div class="modal fade" id="addUserModal" tabindex="-1" aria-labelledby="addUserModalLabel" aria-hidden="true">
                    <div class="modal-dialog">
                      <div class="modal-content">
                        <div class="modal-header">
                          <h5 class="modal-title" id="addUserModalLabel">Add User</h5>
                          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                          <div class="row mt-1">
                            <div class="col-3">
                              <label for="userCode" class="form-label">User ID</label>
                            </div>
                            <div class="col-9">
                              <input type="text" style=" border: 1px solid(blue); border-radius: 5px; width: 80%; " id="userId" name="userId" value="<?php echo $lastId + 1 ?>" disabled>
                            </div>
                          </div>
                          <div class="row mt-1">
                            <div class="col-3">
                              <label for="userCode" class="form-label">User Code</label>
                            </div>
                            <div class="col-9">
                              <input type="text" style=" border: 1px solid(blue); border-radius: 5px; width: 80%; " id="userCode" name="userCode">
                            </div>
                          </div>
                          <div class="row mt-1">
                            <div class="col-3">
                              <label for="fullName" class="form-label">Full Name</label>
                            </div>
                            <div class="col-9">
                              <input type="text" style=" border: 1px solid(blue); border-radius: 5px;  width: 80%; " id="fullName" name="fullName">
                            </div>
                          </div>
                          <div class="row mt-1">
                            <div class="col-3">
                              <label for="userName" class="form-label">User Name</label>
                            </div>
                            <div class="col-9">
                              <input type="text" style=" border: 1px solid(blue); border-radius: 5px;  width: 80%;" id="userName" name="userName">
                            </div>
                          </div>
                          <div class="row mt-1">
                            <div class="col-3">
                              <label for="password" class="form-label">Password</label>
                            </div>
                            <div class="col-9">
                              <input type="text" style=" border: 1px solid(blue); border-radius: 5px;  width: 80%;" id="password" name="password">
                            </div>
                          </div>
                          <div class="row mt-1">
                            <div class="col-3">
                              <label for="userLavel" class="form-label">User Level</label>
                            </div>
                            <div class="col-9">
                              <select class=" form-select " style=" border: 1px solid(blue); border-radius: 5px;  width: 80%;" id="userLevel">
                                <option value="admin">Admin</option>
                                <option value="doctor">Doctor</option>
                                <option value="nurse">Nurse</option>
                              </select>
                            </div>
                          </div>
                        </div>
                        <div class="modal-footer">
                          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                          <button type="submit" class="btn btn-primary" id="saveUser">Save User</button>
                        </div>
                      </div>
                      <!-- Add more input fields for other user information as needed -->
                    </div>
                  </div>
                </form>
              </div>
            </div>
          </div>
          <div class="card-body px-0 pb-0">
            <div class="table-responsive">
              <table class="table table-flush" id="products-list">
                <thead class="thead-light">
                  <tr>
                    <th>ID</th>
                    <th>User Code</th>
                    <th>Full Name</th>
                    <th>User Name</th>
                    <th>Pass Word</th>
                    <th>User level</th>
                    <th class="text-center">Action</th>
                  </tr>
                </thead>
                <tbody>
                </tbody>
                <tfoot>
                </tfoot>
              </table>
            </div>
            <script>
              // JavaScript code to collect form data and send it to PHP script
              document.getElementById("addUserForm").addEventListener("submit", function(event) {
                event.preventDefault(); // Prevent the default form submission

                // Collect form data
                var userId = document.getElementById("userId").value;
                var userCode = document.getElementById("userCode").value;
                var fullName = document.getElementById("fullName").value;
                var userName = document.getElementById("userName").value;
                var password = document.getElementById("password").value;
                var userLevel = document.getElementById("userLevel").value;

                // Create an object to hold the data
                var formData = {
                  userId: userId,
                  userCode: userCode,
                  fullName: fullName,
                  userName: userName,
                  password: password,
                  userLevel: userLevel
                };
                console.log("formData", formData);
                // Send the data to PHP script using AJAX
                var xhr = new XMLHttpRequest();
                xhr.open("POST", "../../../../attributes/sendUserData.php", true);
                xhr.setRequestHeader("Content-Type", "application/json");
                xhr.onreadystatechange = function() {
                  if (xhr.readyState === 4 && xhr.status === 200) {
                    // Handle the response from the server if needed
                    console.log(xhr.responseText);
                    location.reload();
                  }
                };
                xhr.send(JSON.stringify(formData));
              });

              var loggedInUserFullName = '<?php echo $fullName; ?>';
              // Define a function to fetch data from the PHP script and populate the HTML table
              function fetchDataAndPopulateTable() {
    // Make an AJAX request to the PHP script
    var xhr = new XMLHttpRequest();
    xhr.open('GET', '../../../../attributes/fetchUser.php', true);
    xhr.onreadystatechange = function() {
        if (xhr.readyState === 4) {
            if (xhr.status === 200) {
                // Parse the JSON response
                var responseData = JSON.parse(xhr.responseText);

                // Get the table body element
                var tbody = document.querySelector('#products-list tbody');

                // Clear existing table rows
                tbody.innerHTML = '';

                // Iterate over the response data and populate the table rows
                responseData.forEach(function(rowData) {
                    // Create a new table row
                    var row = document.createElement('tr');

                    // Iterate over each property in the row data
                    Object.keys(rowData).forEach(function(key, index) {

                    //  console.log(rowData); // Log the full row data object
                    //  console.log( rowData['fullName'], '===', loggedInUserFullName.trim()); // Log to check full_name
                        // Create a new table data cell
                        var cell = document.createElement('td');

                        // Check if the field is 'password' and hide it if the logged-in user is not 'RAVI NANAYAKKARA'
                        if (key === 'password' && loggedInUserFullName.trim() !== 'RAVI  NANAYAKKARA') {
                            cell.textContent = '*****'; // Mask the password
                        } else {
                            cell.textContent = rowData[key]; // Display the value for other fields
                        }

                        // Append the cell to the row
                        row.appendChild(cell);

                        // Append additional td element to the last column for actions
                        if (index === Object.keys(rowData).length - 1) {
                            var actionCell = document.createElement('td');
                            actionCell.classList.add('text-sm', 'text-start');
                          //  console.log( rowData['full_name'], '===' ,loggedInUserFullName.trim())
                            
                            // Check if the logged-in user is 'RAVI NANAYAKKARA' or the row's full name matches the session user's full name
                            if (loggedInUserFullName.trim() === 'RAVI  NANAYAKKARA' || rowData['fullName'] === loggedInUserFullName.trim()) {
                                actionCell.innerHTML = `
                                    <a href="javascript:;" class="edit-button mx-3" data-bs-toggle="tooltip" data-bs-original-title="Edit User">
                                        <i class="material-icons text-secondary position-relative text-lg">drive_file_rename_outline</i>
                                    </a>
                                    <a href="javascript:;" class="delete-button" data-bs-toggle="tooltip" data-bs-original-title="Delete product">
                                        <i class="material-icons text-secondary position-relative text-lg">delete</i>
                                    </a>
                                `;
                            } else {
                               
                            }

                            row.appendChild(actionCell);
                        }
                    });

                    // Append the row to the table body
                    tbody.appendChild(row);
                });

                // Event delegation for edit and delete buttons
                tbody.addEventListener('click', function(event) {
                    // Check if the clicked element has the class 'edit-button'
                    if (event.target.closest('.edit-button')) {
                        // Find the row corresponding to the clicked edit button
                        var row = event.target.closest('tr');
                        var rowIndex = Array.from(tbody.children).indexOf(row);
                        var rowData = responseData[rowIndex];

                        console.log('Edit button clicked for row:', rowData);
                        openModalIfAllowed(rowData);
                    }

                    // Check if the clicked element has the class 'delete-button'
                    if (event.target.closest('.delete-button')) {
                        var row = event.target.closest('tr');
                        var rowIndex = Array.from(tbody.children).indexOf(row);
                        var rowData = responseData[rowIndex];

                        console.log('Delete button clicked for row:', rowData);
                        deleteRow(rowData);
                    }
                });
            } else {
                console.error('Error fetching data. Status code: ' + xhr.status);
            }
        }
    };
    xhr.send();
}




              // Call the function to fetch data and populate the table
              fetchDataAndPopulateTable();

              function deleteRow(rowData) {
                // Confirm deletion with the user
                if (confirm('Are you sure you want to delete this?')) {
                  const id = rowData.id;
                  const table = 'system_user';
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
              }



              // Get a reference to the modal element
              var myModal = new bootstrap.Modal(document.getElementById('addUserModal'));

              // Function to open the modal if 'a' is greater than or equal to 0
              function openModalIfAllowed(rowData) {
                document.getElementById('userId').value = rowData.id;
                document.getElementById('fullName').value = rowData.fullName;
                document.getElementById("userCode").value = rowData.userCode;
                document.getElementById("userName").value = rowData.userName;
                document.getElementById("password").value = rowData.password;
                document.getElementById("userLevel").select = rowData.userLevel;
                myModal.show();
              }

              // Call the openModalIfAllowed function when needed, for example:
              //openModalIfAllowed(); // This will open the modal if 'a' is greater than or equal to 0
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
    <script>
      if (document.getElementById('products-list')) {
        const dataTableSearch = new simpleDatatables.DataTable("#products-list", {
          searchable: true,
          fixedHeight: false,
          perPage: 7
        });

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
      };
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
