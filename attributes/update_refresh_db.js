const fs = require('fs');
const file = 'c:/xampp/htdocs/jeewaka/Jeewaka-Medical-Center/dashboard/pages/pages/users/refreshDb.php';
let content = fs.readFileSync(file, 'utf8');

// 1. Title
content = content.replace('<title>\n    User Details\n  </title>', '<title>\n    Refresh Database\n  </title>');

// 2. Remove active from USERS
content = content.replace('<a class="nav-link active " href="./reports.php"', '<a class="nav-link " href="./reports.php"');

// 3. Add REFRESH DB to sidenav
const grnNav = `<li class="nav-item">
                <a class="nav-link text-white " href="./grnView.php">
                  <span class="sidenav-mini-icon"> GRN </span>
                  <span class="sidenav-normal  ms-3  ps-1">GRN REPORT</span>
                </a>
              </li>`;
const refreshNav = `${grnNav}
              <li class="nav-item" <?php if ($fullName != 'RAVI  NANAYAKKARA') { echo 'hidden'; } ?>>
                <a class="nav-link active text-white" href="./refreshDb.php">
                  <span class="sidenav-mini-icon"> R </span>
                  <span class="sidenav-normal  ms-3  ps-1">REFRESH DB</span>
                </a>
              </li>`;
content = content.replace(grnNav, refreshNav);

// 4. Header title
content = content.replace('<h5 class="m-2">USERS</h5>', '<h5 class="m-2">REFRESH DATABASE</h5>');

// 5. Remove Add User button
content = content.replace('<a href="" class="btn bg-gradient-info btn-sm mb-0" data-bs-toggle="modal" data-bs-target="#addUserModal">+&nbsp; New User</a>', '');

// 6. Replace main card content
const startIndex = content.indexOf('<div class="card  ">');
const endIndexStr = `//openModalIfAllowed(); // This will open the modal if 'a' is greater than or equal to 0
            </script>
          </div>
        </div>
      </div>`;
const endIndex = content.indexOf(endIndexStr) + endIndexStr.length;

const newCardContent = `<div class="card p-4">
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
                list.innerHTML += \`<li class="list-group-item d-flex justify-content-between align-items-center">
                  \${table}
                  <span class="badge bg-primary rounded-pill">\${count} rows</span>
                </li>\`;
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
              alert(data.message + '\\nRows deleted: ' + JSON.stringify(data.counts));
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
      </script>`;

content = content.substring(0, startIndex) + newCardContent + content.substring(endIndex);

fs.writeFileSync(file, content, 'utf8');
