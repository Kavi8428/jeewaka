<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../../../index.php");
    exit();
}
// Extract page title from old file if possible
$pageTitle = "ORDERLIST";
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
    <div class="py-4">
        <div id ="hot"></div>
    </div>

 <!-- Your HTML code remains unchanged -->
                <!-- First, load jQuery -->
                <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
                <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
                <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
                <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" integrity="sha512-BNaRQnYJYiPSqHHDb58B0yaPfCu+Wgds8Gp/gU33kqBtgNS4tSPHuGibyoeqMV/TJlSKda6FXzoEyYGjTe+vXA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
                <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.13/jspdf.plugin.autotable.min.js"></script>
                <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
                <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
                <script src="https://cdn.jsdelivr.net/npm/handsontable/dist/handsontable.full.min.js"></script>
                <script src="https://cdn.jsdelivr.net/npm/hyperformula/dist/hyperformula.full.min.js"></script>
                <script src="https://cdn.jsdelivr.net/npm/xlsx/dist/xlsx.full.min.js"></script>
                <script src="https://cdn.jsdelivr.net/npm/xlsx@0.18.5/dist/xlsx.full.min.js"></script>
                <!-- Your script using Select2 -->
                <script>
    function getOrderMonthFromUrl() {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get('order_month');
    }

    // Fetch the data
    fetch('../../../../attributes/fetchOrders.php')
        .then(response => response.json())
        .then(data => {
            console.log('Raw data:', data);

            // Get the order_month from the URL
            const urlOrderMonth = getOrderMonthFromUrl();
            console.log('Order month from URL:', urlOrderMonth);

            if (urlOrderMonth) {
                // Filter the data based on the order_month
                const filteredData = data.filter(order => order.order_month.startsWith(urlOrderMonth));
                
                // Log the filtered data
                console.log('Filtered data:', filteredData);
                
                // Populate Handsontable with the filtered data
                populateHandsonTable(filteredData);
            } else {
                console.log('No order_month specified in the URL');
            }
        })
        .catch(error => {
            console.error('Error:', error);
        });

        function populateHandsonTable(data) {
    console.log('Raw data:', data);

    // Specify the fields to exclude
    const excludeFields = ['id', 'updated_at'];

    // Filter out the excluded fields from the headers and rows
    const filteredData = data.map(row => {
        const filteredRow = {};
        Object.keys(row).forEach(key => {
            if (!excludeFields.includes(key)) {
                filteredRow[key] = row[key];
            }
        });
        return filteredRow;
    });

    // Convert data to array format for Handsontable
    const headers = Object.keys(filteredData[0]);
    const rows = filteredData.map(Object.values);
    const columnLetters = headers.map((header, index) => String.fromCharCode(65 + index)); // A, B, C, ...

    const container = document.getElementById('hot');
    const hot = new Handsontable(container, {
        data: rows,
        rowHeaders: true,
        colHeaders: true,
        licenseKey: 'non-commercial-and-evaluation', // for non-commercial use
        nestedHeaders: [
            columnLetters, // A, B, C, ...
            headers        // Original headers
        ],
        contextMenu: true,
        formulas: {
            engine: HyperFormula
        },
        width: '100%',
        height: 500,
        stretchH: 'all',
        filters: true,
        manualColumnResize: true,
        manualRowResize: true,
        mergeCells: true,
        autoColumnSize: true,
        autoRowSize: true,
        cell: [
            {row: 1, col: 1, className: 'htCenter htMiddle'},
            {row: 2, col: 2, className: 'htRight htMiddle'},
        ],
        cells: function (row, col, prop) {
            const cellProperties = {};
            if (col > 0) {
                cellProperties.type = 'numeric';
                cellProperties.numericFormat = {
                    pattern: '0,0.00',
                    culture: 'en-US'
                };
            }
            return cellProperties;
        }
    });

    // Example: Add SUM formula (ensuring the cell reference is valid)
    if (rows.length > 5) {
        hot.setDataAtCell(5, 1, '=SUM(B2:B5)');
    }

    // Example: Freeze first column
    hot.updateSettings({
        fixedColumnsLeft: 1
    });

    // Example: Freeze first row
    hot.updateSettings({
        fixedRowsTop: 1
    });

    // Add custom cell renderer (optional)
    Handsontable.renderers.registerRenderer('customRenderer', function(hotInstance, TD, row, col, prop, value, cellProperties) {
        Handsontable.renderers.TextRenderer.apply(this, arguments);
        TD.style.backgroundColor = '#EEE';
        TD.style.color = '#333';
    });

    hot.updateSettings({
        cells: function (row, col) {
            const cellProperties = {};
            if (row === 0) {
                cellProperties.renderer = 'customRenderer';
            }
            return cellProperties;
        }
    });
// Fixing the download functionality
document.getElementById('download').addEventListener('click', function() {
    const exportData = [columnLetters, headers, ...rows];
    const ws = XLSX.utils.aoa_to_sheet(exportData);
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Sheet1');

    // Get the current date in YYYY-MM-DD format
    const currentDate = new Date().toISOString().split('T')[0];
    // Set the file name with the .xlsx extension
    const fileName = `Order List ${currentDate}.xlsx`;

    // Write the file
    XLSX.writeFile(wb, fileName);
});

}


//<button id="download" class="btn" >Download as Excel</button>

</script>


<div class="fixed-plugin">
    <a id="download" class="fixed-plugin-button bg-danger text-dark position-fixed px-3 py-2">
      <i class="material-icons py-2">download</i>
    </a>
    </div>
      <!-- End Migrated Content -->

    </div>
  </main>

  <?php include '../../../includes/footer.php'; ?>
