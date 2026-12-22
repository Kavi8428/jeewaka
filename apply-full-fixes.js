const fs = require('fs');

let content = fs.readFileSync('home-nfc.php', 'utf8');

// 1. Add API scripts and Loader assets to <head>
const apiHeadTags = `
    <!-- API Service Layer & Loaders -->
    <script src="assets/js/api/patient.js"></script>
    <script src="assets/js/api/doctors.js"></script>
    <script src="assets/js/api/allergies.js"></script>
    <script src="assets/js/api/visits.js"></script>
    <script src="assets/js/api/auth.js"></script>
    <link rel="stylesheet" href="assets/css/loader.css">
    <script src="assets/js/loader.js"></script>
</head>`;

if (!content.includes('assets/js/api/patient.js')) {
    content = content.replace('</head>', apiHeadTags);
}

// 2. Add Full Page Loader HTML just inside <body>
if (!content.includes('id="page-loader"')) {
    content = content.replace(
        /<body[^>]*>/,
        `$&
    <!-- Full Page Loader -->
    <div id="page-loader" class="page-loader-overlay">
        <div class="page-spinner"></div>
        <div class="page-loader-text">Loading Jeewaka Medical Center...</div>
    </div>`
    );
}

// 3. fetchMedicalHistory()
const oldMediHis = `    function fetchMedicalHistory() {
      $.ajax({
        url: './attributes/fetchMediHis.php', // Path to your PHP script
        type: 'GET',
        dataType: 'json',
        success: function(data) {
          initializeMedicalHistorySelect2(data);
        },
        error: function(xhr, status, error) {
          console.error('Error fetching medical history:', error);
        }
      });
    }`;

const newMediHis = `    function fetchMedicalHistory() {
      Loader.showSelect2Loading('.js-example-medical-history');
      AllergyAPI.fetchMedicalHistory().then(data => {
          initializeMedicalHistorySelect2(data);
          Loader.enableSelect2('.js-example-medical-history');
          window.PageLoadState.medicalHistoryLoaded = true;
          window.PageLoadState.checkComplete();
      }).catch(err => {
          Loader.showSelect2Error('.js-example-medical-history', "Failed to load");
          console.error(err);
      });
    }`;

if (content.includes(oldMediHis)) {
    content = content.replace(oldMediHis, newMediHis);
} else {
    content = content.replace(
        /function fetchMedicalHistory\(\) \{[\s\S]*?\}\s*\}\s*\);?\s*\}/,
        newMediHis
    );
}

// 4. fetchAllergies()
const oldAllergies = `function fetchAllergies() {
  $.ajax({
    url: './attributes/fetchAllergies.php', // Path to your PHP script
    type: 'GET',
    dataType: 'json',
    success: function(data) {
      // Extract allergies values from data
      var allergies = data.map(function(item) {
        return item.allergies;
      });

      // Filter out duplicates
      var uniqueAllergies = Array.from(new Set(allergies));

      // Initialize Select2 with unique allergies options
      initializeSelect2(uniqueAllergies);
    },
    error: function(xhr, status, error) {
      console.error('Error fetching allergies:', error);
    }
  });
}`;

const newAllergies = `function fetchAllergies() {
  Loader.showSelect2Loading('.js-example-basic-multiple');
  AllergyAPI.fetchAllergies().then(data => {
      var uniqueAllergies = [...new Set(data.map(item => item.allergies))];
      initializeSelect2(uniqueAllergies);
      Loader.enableSelect2('.js-example-basic-multiple');
      window.PageLoadState.allergiesLoaded = true;
      window.PageLoadState.checkComplete();
  }).catch(err => {
      Loader.showSelect2Error('.js-example-basic-multiple', "Failed to load");
      console.error(err);
  });
}`;

if (content.includes(oldAllergies)) {
    content = content.replace(oldAllergies, newAllergies);
} else {
    content = content.replace(
        /function fetchAllergies\(\) \{[\s\S]*?\}\s*\}\s*\);?\s*\}/,
        newAllergies
    );
}

// 5. fetchPatients()
const oldFetchPatients = `function fetchPatients() {
    fetch('./attributes/fetchPatientNfc.php')
        .then(response => response.json())
        .then(data => {
            window.patientsData = data; // Store globally for NFC lookups
            // Process the fetched data and populate the table
            populateSearchableTable(data);
        })
        .catch(error => console.error('Error fetching data:', error));
}`;

const newFetchPatients = `function fetchPatients() {
    Loader.showTableSkeleton('pastPatient', 6, 7);
    PatientAPI.fetchAllNfc()
        .then(data => {
            window.PageLoadState.patientsLoaded = true;
            window.PageLoadState.checkComplete();
            window.patientsData = data;
            populateSearchableTable(data);
        })
        .catch(error => {
            Loader.showTableError('pastPatient', 6, "Failed to load past patients.");
            console.error('Error fetching data:', error);
        });
}`;

if (content.includes(oldFetchPatients)) {
    content = content.replace(oldFetchPatients, newFetchPatients);
} else {
    content = content.replace(
        /function fetchPatients\(\) \{[\s\S]*?\.catch\(error => console\.error\('Error fetching data:', error\)\);\s*\}/,
        newFetchPatients
    );
}

// 6. logout()
content = content.replace(
    /function logout\(\) \{[\s\S]*?xhr\.send\(\);\s*\}/,
    `function logout() {\n    AuthAPI.logout().then(() => window.location.href = "./index.php").catch(err => console.error(err));\n}`
);

// 7. fetchLastTen
const oldFetchLastTen = `fetch('./attributes/fetchLastTen.php')
    .then(response => response.json())
    .then(initialData => {
        // Log the data to the console
        //console.log("data", initialData);

        // Store the data in the variable
        data = initialData;

        // Extract the last 10 DOB
        var last10DOB = data.slice(0, 11).map(item => item.dob);

        // Get the dropdown menu element
        var dropdownMenu = document.getElementById('dropdownMenuButton');

        // Populate the dropdown menu with the last 10 DOB
        last10DOB.forEach(dob => {
            var option = document.createElement('option');
            option.text = dob;
            dropdownMenu.add(option);
        });

        // Add event listener to the dropdown menu
        dropdownMenu.addEventListener('change', function () {
            // Get the selected DOB
            var selectedDOB = dropdownMenu.value;

            // Call a function to print data based on the selected DOB
            document.getElementById('dateInput').value = selectedDOB;
           // printDataByDOB(selectedDOB);
           handleInputChange(selectedDOB);
        });
    })
    .catch(error => console.error('Error:', error));`;

const newFetchLastTen = `Loader.showSelectLoading('dropdownMenuButton');
PatientAPI.fetchLastTen()
    .then(initialData => {
        data = initialData;
        Loader.enableSelect('dropdownMenuButton', 'PRINT OLD');
        var last10DOB = data.slice(0, 11).map(item => item.dob);
        var dropdownMenu = document.getElementById('dropdownMenuButton');

        last10DOB.forEach(dob => {
            var option = document.createElement('option');
            option.text = dob;
            dropdownMenu.add(option);
        });

        dropdownMenu.addEventListener('change', function () {
            var selectedDOB = dropdownMenu.value;
            document.getElementById('dateInput').value = selectedDOB;
            handleInputChange(selectedDOB);
        });
    })
    .catch(error => {
        Loader.showSelectError('dropdownMenuButton', "Failed");
        console.error('Error:', error);
    });`;

if (content.includes(oldFetchLastTen)) {
    content = content.replace(oldFetchLastTen, newFetchLastTen);
} else {
    content = content.replace(
        /fetch\('\.\/attributes\/fetchLastTen\.php'\)[\s\S]*?\.catch\(error => console\.error\('Error:', error\)\);/,
        newFetchLastTen
    );
}

// 8. fetchDoctors()
const oldFetchDoctors = `    function fetchDoctors() {
        // Make an AJAX request to the PHP file
        var xhr = new XMLHttpRequest();
        xhr.open("GET", "./attributes/fetchDoctors.php", true);
        xhr.onreadystatechange = function () {
            if (xhr.readyState == 4 && xhr.status == 200) {
                // Parse the JSON response
                var data = JSON.parse(xhr.responseText);

                // Call a function to populate select options
                populateSelectOptions(data);
            }
        };
        xhr.send();
    }`;

const newFetchDoctors = `    function fetchDoctors() {
        Loader.showSelectLoading("doctor");
        DoctorAPI.fetchAll().then(data => {
            populateSelectOptions(data);
            Loader.enableSelect("doctor");
            window.PageLoadState.doctorsLoaded = true;
            window.PageLoadState.checkComplete();
        }).catch(err => {
            Loader.showSelectError("doctor", "Failed to load doctors");
            console.error(err);
        });
    }`;

if (content.includes(oldFetchDoctors)) {
    content = content.replace(oldFetchDoctors, newFetchDoctors);
} else {
    content = content.replace(
        /function fetchDoctors\(\) \{[\s\S]*?xhr\.send\(\);\s*\}/,
        newFetchDoctors
    );
}

// 9. fetchPatientCount()
content = content.replace(
    /function fetchPatientCount\(doctorName\) \{[\s\S]*?xhr\.send\(\);\s*\}/,
    `function fetchPatientCount(doctorName) {
    Loader.showInputLoading('patientCount', '...');
    PatientAPI.fetchCount(doctorName)
        .then(response => {
            if (response.success) {
                document.getElementById('patientCount').value = response.patientCount;
                Loader.clearInputLoading('patientCount', response.patientCount);
            }
        })
        .catch(err => {
            Loader.showInputError('patientCount', 'Error');
            console.error(err);
        });
}`
);

// 10. fetchPatientByNfc & getVisitCount
content = content.replace(
    /nfcBadge\.innerText = '\.\.\.';\s*nfcInput\.style\.borderColor = '#d97706';\s*fetch\('\.\/attributes\/fetchPatientByNfc\.php\?card_uid=' \+ encodeURIComponent\(uid\)\)[\s\S]*?\.catch\(err => \{\s*console\.error\('Lookup failed:', err\);\s*nfcBadge\.innerText = 'E';\s*\}\);/,
    `nfcBadge.innerHTML = '<span class="loader-spinner"></span>';
    nfcInput.style.borderColor = '#d97706';
    Loader.showInputLoading('visit_count_display', 'Looking up...');
    PatientAPI.fetchByNfc(uid)
        .then(data => {
            handleResponse(data);
            if (data.status === 'success' && data.data) {
                const patient = data.data;
                Loader.showInputLoading('visit_count_display', 'Loading...');
                VisitAPI.getCount(uid)
                    .then(countResponse => {
                        if (countResponse.success) {
                            document.getElementById('visit_count_display').value = countResponse.visitCount;
                            Loader.clearInputLoading('visit_count_display', countResponse.visitCount);
                        }
                    })
                    .catch(err => {
                        Loader.showInputError('visit_count_display', 'Error');
                        console.error('Error fetching visit count:', err);
                    });
            }
        })
        .catch(err => {
            console.error('Lookup failed:', err);
            nfcBadge.innerText = 'E';
            Loader.showInputError('visit_count_display', 'Failed');
        });`
);

fs.writeFileSync('home-nfc.php', content);
console.log('Full application of JS API Service Layer & Loaders complete!');
