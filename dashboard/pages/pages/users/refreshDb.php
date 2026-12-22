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
  <title>Refresh DB</title>
  <?php include '../../../includes/head.php'; ?>
  
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</head>

<body class="bg-gray-50 text-gray-800 font-sans antialiased overflow-x-hidden">
  
  <?php include '../../../includes/sidebar.php'; ?>
  <?php include '../../../includes/navbar.php'; ?>

  <main class="xl:ml-64 pt-16 min-h-screen flex flex-col transition-all duration-300">
    <div class="p-6 flex-grow">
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
    </div>
  </main>
  
  <?php include '../../../includes/footer.php'; ?>
