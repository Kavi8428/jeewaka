<?php
// pages/inventory/grn/view.php - GRN Report View
$pageTitle = "GRN Report View";
$extraHead = '
  <link href="https://cdn.jsdelivr.net/npm/simple-datatables@latest/dist/style.css" rel="stylesheet" type="text/css">
  <script src="https://cdn.jsdelivr.net/npm/simple-datatables@latest" type="text/javascript"></script>
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
  <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.5.1/jquery.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.19/jspdf.plugin.autotable.min.js"></script>
';
?>

<div class="bg-white rounded-xl shadow-sm border border-gray-100 p-6">
  <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
    <div>
      <h3 class="text-lg font-bold text-gray-800 m-0">GRN Comprehensive Report</h3>
      <p class="text-xs text-gray-500 m-0">Filter Good Receipt Notes by company and export to PDF.</p>
    </div>
    <div class="d-flex align-items-center gap-3">
      <select class="form-select form-select-sm" id="companyFilter" style="width: 200px;">
        <option value="all">All Companies</option>
      </select>
      <button type="button" id="export" class="btn btn-outline-secondary btn-sm">
        <i class="fa fa-file-pdf me-1"></i> Export PDF
      </button>
    </div>
  </div>

  <div class="table-responsive mt-3">
    <table class="table table-hover table-bordered text-sm align-middle w-100" id="products-list">
      <thead class="table-light">
        <tr>
          <th>GRN NO</th>
          <th>IV NUMBER</th>
          <th>COMPANY</th>
          <th>STATUS</th>
          <th>PAYMENT</th>
          <th class="text-end">P_VALUE (Rs)</th>
          <th>DATE</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
  if (document.getElementById('products-list')) {
    fetch("../attributes/fetchGrnProducts.php")
      .then(response => response.json())
      .then(grnProduct => {
        const grnGroups = grnProduct.reduce((groups, row) => {
          if (!groups[row.grnNo]) {
            groups[row.grnNo] = 0;
          }
          groups[row.grnNo] += parseFloat(row.tc || 0);
          return groups;
        }, {});

        fetch("../attributes/fetchGrnData.php")
          .then(response => response.json())
          .then(data => {
            const uniqueCompanies = [...new Set(data.map(row => row.company).filter(Boolean))].sort();
            const companyFilter = document.getElementById('companyFilter');

            uniqueCompanies.forEach(company => {
              const option = document.createElement('option');
              option.value = company;
              option.textContent = company;
              companyFilter.appendChild(option);
            });

            const createTable = (filteredData) => {
              filteredData.sort((a, b) => (a.company || '').localeCompare(b.company || ''));

              if (window.dataTableInstance) {
                window.dataTableInstance.destroy();
              }

              window.dataTableInstance = new simpleDatatables.DataTable("#products-list", {
                data: {
                  headings: ['GRN NO', 'IV NUMBER', 'COMPANY', 'STATUS', 'PAYMENT', 'P_VALUE', 'DATE'],
                  data: filteredData.map(row => {
                    let correctedStatus = (row.status === 'approved' || row.status === 'addMrToStock') ? 'COMPLETED' : (row.status === 'pending') ? 'NOT ADDED' : (row.status || '');
                    let correctedPayment = (row.payment === 'done') ? 'DONE' : 'PENDING';
                    const totalTc = grnGroups[row.id] || 0;

                    return [
                      row.id,
                      row.ivNumber || '',
                      row.company || '',
                      correctedStatus,
                      correctedPayment,
                      totalTc.toFixed(2),
                      row.created_at || '',
                    ];
                  })
                },
                searchable: true,
                fixedHeight: false,
                perPage: 50,
                perPageSelect: [25, 50, 100]
              });
            };

            createTable(data);

            companyFilter.addEventListener('change', function() {
              const selectedCompany = this.value;
              if (selectedCompany === 'all') {
                createTable(data);
              } else {
                const filteredData = data.filter(row => row.company === selectedCompany);
                createTable(filteredData);
              }
            });

            document.getElementById('export').addEventListener('click', function() {
              const { jsPDF } = window.jspdf;
              const doc = new jsPDF();
              const rows = [];
              let totalPValue = 0;

              document.querySelectorAll('#products-list tbody tr').forEach(tr => {
                const row = [];
                tr.querySelectorAll('td').forEach((td, index) => {
                  row.push(td.textContent.trim());
                  if (index === 5) {
                    totalPValue += parseFloat(td.textContent) || 0;
                  }
                });
                if (row.length > 0) rows.push(row);
              });

              rows.push(['', '', '', '', 'Total P_VALUE', totalPValue.toFixed(2), '']);

              doc.autoTable({
                head: [['GRN NO', 'IV NUMBER', 'COMPANY', 'STATUS', 'PAYMENT', 'P_VALUE (Rs)', 'DATE']],
                body: rows,
                headStyles: { fillColor: [37, 99, 235] },
                styles: { fontSize: 8 }
              });

              const currentDate = new Date().toISOString().split('T')[0];
              doc.save(`GRN_Report_${currentDate}.pdf`);
            });
          })
          .catch(error => {
            console.error("Error fetching data:", error);
          });
      });
  }
});
</script>
