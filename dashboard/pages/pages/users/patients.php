<?php
session_start();
if (!isset($_SESSION["user_id"])) {
    header("Location: ../../../../index.php");
    exit();
}
// Extract page title from old file if possible
$pageTitle = "PATIENTS";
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
      <div id="example"></div>

    <script>
    // Function to convert a date string to Sri Lankan time format
    function convertToSriLankanTime(dateString) {
        const date = new Date(dateString);
        // Offset for Sri Lanka Standard Time (SLST) is UTC+5:30
        const sriLankanOffset = 5.5 * 60 * 60 * 1000;
        const sriLankanTime = new Date(date.getTime() + sriLankanOffset);
        
        // Format the date to yyyy/mm/dd
        const formattedDate = sriLankanTime.getFullYear() + '/' + 
                              String(sriLankanTime.getMonth() + 1).padStart(2, '0') + '/' + 
                              String(sriLankanTime.getDate()).padStart(2, '0');
        
        // Format the time to hh:mm:ss AM/PM
        const formattedTime = sriLankanTime.toLocaleTimeString();
        
        return `${formattedDate} ${formattedTime}`; // Concatenate date and time
    }

    // Fetch data from the PHP script
    fetch('../../../../attributes/fetchPatientDeta.php')
        .then(response => response.json())
        .then(data => {
            // Extract and filter relevant fields for Handsontable
            console.log('data', data);
            const hotData = data
                .filter(item => item.name && item.name.trim() !== '' && item.dob !== '0000-00-00')
                .map(item => ({
                    serial: item.serial,
                    name: item.name,
                    dob: item.dob,
                    tel: item.tel,
                    lv: convertToSriLankanTime(item.created_at) ,// Convert to Sri Lankan time
                    nfc_card_id: item.nfc_card_id || '-',
                    jd: item.jd,
                    jmc:item.jmc,
                    received:item.received,
                    remain:item.remain

                }));

            // Create Handsontable instance
            const container = document.getElementById('example');
            const hot = new Handsontable(container, {
                data: hotData,
                colHeaders: ['Serial', 'Name', 'Date of Birth', 'Telephone', 'Date & Time', 'NFC Card ID', 'JD', 'JMC','Received','NP'],
                columns: [
                    { data: 'serial' },
                    { data: 'name' },
                    { data: 'dob' },
                    { data: 'tel' },
                    { data: 'lv' },
                    { data: 'nfc_card_id' },
                    { data: 'jd' },
                    { data: 'jmc' },
                    { data: 'received' },
                    { data: 'remain' }

                ],
                rowHeaders: true,
                width: '100%',
                height: 550,
                stretchH: 'all',
                filters: true,
                fixedRowsTop: 0,  // Fix the headers
                licenseKey: 'non-commercial-and-evaluation', // for non-commercial use
                dropdownMenu: true,
                columnSorting: true,
                afterChange: function(changes, source) {
                    if (source === 'loadData') {
                        return; 
                    }

                    changes.forEach(([row, prop, oldValue, newValue]) => {
                        if (prop === 'nfc_card_id' && oldValue !== newValue) {
                            const serial = this.getDataAtRowProp(row, 'serial');
                            const nurse = 'Admin'; // Or fetch from session if available
                            
                            // If they typed '-', treat it as clearing the ID
                            const finalNfcId = (newValue === '-') ? '' : newValue;

                            fetch('../../../../attributes/updatePatientNfc.php', {
                                method: 'POST',
                                headers: {
                                    'Content-Type': 'application/x-www-form-urlencoded',
                                },
                                body: 'serial=' + encodeURIComponent(serial) + '&nfc_card_id=' + encodeURIComponent(finalNfcId) + '&nurse=' + encodeURIComponent(nurse)
                            })
                            .then(response => response.json())
                            .then(data => {
                                if(!data.success) {
                                    alert('Failed to update NFC ID: ' + data.message);
                                }
                            })
                            .catch(error => {
                                console.error('Error:', error);
                                alert('Error saving NFC ID');
                            });
                        }
                    });
                }
            });
        })
        .catch(error => console.error('Error:', error));
</script>
      <!-- End Migrated Content -->

    </div>
  </main>

  <?php include '../../../includes/footer.php'; ?>
