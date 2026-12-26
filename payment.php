<?php
session_start();

// Include connection file
require_once './connection.php';
require_once __DIR__ . '/dashboard/includes/access_control.php';

// Enforce Cashier terminal access policy
require_access('page:payment');

// Check if user_id is set in session
if (isset($_SESSION["user_id"])) {
  $user_id = $_SESSION["user_id"];

  // Prepare SQL query
  $sql = "SELECT name AS fullName, user_code AS userCode FROM user WHERE id = ?";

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
    $userCode = $row["userCode"];
  } else {
    // User not found, display error message
    echo "Error: User information not found.";
  }
} else {
  // User not logged in, redirect to login page
  echo '<script>window.location.href = "./index.php";</script>';
  exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CASHIER</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <!-- Include Flatpickr CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.4.0/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.css">
    <!-- Include Flatpickr JavaScript -->
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>


    <style>
    label {
        font-size: larger;
    }

    input {
        font-size: larger;

    }

    .input {
        border: 1px solid black;

    }

    a {
        font-weight: bold;
    }

    #serialList {
        list-style: none;
        padding: 0;
        margin: 0;
        border: 1px solid #ccc;
        border-radius: 4px;
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.1);
        max-height: 250px;
        overflow-y: auto;
        position: absolute;
        width: 100%;
        z-index: 999;
        display: none;
        top: 100%;
        left: 0;
        background-color: #fff;
    }

    #serialList li {
        padding: 10px;
        cursor: pointer;
        transition: background-color 0.3s;
        border-bottom: 1px solid #eee;
    }

    #serialList li:last-child {
        border-bottom: none;
    }

    #serialList li:hover {
        background-color: #f0f0f0;
    }

    .input[type="text"] {
        width: 200px;
        padding: 10px;
        font-size: 16px;
    }

    .hidden {
        display: none;
    }

    .toast {
        width: 700px !important;
        /* Adjust the width to fit around 85 characters */
    }
    </style>

    <script src="https://cdn.tailwindcss.com"></script>
    <style>
    body {
        background-color: #3498db !important;
        padding-top: 5px;
    }
    
    /* Modal styles needed for Bootstrap JS compatibility without Bootstrap CSS */
    .modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        z-index: 1050;
        width: 100%;
        height: 100%;
        overflow: hidden;
        outline: 0;
        background-color: rgba(0, 0, 0, 0.5);
    }
    .modal.show {
        display: block;
        overflow-x: hidden;
        overflow-y: auto;
    }
    .modal-dialog {
        position: relative;
        width: auto;
        margin: 0.5rem;
        pointer-events: none;
    }
    @media (min-width: 576px) {
        .modal-dialog {
            max-width: 500px;
            margin: 1.75rem auto;
        }
    }
    .modal-content {
        position: relative;
        display: flex;
        flex-col: column;
        width: 100%;
        pointer-events: auto;
        background-color: #fff;
        background-clip: padding-box;
        border: 1px solid rgba(0, 0, 0, 0.2);
        border-radius: 0.3rem;
        outline: 0;
    }
    .modal-header {
        display: flex;
        align-items: flex-start;
        justify-content: space-between;
        padding: 1rem 1rem;
        border-bottom: 1px solid #dee2e6;
        border-top-left-radius: 0.3rem;
        border-top-right-radius: 0.3rem;
    }
    .modal-body {
        position: relative;
        flex: 1 1 auto;
        padding: 1rem;
    }
    .modal-footer {
        display: flex;
        wrap: wrap;
        align-items: center;
        justify-content: flex-end;
        padding: 0.75rem;
        border-top: 1px solid #dee2e6;
        border-bottom-right-radius: 0.3rem;
        border-bottom-left-radius: 0.3rem;
    }

    /* Native tailwind peer-based floating labels */
    .floating-input:focus ~ .floating-label,
    .floating-input:not(:placeholder-shown) ~ .floating-label,
    .floating-select ~ .floating-label {
        transform: scale(0.85) translateY(-0.875rem) translateX(0.15rem);
        opacity: 0.75;
    }
    .floating-label {
        transition: all 0.1s ease-in-out;
    }

    /* Fixed 100vh layout overrides to prevent vertical scrolling */
    html, body {
        height: 100vh !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: hidden !important;
        display: flex !important;
        flex-direction: column !important;
        background-color: #3498db !important;
    }
    nav {
        flex-shrink: 0 !important;
        padding-top: 0.25rem !important;
        padding-bottom: 0.25rem !important;
    }
    #pageContent {
        flex-grow: 1 !important;
        height: calc(100vh - 46px) !important;
        overflow: hidden !important;
        padding: 6px !important;
    }
    #page0, #page0 > div {
        height: 100% !important;
    }
    #page0 > div > div {
        height: 100% !important;
    }
    #page0 > div > div > div {
        height: 100% !important;
    }
    #pageContent .mt-4 {
        margin-top: 0.5rem !important;
    }
    #pageContent .mt-2 {
        margin-top: 0.25rem !important;
    }
    #pageContent .mb-4 {
        margin-bottom: 0.25rem !important;
    }
    #pageContent .mb-2 {
        margin-bottom: 0.25rem !important;
    }
    #pageContent .p-2 {
        padding: 0.25rem 0.5rem !important;
    }
    #pageContent .p-3 {
        padding: 0.35rem 0.5rem !important;
    }
    #pageContent .form-control {
        height: 2.2rem !important;
        padding: 0.25rem 0.5rem !important;
        font-size: 0.85rem !important;
    }
    #pageContent .floating-input {
        height: 2.2rem !important;
        padding-top: 0.75rem !important;
        padding-bottom: 0.15rem !important;
        font-size: 0.85rem !important;
    }
    #pageContent .floating-label {
        top: 0.45rem !important;
        font-size: 0.7rem !important;
        left: 0.75rem !important;
    }
    #pageContent .floating-input:focus ~ .floating-label,
    #pageContent .floating-input:not(:placeholder-shown) ~ .floating-label,
    #pageContent .floating-select ~ .floating-label {
        transform: scale(0.8) translateY(-0.6rem) translateX(-0.05rem) !important;
    }
    #pageContent textarea.form-control {
        height: 2.5rem !important;
        min-height: 2.5rem !important;
    }
    #pageContent select.form-select {
        height: 2.2rem !important;
        padding: 0.25rem 0.5rem !important;
        font-size: 0.85rem !important;
    }
    #pageContent label {
        font-size: 0.8rem !important;
        margin-bottom: 0.15rem !important;
    }
    #pageContent h2, #pageContent h5 {
        font-size: 0.9rem !important;
        font-weight: 700 !important;
        margin: 0 !important;
    }
    #patientname2 {
        font-size: 1.25rem !important;
        height: 2.5rem !important;
    }
    #pageContent #amount,
    #amount {
        font-size: 2.5rem !important;
        font-weight: 800 !important;
        height: 4rem !important;
    }
    #pageContent .btn-outline-info, #pageContent .btn-outline-danger, #pageContent #submitBtn, #pageContent .btn-outline-danger {
        height: 2.2rem !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 0.85rem !important;
    }
    #pageContent .btn-outline-info svg, #pageContent .btn-outline-danger svg, #pageContent #submitBtn svg {
        width: 1rem !important;
        height: 1rem !important;
        margin-right: 0.25rem !important;
    }
    .toastify, .toast-container, #toast-container {
        z-index: 999999 !important;
    }
    #pageContent #visitDetailsArea label {
        font-size: 0.95rem !important;
        font-weight: 700 !important;
        display: inline-block !important;
        margin-top: 0.3rem !important;
        margin-bottom: 0.1rem !important;
    }
    #pageContent #visitDetailsArea .form-control {
        height: 2.7rem !important;
        font-size: 1.15rem !important;
        font-weight: 700 !important;
        padding: 0.35rem 0.55rem !important;
    }
    #pageContent #visitDetailsArea input[type="radio"] {
        transform: scale(1.3) !important;
        margin-right: 0.35rem !important;
        cursor: pointer !important;
    }
    #pageContent #visitDetailsArea label.cursor-pointer {
        font-size: 0.95rem !important;
        font-weight: 700 !important;
        margin-top: 0 !important;
    }
    #pageContent #visitDetailsArea textarea.form-control {
        height: 3.4rem !important;
        min-height: 3.4rem !important;
        font-size: 1.1rem !important;
    }
    #pageContent h1,
    #pageContent h2.patient-details-title {
        font-size: 1.1rem !important;
        font-weight: 700 !important;
        margin: 0 !important;
        line-height: 1.2 !important;
    }
    #pageContent #docName {
        font-size: 1.35rem !important;
        font-weight: 800 !important;
        height: 2.6rem !important;
        line-height: 2.6rem !important;
    }
    #pageContent select#doctor {
        font-size: 1.05rem !important;
        font-weight: 700 !important;
        height: 2.6rem !important;
    }
</style>
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>

<body>
    <nav class="relative flex flex-row items-center justify-between px-4 py-1 shadow-md text-gray-900 bg-[#17a2b8]">
        <a style="font-family: cursive ; color:purple;" class="inline-block pt-1 pb-1 mr-4 text-lg font-bold whitespace-nowrap" href="#">Jeewaka Medical Centre</a>

        <div class="flex flex-row items-center justify-between flex-grow" id="navbarSupportedContent">
            <ul class="flex flex-row pl-0 mb-0 list-none gap-2">
                <li class="list-none flex items-center gap-2">
                    <a class="block py-1 px-3 text-gray-800 hover:text-gray-900 font-bold text-sm cursor-pointer" aria-current="page" onclick="openDocReportModal()">DOC REPORT</a>
                </li>
                    <div id="docReport" class="fixed inset-0 z-[99999] hidden flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
                        <div class="bg-white rounded-2xl shadow-2xl border border-cyan-200 w-full max-w-6xl overflow-hidden flex flex-col max-h-[90vh] animate-in fade-in zoom-in duration-200">
                            <!-- Header -->
                            <div class="bg-gradient-to-r from-cyan-700 via-teal-800 to-indigo-800 text-white px-6 py-4 flex justify-between items-center shadow-md">
                                <div class="flex items-center gap-3">
                                    <svg class="w-7 h-7 text-cyan-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 28px; height: 28px;">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"/>
                                    </svg>
                                    <div>
                                        <h3 class="font-bold text-lg leading-tight uppercase tracking-wide text-white">Doctor Channeling Report</h3>
                                        <p class="text-xs text-cyan-100 mt-0.5">Channeling session details and patient summaries for specific doctor.</p>
                                    </div>
                                </div>
                                <div class="flex items-center gap-3">
                                    <button type="button" onclick="closeDocReportModal()" class="text-cyan-100 hover:text-white text-2xl font-bold px-2 py-1 rounded transition-colors">&times;</button>
                                </div>
                            </div>

                            <!-- Body -->
                            <div class="p-6 flex-1 min-h-0 bg-slate-50 flex flex-col space-y-4" style="color: black;">
                                <!-- Filters Toolbar -->
                                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-4 shrink-0">
                                    <div class="flex flex-wrap items-center gap-4">
                                        <div class="flex items-center gap-2">
                                            <label class="text-xs font-bold text-slate-500 uppercase">From:</label>
                                            <input class="form-control text-sm h-9 px-3 py-1.5 border border-slate-300 rounded-lg shadow-sm focus:border-cyan-500 focus:outline-none w-36" type="date" id="docFromDate">
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <label class="text-xs font-bold text-slate-500 uppercase">To:</label>
                                            <input class="form-control text-sm h-9 px-3 py-1.5 border border-slate-300 rounded-lg shadow-sm focus:border-cyan-500 focus:outline-none w-36" type="date" id="docToDate">
                                        </div>
                                        <div class="flex items-center gap-2">
                                            <label class="text-xs font-bold text-slate-500 uppercase">Doc:</label>
                                            <select class="form-control text-sm h-9 px-3 py-1.5 border border-slate-300 rounded-lg shadow-sm focus:border-cyan-500 focus:outline-none w-44" id="docSelect"></select>
                                        </div>
                                        <button class="px-4 py-1.5 bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold rounded-lg shadow transition-colors h-9" onclick="docFilterTable()">
                                            Filter Range
                                        </button>
                                    </div>
                                    <div class="flex items-center gap-2">
                                        <button type="button" id="docReportPDF" class="px-4 py-1.5 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold rounded-lg shadow transition-colors h-9 flex items-center gap-1.5">
                                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:16px; height:16px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                                            Download PDF
                                        </button>
                                    </div>
                                </div>

                                <!-- Table Container with Independent Scroll -->
                                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-y-auto flex-1 min-h-[300px] max-h-[50vh] relative">
                                    <table id="docCashTable" class="w-full text-left border-collapse text-sm">
                                        <thead class="sticky top-0 z-20 shadow-sm">
                                            <tr class="bg-slate-800 text-white text-xs uppercase tracking-wider">
                                                <th class="py-3 px-4 text-center bg-slate-800">SERIAL</th>
                                                <th class="py-3 px-4 bg-slate-800">PATIENT</th>
                                                <th class="py-3 px-4 text-center bg-slate-800">AGE</th>
                                                <th class="py-3 px-4 text-center bg-slate-800">ARRIVED</th>
                                                <th class="py-3 px-4 text-center bg-slate-800">REMARKS</th>
                                                <th class="py-3 px-4 text-center bg-slate-800">PMETHOD</th>
                                                <th class="py-3 px-4 text-right bg-slate-800">NPAID (LKR)</th>
                                                <th class="py-3 px-4 text-right bg-slate-800">JMC (LKR)</th>
                                                <th class="py-3 px-4 text-right bg-slate-800">JD (LKR)</th>
                                                <th class="py-3 px-4 text-right bg-slate-800">TOTAL (LKR)</th>
                                            </tr>
                                        </thead>
                                        <tbody id="docTableBody" class="divide-y divide-slate-100 text-slate-700 bg-white">
                                            <!-- Table rows will be added dynamically -->
                                        </tbody>
                                        <tfoot class="sticky bottom-0 z-20 font-bold border-t-2 border-slate-300 shadow-sm">
                                            <tr class="bg-slate-100">
                                                <td colspan="6" class="py-3 px-4 text-slate-700 bg-slate-100">Sum of Totals</td>
                                                <td class="py-3 px-4 text-right text-red-600 bg-slate-100" id="docNP">0.00</td>
                                                <td class="py-3 px-4 text-right text-indigo-700 bg-slate-100" id="docJMC">0.00</td>
                                                <td class="py-3 px-4 text-right text-emerald-700 bg-slate-100" id="docJD">0.00</td>
                                                <td class="py-3 px-4 text-right text-slate-900 bg-slate-100" id="docTotal">0.00</td>
                                            </tr>
                                        </tfoot>
                                    </table>
                                </div>

                                <!-- Footer toolbar -->
                                <div class="flex justify-between items-center text-xs text-slate-400 shrink-0">
                                    <div id="docReportGenTime">Report Generated: --/--/---- --:--:--</div>
                                    <button type="button" onclick="closeDocReportModal()" class="px-5 py-2 bg-slate-200 hover:bg-slate-300 text-slate-700 font-bold rounded-lg shadow-sm transition-colors">
                                        Close Window
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    <li class="list-none">
                    </li>

                </ul>
                <div class="flex items-center gap-2">
                    <img src="./src/img/nurse1.png" class="rounded-full cursor-pointer shadow-sm" width="28" height="28" alt="User image"
                        onclick="openCashReportModal()">
                    <input style="background:transparent; border: none; width: 85px;" class="font-bold text-gray-800 text-sm focus:outline-none" type="text" id="nurseName1"
                        value="<?php echo $fullName;?>" readonly>
                    <input style="background:transparent; border: none; width: 100px;" class="font-bold text-gray-800 text-sm focus:outline-none text-right" type="text" id="handCash"
                        name="handCash" value="0.00" readonly title="Cash in hand for logged-in nurse today">
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-sm font-bold text-gray-800 ml-2 whitespace-nowrap" id="date&time"></span>
                    <button type="button" onclick="openQuotationModal()" id="quotationMeterBtn"
                        class="flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-100 hover:bg-amber-200 border border-amber-400 text-amber-900 font-bold text-xs cursor-pointer transition shadow-sm whitespace-nowrap"
                        title="Click to view today's quotation bills">
                        <span>Q:</span>
                        <span id="quotationCount">0</span>
                    </button>
                </div>
                    <div id="quotationModal" class="fixed inset-0 z-[99999] hidden flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
                        <div class="bg-white rounded-2xl shadow-2xl border border-amber-200 w-full max-w-4xl overflow-hidden flex flex-col max-h-[85vh]">
                            <div class="bg-gradient-to-r from-amber-500 to-orange-600 text-white px-6 py-4 flex justify-between items-center shadow-md">
                                <div>
                                    <h3 class="font-bold text-lg leading-tight uppercase tracking-wide text-white">Today's Quotation Bills</h3>
                                    <p class="text-xs text-amber-100 mt-0.5">Bills printed as quotations today (not deducted from stock).</p>
                                </div>
                                <button type="button" onclick="closeQuotationModal()" class="text-white hover:text-amber-100 font-bold text-2xl leading-none px-2">&times;</button>
                            </div>
                            <div class="p-4 overflow-y-auto flex-1">
                                <table class="w-full text-left text-xs border-collapse">
                                    <thead class="bg-amber-50 border-b border-amber-200 text-amber-900 uppercase">
                                        <tr>
                                            <th class="py-2.5 px-3">Serial #</th>
                                            <th class="py-2.5 px-3">Patient</th>
                                            <th class="py-2.5 px-3">Doctor</th>
                                            <th class="py-2.5 px-3">Time</th>
                                            <th class="py-2.5 px-3 text-right">Amount</th>
                                            <th class="py-2.5 px-3 text-center">Status</th>
                                        </tr>
                                    </thead>
                                    <tbody id="quotationModalBody" class="divide-y divide-gray-100">
                                        <tr><td colspan="6" class="py-6 text-center text-gray-400">Loading quotations...</td></tr>
                                    </tbody>
                                </table>
                            </div>
                            <div class="px-6 py-3 bg-gray-50 border-t border-gray-200 flex justify-end">
                                <button type="button" onclick="closeQuotationModal()" class="px-4 py-1.5 bg-gray-200 hover:bg-gray-300 text-gray-800 rounded-lg text-xs font-bold">Close</button>
                            </div>
                        </div>
                    </div>
                    <script>
                    let todayQuotations = [];
                    function loadTodayQuotations() {
                        fetch('./attributes/fetchPatientDeta.php?quotations_today=1')
                            .then(r => r.json())
                            .then(rows => {
                                todayQuotations = Array.isArray(rows) ? rows : [];
                                const countEl = document.getElementById('quotationCount');
                                if (countEl) countEl.textContent = todayQuotations.length;
                                renderQuotationModalTable();
                            })
                            .catch(err => console.error('Error loading quotations:', err));
                    }
                    function renderQuotationModalTable() {
                        const tbody = document.getElementById('quotationModalBody');
                        if (!tbody) return;
                        if (!todayQuotations.length) {
                            tbody.innerHTML = '<tr><td colspan="6" class="py-6 text-center text-gray-400 italic">No quotation bills for today.</td></tr>';
                            return;
                        }
                        tbody.innerHTML = todayQuotations.map(q => {
                            const statusBadge = q.cashier_id
                                ? '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-700">Paid</span>'
                                : '<span class="px-2 py-0.5 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800">Unpaid Quotation</span>';
                            const timeStr = (q.quotation_date || q.created_at || '').substring(11, 16) || '-';
                            return `<tr class="hover:bg-amber-50/40">
                                <td class="py-2.5 px-3 font-bold text-gray-900">#${q.serial || q.serial_id}</td>
                                <td class="py-2.5 px-3 font-medium text-gray-800">${q.name || '-'}</td>
                                <td class="py-2.5 px-3 font-semibold text-indigo-700">${q.doctor || '-'}</td>
                                <td class="py-2.5 px-3 text-gray-600">${timeStr}</td>
                                <td class="py-2.5 px-3 text-right font-bold text-gray-900">Rs. ${(parseFloat(q.quoted_amount ?? q.jd ?? q.total ?? 0)).toFixed(2)}</td>
                                <td class="py-2.5 px-3 text-center">${statusBadge}</td>
                            </tr>`;
                        }).join('');
                    }
                    function openQuotationModal() {
                        loadTodayQuotations();
                        const m = document.getElementById('quotationModal');
                        if (m) m.classList.remove('hidden');
                    }
                    function closeQuotationModal() {
                        const m = document.getElementById('quotationModal');
                        if (m) m.classList.add('hidden');
                    }
                    loadTodayQuotations();
                    </script>
                    <script>
                    // Function to update date and time
                    function updateDateTime() {
                        // Get the current date and time
                        var currentDate = new Date();

                        // Format the date and time as desired (e.g., YYYY/MM/DD HH:MM:SS)
                        var formattedDateTime = currentDate.getFullYear() + '/' +
                            ('0' + (currentDate.getMonth() + 1)).slice(-2) + '/' +
                            ('0' + currentDate.getDate()).slice(-2) + ' ' +
                            ('0' + currentDate.getHours()).slice(-2) + ':' +
                            ('0' + currentDate.getMinutes()).slice(-2) + ':' +
                            ('0' + currentDate.getSeconds()).slice(-2);

                        // Update the label's text content with the formatted date and time
                        document.getElementById('date&time').textContent = formattedDateTime;
                        document.getElementById('docReportGenTime').textContent = formattedDateTime;

                    }

                    // Call the function to update date and time initially
                    updateDateTime();

                    // Call the function every second to keep the date and time updated
                    setInterval(updateDateTime, 1000);
                    </script>
                </div>
            </div>

    </nav>

    <!-- Modern Cash Report Modal -->
    <div id="cashReportModal" class="fixed inset-0 z-[99999] hidden flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div class="bg-white rounded-2xl shadow-2xl border border-teal-200 w-full max-w-5xl overflow-hidden flex flex-col max-h-[90vh] animate-in fade-in zoom-in duration-200">
            <!-- Header -->
            <div class="bg-gradient-to-r from-teal-700 via-cyan-800 to-blue-800 text-white px-6 py-4 flex justify-between items-center shadow-md">
                <div class="flex items-center gap-3">
                    <svg class="w-7 h-7 text-teal-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 28px; height: 28px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"/>
                    </svg>
                    <div>
                        <h3 class="font-bold text-lg leading-tight uppercase tracking-wide text-white">Cashier Shift & Cash Report</h3>
                        <p class="text-xs text-teal-100 mt-0.5">Shift report summary for active nurse and custom range filter.</p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    <span class="text-xs font-semibold bg-teal-600/50 px-2.5 py-1 rounded-full border border-teal-400/30 text-white">Cashier: <?php echo $fullName;?></span>
                    <button type="button" onclick="closeCashReportModal()" class="text-teal-100 hover:text-white text-2xl font-bold px-2 py-1 rounded transition-colors">&times;</button>
                </div>
            </div>

            <!-- Body -->
            <div class="p-6 overflow-y-auto flex-1 bg-slate-50 space-y-6" style="color: black;">
                <!-- Filters Toolbar -->
                <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex flex-wrap items-center justify-between gap-4">
                    <div class="flex flex-wrap items-center gap-4">
                        <div class="flex items-center gap-2">
                            <label class="text-xs font-bold text-slate-500 uppercase">From:</label>
                            <input class="form-control text-sm h-9 px-3 py-1.5 border border-slate-300 rounded-lg shadow-sm focus:border-teal-500 focus:outline-none w-36" type="date" id="fromDate">
                        </div>
                        <div class="flex items-center gap-2">
                            <label class="text-xs font-bold text-slate-500 uppercase">To:</label>
                            <input class="form-control text-sm h-9 px-3 py-1.5 border border-slate-300 rounded-lg shadow-sm focus:border-teal-500 focus:outline-none w-36" type="date" id="toDate">
                        </div>
                        <button class="px-4 py-1.5 bg-slate-700 hover:bg-slate-800 text-white text-xs font-bold rounded-lg shadow transition-colors h-9" onclick="filterTable()">
                            Filter Range
                        </button>
                        <button class="px-3 py-1.5 bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold rounded-lg shadow transition-colors h-9" onclick="setTodayFilter()">
                            Today
                        </button>
                    </div>
                    <div>
                        <button type="button" id="cashReportPDF" class="px-4 py-1.5 bg-cyan-600 hover:bg-cyan-700 text-white text-xs font-bold rounded-lg shadow transition-colors h-9 flex items-center gap-1.5">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width:16px; height:16px;"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            Download Report PDF
                        </button>
                    </div>
                </div>

                <!-- Live Summary Cards -->
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <!-- Cash Card -->
                    <div class="bg-gradient-to-br from-emerald-50 to-emerald-100/50 p-4 rounded-xl border border-emerald-200/60 shadow-sm">
                        <span class="text-xs font-bold text-emerald-700 uppercase tracking-wider block">Total Cash</span>
                        <div class="text-2xl font-black text-emerald-800 mt-1">LKR <span id="cardSummaryCash">0.00</span></div>
                    </div>
                    <!-- Card Card -->
                    <div class="bg-gradient-to-br from-blue-50 to-blue-100/50 p-4 rounded-xl border border-blue-200/60 shadow-sm">
                        <span class="text-xs font-bold text-blue-700 uppercase tracking-wider block">Total Card</span>
                        <div class="text-2xl font-black text-blue-800 mt-1">LKR <span id="cardSummaryCard">0.00</span></div>
                    </div>
                    <!-- Bank Card -->
                    <div class="bg-gradient-to-br from-purple-50 to-purple-100/50 p-4 rounded-xl border border-purple-200/60 shadow-sm">
                        <span class="text-xs font-bold text-purple-700 uppercase tracking-wider block">Total Bank Transfer</span>
                        <div class="text-2xl font-black text-purple-800 mt-1">LKR <span id="cardSummaryBank">0.00</span></div>
                    </div>
                    <!-- Grand Total Card -->
                    <div class="bg-gradient-to-br from-teal-700 to-cyan-800 p-4 rounded-xl shadow-md text-white">
                        <span class="text-xs font-bold text-teal-100 uppercase tracking-wider block">Grand Total Revenue</span>
                        <div class="text-2xl font-black text-white mt-1">LKR <span id="cardSummaryTotal">0.00</span></div>
                    </div>
                </div>

                <!-- Table Container -->
                <div class="bg-white rounded-xl border border-slate-200 shadow-sm overflow-hidden">
                    <table id="cashTable" class="w-full text-left border-collapse text-sm">
                        <thead>
                            <tr class="bg-slate-800 text-white text-xs uppercase tracking-wider">
                                <th class="py-3 px-4">Date</th>
                                <th class="py-3 px-4">Nurse / Cashier</th>
                                <th class="py-3 px-4 text-right">Cash (LKR)</th>
                                <th class="py-3 px-4 text-right">Card (LKR)</th>
                                <th class="py-3 px-4 text-right">Bank (LKR)</th>
                                <th class="py-3 px-4 text-right">Total (LKR)</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody" class="divide-y divide-slate-100 text-slate-700">
                            <!-- Table rows will be added dynamically -->
                        </tbody>
                        <tfoot class="bg-slate-100/80 font-bold border-t-2 border-slate-200">
                            <tr>
                                <td colspan="2" class="py-3 px-4 text-slate-600">Sum of Totals</td>
                                <td id="sumOfCash" class="py-3 px-4 text-right text-emerald-700">0.00</td>
                                <td id="sumOfCard" class="py-3 px-4 text-right text-blue-700">0.00</td>
                                <td id="sumOfBank" class="py-3 px-4 text-right text-purple-700">0.00</td>
                                <td id="sumOfTotals" class="py-3 px-4 text-right text-slate-900">0.00</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Footer -->
            <div class="bg-slate-100 px-6 py-4 border-t border-slate-200 flex justify-between items-center">
                <span class="text-xs text-slate-500 font-semibold">Report Generated: <span id="cashReportGenTime">-</span></span>
                <div class="flex items-center gap-3">
                    <button type="button" id="logoutBtn" onclick="logout()" class="px-5 py-2 bg-red-600 hover:bg-red-700 disabled:opacity-60 disabled:cursor-not-allowed text-white text-sm font-semibold rounded-lg shadow-sm transition-all flex items-center justify-center gap-2 min-w-[160px]">
                        <svg id="logoutBtnSpinner" class="animate-spin h-4 w-4 text-white hidden" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span id="logoutBtnText">Log Out Cashier</span>
                    </button>
                    <button type="button" onclick="closeCashReportModal()" class="px-5 py-2 bg-slate-600 hover:bg-slate-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                        Close Window
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Unbilled Patients Warning Modal -->
    <div id="unbilledPatientsModal" class="fixed inset-0 z-[99999] hidden flex items-center justify-center bg-black/60 backdrop-blur-sm p-4">
        <div class="bg-white rounded-xl shadow-2xl border border-amber-400 w-full max-w-3xl overflow-hidden flex flex-col max-h-[85vh] animate-in fade-in zoom-in duration-200">
            <!-- Modal Header -->
            <div class="bg-amber-600 text-white px-6 py-4 flex justify-between items-center shadow-md">
                <div class="flex items-center gap-3">
                    <svg class="w-7 h-7 text-amber-200" fill="none" stroke="currentColor" viewBox="0 0 24 24" style="width: 28px; height: 28px;">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
                    </svg>
                    <div>
                        <h3 class="font-bold text-lg leading-tight uppercase tracking-wide text-white">Cannot Log Out — Unbilled Patients Still Inside</h3>
                        <p class="text-xs text-amber-100 mt-0.5">Please process and bill all remaining patients below before logging out.</p>
                    </div>
                </div>
                <button type="button" onclick="closeUnbilledModal()" class="text-amber-100 hover:text-white text-2xl font-bold px-2 py-1 rounded transition-colors">&times;</button>
            </div>

            <!-- Modal Body (Patient List Table) -->
            <div class="p-4 overflow-y-auto flex-1 bg-slate-50">
                <table class="w-full text-left border-collapse bg-white shadow-sm rounded-lg overflow-hidden border border-slate-200 text-sm">
                    <thead>
                        <tr class="bg-slate-700 text-white text-xs uppercase tracking-wider">
                            <th class="py-3 px-4">SERIAL NO</th>
                            <th class="py-3 px-4">PATIENT NAME</th>
                            <th class="py-3 px-4">NURSE / DOCTOR</th>
                            <th class="py-3 px-4">SESSION TIME</th>
                            <th class="py-3 px-4 text-center">ACTION</th>
                        </tr>
                    </thead>
                    <tbody id="unbilledModalTbody" class="divide-y divide-slate-200 text-slate-700">
                        <!-- Rows rendered dynamically -->
                    </tbody>
                </table>
            </div>

            <!-- Modal Footer -->
            <div class="bg-slate-100 px-6 py-3 border-t border-slate-200 flex justify-between items-center">
                <span class="text-xs text-slate-600 font-bold" id="unbilledCountLabel">Total Unbilled: 0</span>
                <button type="button" onclick="closeUnbilledModal()" class="px-5 py-2 bg-amber-600 hover:bg-amber-700 text-white text-sm font-semibold rounded-lg shadow-sm transition-colors">
                    Close & Bill Patient
                </button>
            </div>
        </div>
    </div>


    <div id="pageContent">
        <div id="page0" class="tab-pane fade show active">

            <div class="relative flex flex-col min-w-0 break-words bg-white bg-clip-border border border-gray-200 rounded-lg shadow-sm mt-1"
                style="width: 100%; height:100% ; color: black; background:#ADD8E6; font-size: small; ">
                <div class="w-full px-4">
                    <div class="flex flex-wrap -mx-3 w-full mt-2">
                        <div class="w-9/12 px-3">
                            <div class="relative flex flex-col min-w-0 break-words bg-white bg-clip-border border border-gray-200 rounded-lg shadow-sm w-full px-4"
                                style="width: 100%; height:100% ; color: black; border:none;">
                                <div>
                                    <div class="flex flex-wrap -mx-3 w-full bg-gradient-to-b from-white to-[#488AC7] p-2 rounded border-b border-gray-300 shadow-sm items-center">
                                        <div class="w-1/12 px-3">
                                            <img class="w-[30px] h-auto inline-block" src="./src/img/medical.png" alt="medical">
                                        </div>
                                        <div class="w-11/12 px-3">
                                            <h2 for=""> PATIENT DETAILS</h2>
                                        </div>

                                    </div>
                                    <div class="flex flex-wrap -mx-3 w-full mt-2">
                                        <div class="w-1/4 px-3">
                                            <div class="relative block mb-4 mb-1">
                                                <input placeholder=" " id="serialNumber" name="serialNumber" type="text" class="form-control input-lg peer floating-input w-full pt-5 pb-1 px-4 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none placeholder-transparent text-sm h-[3.5rem]" >
                                                <label class="absolute left-3 top-2 text-xs text-gray-500 font-bold transition-all pointer-events-none origin-[0_0] floating-label" for="serialNumber">SERIAL NUMBER</label>
                                                <ul id="serialList"></ul>
                                            </div>
                                        </div>
                                        <div class="w-1/3 px-3">
                                            <div class="relative block mb-4 mb-1">
                                                <input name="patientName" type="text" class="form-control input-lg peer floating-input w-full pt-5 pb-1 px-4 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none placeholder-transparent text-sm h-[3.5rem]"
                                                    id="patientName" placeholder="M.D.L.U.KAVISHKA" style="text-transform: uppercase;">
                                                <label class="absolute left-3 top-2 text-xs text-gray-500 font-bold transition-all pointer-events-none origin-[0_0] floating-label" for="patientName">PATIENT NAME</label>
                                            </div>
                                        </div>
                                        <div class="w-5/12 px-3">
                                            <div class="relative block mb-4 mb-1">
                                                <input name="remark" type="text" class="form-control input-lg peer floating-input w-full pt-5 pb-1 px-4 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none placeholder-transparent text-sm h-[3.5rem]"
                                                    id="remark" placeholder="remark">
                                                <label class="absolute left-3 top-2 text-xs text-gray-500 font-bold transition-all pointer-events-none origin-[0_0] floating-label" for="remark">REMARK</label>
                                            </div>
                                        </div>

                                    </div>
                                    <div class="flex flex-wrap -mx-3 w-full">
                                        <div class="w-full px-3">
                                            <div class="relative flex flex-col min-w-0 break-words bg-white bg-clip-border border border-gray-200 rounded-lg shadow-sm mt-2"
                                                style="width: 100%; height:100% ; color: black; border: none; ">
                                                <div>
                                                    <div class="flex flex-wrap -mx-3 w-full mt-2 bg-gradient-to-b from-white to-[#488AC7] p-2 rounded border-b border-gray-300 shadow-sm items-center">
                                                        <div class="w-1/12 px-3">
                                                            <img class="w-[30px] h-auto inline-block" src="./src/img/session.png" alt="">
                                                        </div>
                                                        <div class="w-11/12 px-3">
                                                            <h5 for="">SESSION DETAILS</h5>
                                                        </div>

                                                    </div>
                                                    <div class="flex flex-wrap -mx-3 w-full mt-4">
                                                        <div class="w-2/12 px-4 mt-1">
                                                            <label>DOCTOR: </label>
                                                        </div>
                                                        <div class="w-1/6 px-3">
                                                            <select class="form-select form-select-sm" id="doctor"
                                                                aria-label=".form-select-sm example">
                                                                <!-- Placeholder option, you can remove or modify this as needed -->
                                                                <option>SELECT</option>
                                                            </select>
                                                        </div>
                                                        <div class="w-1/2 px-3 mt-1">
                                                            <input  style="color : red; font-size: 1.25rem;"
                                                                class="form-control border-0 font-bold text-xxl-center h-50 w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none"
                                                                name="docName" id="docName" type="text" value="">
                                                        </div>
                                                        <div hidden class="w-1/4 px-3">

                                                        </div>

                                                        <div hidden class="w-1/12 px-3 mt-1">
                                                            <label>PATIENTS:</label>
                                                        </div>
                                                        <div hidden class="w-1/12 px-3 mt-1">
                                                            <input class="border-0 font-bold text-xxl-center"
                                                                style="width:29px" name="patientCount" id="patientCount"
                                                                type="text" value="" readonly>
                                                        </div>
                                                    </div>

                                                    <div class="flex flex-wrap -mx-3 w-full mt-4">

                                                        <div id="visitDetailsArea" style="border: 1px solid lightblue;" class="w-7/12 px-3">
                                                            <div class="flex flex-wrap -mx-3 w-full mt-1 bg-gradient-to-b from-white to-[#488AC7] p-2 rounded border-b border-gray-300 shadow-sm items-center">
                                                                <div class="w-1/12 px-3">
                                                                    <img class="w-[30px] h-auto inline-block" src="./src/img/visit.png" alt="">
                                                                </div>
                                                                <div class="w-11/12 px-3">
                                                                    <h5 for="">VISIT DETAILS</h5>
                                                                </div>

                                                            </div>
                                                            <div class="flex flex-wrap -mx-3 w-full mt-2">
                                                                <div class="w-1/6 px-3">
                                                                    <label>JD: </label>
                                                                </div>
                                                                <div class="w-1/3 px-3">
                                                                    <input type="number" id="jd" name="jd"
                                                                        class="form-control h-75 w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" min="1"
                                                                        placeholder="MEDICINES CHARGE" readonly >
                                                                </div>
                                                                <div class="w-1/6 px-3">
                                                                    <label>JMC: </label>
                                                                </div>
                                                                <div class="w-1/3 px-3">
                                                                    <input type="number" id="jmc" name="jmc"
                                                                        class="form-control h-75 w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" min="1"
                                                                        placeholder="SERVICE CHARGE">
                                                                </div>
                                                            </div>
                                                            <div class="flex flex-wrap -mx-3 w-full mt-2">
                                                                <div class="w-1/6 px-3">
                                                                    <label>NP: </label>
                                                                </div>
                                                                <div class="w-1/3 px-3">
                                                                    <input type="number" id="np" name="np"
                                                                        class="form-control h-75 w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" min="1"
                                                                        placeholder="NOT PAID" disabled>
                                                                </div>
                                                                <div class="w-1/6 px-3">
                                                                    <label>TOTAL: </label>
                                                                </div>
                                                                <div class="w-1/3 px-3">
                                                                    <input type="number" id="total" name="total"
                                                                        class="form-control h-75 w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" min="1"
                                                                        placeholder="JD+JMC+NP" disabled>
                                                                </div>

                                                            </div>
                                                            <div class="flex flex-wrap -mx-3 w-full mt-2 items-center">
                                                                <div class="w-1/4 px-3">
                                                                    <label>PAYMENT METHOD:</label>
                                                                </div>
                                                                <div class="w-3/4 px-3 flex flex-wrap items-center gap-4">
                                                                    <div class="inline-flex items-center gap-1">
                                                                        <input type="radio" id="cash"
                                                                            name="paymentMethod"
                                                                            class="cursor-pointer" value="cash"
                                                                            checked>
                                                                        <label class="cursor-pointer mb-0"
                                                                            for="cash">CASH</label>
                                                                    </div>
                                                                    <div class="inline-flex items-center gap-1">
                                                                        <input type="radio" id="card"
                                                                            name="paymentMethod"
                                                                            class="cursor-pointer" value="card">
                                                                        <label class="cursor-pointer mb-0"
                                                                            for="card">CARD</label>
                                                                    </div>
                                                                    <div class="inline-flex items-center gap-1">
                                                                        <input type="radio" id="cash&card"
                                                                            name="paymentMethod"
                                                                            class="cursor-pointer"
                                                                            value="cash&card">
                                                                        <label class="cursor-pointer mb-0"
                                                                            for="cash&card">CARD&CASH</label>
                                                                    </div>
                                                                    <div class="inline-flex items-center gap-1">
                                                                        <input type="radio" id="bank"
                                                                            name="paymentMethod"
                                                                            class="cursor-pointer" value="bank">
                                                                        <label class="cursor-pointer mb-0"
                                                                            for="bank">BANK</label>
                                                                    </div>
                                                                    <div>
                                                                        <input type="number" id="cardInput"
                                                                            name="cardInput"
                                                                            class="form-control h-75 hidden px-3 py-1 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none"
                                                                            style="width: 130px;"
                                                                            min="1" placeholder="CARD VALUE">
                                                                    </div>
                                                                </div>
                                                            </div>
                                                            <div class="flex flex-wrap -mx-3 w-full mt-2">
                                                                <div class="w-1/4 px-3">
                                                                    <label>RECIEVED: </label>
                                                                </div>
                                                                <div class="w-1/2 px-3">
                                                                    <input type="number" id="recieved" name="recieved"
                                                                        class="form-control h-75 w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" min="1"
                                                                        placeholder="TOTAL RECIEVED">
                                                                </div>
                                                            </div>
                                                            <div class="flex flex-wrap -mx-3 w-full mt-2">
                                                                <div class="w-1/4 px-3">
                                                                    <label>REMAIN: </label>
                                                                </div>
                                                                <div class="w-1/2 px-3">
                                                                    <input type="number" id="remain" name="remain"
                                                                        class="form-control h-75 w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" min="1"
                                                                        placeholder="NEXT TIME PAYMENT" disabled>
                                                                </div>

                                                            </div>
                                                            <div class="flex flex-wrap -mx-3 w-full mt-4">
                                                                <div class="w-1/4 px-3">
                                                                    <label>NEXT VISIT DATE: </label>
                                                                </div>
                                                                <div hidden class="w-1/2 px-3">
                                                                <input type="text" name="nvd" id="nvd" class="form-control h-75 input w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" placeholder="YYYY/MM/DD" maxlength="10">
                                                            </div>
                                                            <div class="w-1/2 px-3 mt-2">
                                                                <input type="date" id="datePicker" class="form-control h-75 w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none">
                                                            </div>

                                                            <script>
                                                            const dateInput = document.getElementById('nvd');
                                                            const datePicker = document.getElementById('datePicker');

                                                            // Function to format date as YYYY/MM/DD
                                                            function formatDate(date) {
                                                                const year = date.getFullYear();
                                                                const month = String(date.getMonth() + 1).padStart(2, '0');
                                                                const day = String(date.getDate()).padStart(2, '0');
                                                                return `${year}/${month}/${day}`;
                                                            }

                                                            // Event listener for date picker
                                                            datePicker.addEventListener('change', function(event) {
                                                                if (event.target.value) {
                                                                    const selectedDate = new Date(event.target.value);
                                                                    dateInput.value = formatDate(selectedDate);
                                                                } else {
                                                                    dateInput.value = '';
                                                                }
                                                                if (typeof updateSaveButtonState === 'function') {
                                                                    updateSaveButtonState();
                                                                }
                                                            });

                                                            // Event listener for manual input
                                                            dateInput.addEventListener('input', function(event) {
                                                                const input = event.target;
                                                                const value = input.value;
                                                                const numbersOnly = value.replace(/\D/g, ''); // Remove non-numeric characters

                                                                if (numbersOnly.length <= 4) {
                                                                    // If user is still entering the year
                                                                    input.value = numbersOnly;
                                                                } else if (numbersOnly.length <= 6) {
                                                                    // If user is entering the month
                                                                    input.value = `${numbersOnly.slice(0, 4)}/${numbersOnly.slice(4)}`;
                                                                } else {
                                                                    // If user is entering the day
                                                                    input.value = `${numbersOnly.slice(0, 4)}/${numbersOnly.slice(4, 6)}/${numbersOnly.slice(6, 8)}`;
                                                                }
                                                            });

                                                            // Prevent non-numeric characters
                                                            dateInput.addEventListener('keypress', function(event) {
                                                                const key = event.key;
                                                                if (isNaN(key) && key !== '/') {
                                                                    event.preventDefault();
                                                                }
                                                            });

                                                            // Prevent pasting invalid characters
                                                            dateInput.addEventListener('paste', function(event) {
                                                                const clipboardData = event.clipboardData || window.clipboardData;
                                                                const pastedData = clipboardData.getData('text');
                                                                if (!/^\d{4}\/\d{2}\/\d{2}$/.test(pastedData)) {
                                                                    event.preventDefault();
                                                                }
                                                            });
                                                            </script>


                                                            </div>
                                                            <div class="flex flex-wrap -mx-3 w-full mt-2 mb-2">
                                                                <div class="w-1/4 px-3">
                                                                    <label>MEDICAL PROBLEM : <span class="text-red-600">*</span></label>
                                                                </div>
                                                                <div class="w-1/2 px-3">
                                                                    <textarea type="text" id="medicalProblem" required
                                                                        class="form-control w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" value=""></textarea>
                                                                </div>
                                                            </div>
                                                            <div class="flex flex-wrap -mx-3 w-full mt-4"></div>
                                                        </div>

                                                        <div style="border: 1px solid lightblue;" class="w-5/12 px-3">
                                                            <div class="flex flex-wrap -mx-3 w-full mt-1 bg-gradient-to-b from-white to-[#488AC7] p-2 rounded border-b border-gray-300 shadow-sm items-center">
                                                                <div class="w-1/6 px-3">
                                                                    <img class="w-[30px] h-auto inline-block" src="./src/img/notPaid.png"
                                                                        alt="medical">
                                                                </div>
                                                                <div class="w-9/12 px-3">
                                                                    <h5 for="">NOT PAID DETAILS</h5>
                                                                </div>
                                                            </div>
                                                            <div class="flex flex-wrap -mx-3 w-full mt-4">
                                                                <table class="w-full mb-4 text-left border-collapse bg-white shadow-sm rounded-lg overflow-hidden table-bordered">
                                                                    <thead>
                                                                        <tr>
                                                                            <td>SERIAL</td>
                                                                            <td>DATE </td>
                                                                            <td>NOT PAID</td>


                                                                        </tr>
                                                                    </thead>
                                                                    <tbody id="tbody">

                                                                    </tbody>
                                                                    <tfoot>
                                                                        <tr>
                                                                            <td colspan="2">TOTAL</td>

                                                                            <td></td>

                                                                        </tr>
                                                                    </tfoot>
                                                                </table>
                                                            </div>
                                                        </div>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap -mx-3 w-full mt-6">
                                </div>
                            </div>
                        </div>
                        <div class="w-1/4 px-3" style="background: white; ">
                            <div class="mt-2 ml-3" style="height:100% ; color: black;  ">
                                <div class="flex flex-wrap -mx-3 w-full">
                                    <div class="flex flex-wrap -mx-3 w-full bg-gradient-to-b from-white to-[#488AC7] p-2 rounded border-b border-gray-300 shadow-sm items-center">
                                        <div class="w-1/6 px-3 mt-1">
                                            <img class="w-[30px] h-auto inline-block" src="./src/img/summary.png" alt="">
                                        </div>
                                        <div class="w-8/12 px-3 mt-1">
                                            <h5 for="">SUMMARY</h5>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap -mx-3 w-full mt-1">
                                        <div class="w-full px-3">
                                            <label for="patientname2">NAME :</label>
                                            <input class="form-control w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" style="font-size: 20px ;" type="text"
                                                name="patientname2" id="patientname2" value="" style="text-transform: uppercase;">

                                        </div>
                                    </div>
                                    <div class="flex flex-wrap -mx-3 w-full mt-1">
                                        <div class="w-full px-3">
                                            <label for="amount">AMOUNT :</label>
                                            <input class="form-control w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none"
                                                style="font-size: 28px ; background: #d3cbd3 ;" type="text"
                                                name="amount" id="amount" value="" disabled>
                                        </div>
                                    </div>
                                </div>
                                <div class="flex flex-wrap -mx-3 w-full mt-2">
                                    <div class="flex flex-wrap -mx-3 w-full">
                                        <div class="w-full px-3">
                                            <label for="medicalHistory">PAST HISTORY :</label>
                                            <input class="form-control text-xs w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" type="text" name="medicalHistory"
                                                id="medicalHistory" value="" multiple>
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap -mx-3 w-full mt-2">
                                        <div class="w-full px-3">
                                            <label for="allergies">ALLERGIES:</label>
                                            <input class="form-control text-xs w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none" type="text" name="allergies"
                                                id="allergies" value="">
                                        </div>
                                    </div>
                                    <div class="flex flex-wrap -mx-3 w-full mt-4">
                                        <div class="w-1/2 px-3">
                                            <button data-toggle="tooltip" data-placement="top" title="Download"
                                                id="submitBtn" onclick="submitForm()" disabled
                                                class="inline-block bg-green-600 text-white font-normal text-center whitespace-nowrap align-middle select-none border border-transparent px-3 py-1.5 rounded transition-all duration-150 ease-in-out cursor-pointer text-sm font-medium btn-outline-info text-left form-control w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none opacity-50 cursor-not-allowed">
                                                <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor"
                                                    class="bi bi-download h-auto w-25" viewBox="0 0 16 16">
                                                    <path
                                                        d="M.5 9.9a.5.5 0 0 1 .5.5v2.5a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1v-2.5a.5.5 0 0 1 1 0v2.5a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2v-2.5a.5.5 0 0 1 .5-.5z" />
                                                    <path
                                                        d="M7.646 11.854a.5.5 0 0 0 .708 0l3-3a.5.5 0 0 0-.708-.708L8.5 10.293V1.5a.5.5 0 0 0-1 0v8.793L5.354 8.146a.5.5 0 1 0-.708.708l3 3z" />
                                                </svg> SAVE
                                            </button>
                                        </div>
                                        <div class="w-1/2 px-3">
                                            <button data-toggle="tooltip" data-placement="top" title="Clear"
                                                class="inline-block bg-red-600 text-white font-normal text-center whitespace-nowrap align-middle select-none border border-transparent px-3 py-1.5 rounded transition-all duration-150 ease-in-out cursor-pointer text-sm font-medium btn-outline-danger text-left form-control w-full px-3 py-2 border border-gray-300 rounded shadow-sm focus:border-blue-600 focus:outline-none"
                                                onclick="clearFields()"><svg xmlns="http://www.w3.org/2000/svg"
                                                    fill="currentColor" class="bi bi-x text-left h-auto w-25"
                                                    viewBox="0 0 16 16">
                                                    <path
                                                        d="M4.646 4.646a.5.5 0 0 1 .708 0L8 7.293l2.646-2.647a.5.5 0 0 1 .708.708L8.707 8l2.647 2.646a.5.5 0 0 1-.708.708L8 8.707l-2.646 2.647a.5.5 0 0 1-.708-.708L7.293 8 4.646 5.354a.5.5 0 0 1 0-.708z" />
                                                </svg> CLEAR
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>



    <script src="https://code.jquery.com/jquery-3.3.1.slim.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.14.7/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.3.1/js/bootstrap.min.js"></script>

    <!-- Choices.js library -->
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastify-js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/toastr.js/latest/toastr.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.5.25/jspdf.plugin.autotable.min.js"></script>

    <!-- Your custom JavaScript -->
    <script>
    function showAlert(message) {
        // Configure Toastr options
        toastr.options = {
            "closeButton": true,
            "debug": false,
            "newestOnTop": false,
            "progressBar": true,
            "positionClass": "toast-top-center",
            "preventDuplicates": false,
            "onclick": null,
            "showDuration": "300",
            "hideDuration": "1000",
            "timeOut": "5000",
            "extendedTimeOut": "1000",
            "showEasing": "swing",
            "hideEasing": "linear",
            "showMethod": "fadeIn",
            "hideMethod": "fadeOut"
        };

        // Show the Toastr alert
        toastr.warning(message);
    }





    function calculateAge(dob) {
        const birthDate = new Date(dob);
        const today = new Date();
        let age = today.getFullYear() - birthDate.getFullYear();
        const monthDifference = today.getMonth() - birthDate.getMonth();

        if (monthDifference < 0 || (monthDifference === 0 && today.getDate() < birthDate.getDate())) {
            age--;
        }

        return age;
    }

    function docFilterTable() {
        const fromDate = document.getElementById('docFromDate').value;
        const toDate = document.getElementById('docToDate').value;
        const docSelect = document.getElementById('docSelect').value;

        if (!fromDate || !toDate || !docSelect) {
            alert('Please provide both from, to dates and doctor.');
            return;
        }

        const tableBody = document.getElementById('docTableBody');
        tableBody.innerHTML = `
            <tr>
                <td colspan="10" class="py-12 text-center text-slate-500">
                    <div class="inline-flex items-center gap-3">
                        <svg class="animate-spin h-6 w-6 text-cyan-600" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        <span class="font-semibold text-sm text-cyan-800">Loading channeling report data...</span>
                    </div>
                </td>
            </tr>
        `;

        fetch("./attributes/fetchPatientDeta.php?from=" + fromDate + "&to=" + toDate + "&doc=" + encodeURIComponent(docSelect))
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }
                return response.json();
            })
            .then(patientData => {

            const startDate = new Date(fromDate);
            const endDate = new Date(toDate);

            if (isNaN(startDate) || isNaN(endDate)) {
                console.error('Invalid date format.');
                return;
            }

            // Ensure endDate includes the entire day
            endDate.setHours(23, 59, 59, 999);

            const filteredData = patientData.filter(entry => {
                const dateStr = (entry.created_at || '').replace(' ', 'T');
                const entryDate = new Date(dateStr);
                const matchDate = !isNaN(entryDate) ? (entryDate >= startDate && entryDate <= endDate) : true;
                const matchDoc = (!docSelect || docSelect === 'ALL' || (entry.doctor || '').trim() === docSelect.trim());
                return matchDate && matchDoc;
            });

            const formattedData = filteredData.map(entry => {
                const serial = entry.serial;
                const name = entry.name;
                const remark = entry.remark;
                const age = calculateAge(entry.dob);
                const paymentMethod = entry.paymentMethod;
                const np = parseFloat(entry.np) || 0;
                const jmc = parseFloat(entry.jmc) || 0;
                const jd = parseFloat(entry.jd) || 0;
                const total = jmc + jd + np;

                // DB stores created_at in local time (Asia/Colombo) - parse directly without adding double offset
                const createdAtLocal = new Date((entry.created_at || '').replace(' ', 'T'));

                // Get individual date components
                const year = createdAtLocal.getFullYear();
                const month = String(createdAtLocal.getMonth() + 1).padStart(2, '0'); // Months are zero-based
                const day = String(createdAtLocal.getDate()).padStart(2, '0');
                const hours = String(createdAtLocal.getHours()).padStart(2, '0');
                const minutes = String(createdAtLocal.getMinutes()).padStart(2, '0');

                // Format the date as yyyy/mm/dd hh:mm
                const createdAtFormatted = isNaN(createdAtLocal.getTime()) ? entry.created_at : `${year}/${month}/${day} ${hours}:${minutes}`;

                return {
                    SERIAL: serial,
                    NAME: name,
                    AGE: age,
                    CREATED_AT: createdAtFormatted,
                    REMARK: remark,
                    PMETHOD: paymentMethod,
                    NPAID: np,
                    JMC: jmc,
                    JD: jd,
                    TOTAL: total
                };
            });

            const tableBody = document.getElementById('docTableBody');
            tableBody.innerHTML = '';

            if (formattedData.length === 0) {
                tableBody.innerHTML = `
                    <tr>
                        <td colspan="10" class="py-8 text-center text-slate-500 font-medium">
                            No patient channeling records found for the selected date range and doctor.
                        </td>
                    </tr>
                `;
                document.getElementById('docNP').textContent = '0.00';
                document.getElementById('docJMC').textContent = '0.00';
                document.getElementById('docJD').textContent = '0.00';
                document.getElementById('docTotal').textContent = '0.00';
                return;
            }

            // Initialize totals as numbers
            let totalNP = 0;
            let totalJMC = 0;
            let totalJD = 0;
            let grandTotal = 0;

            formattedData.forEach(data => {
                const row = document.createElement('tr');
                row.innerHTML = `
                    <td class="text-center">${data.SERIAL}</td>
                    <td>${data.NAME}</td>
                    <td class="text-center">${data.AGE}</td>
                    <td class="text-center">${data.CREATED_AT}</td>
                    <td class="text-center">${data.REMARK}</td>
                    <td class="text-center">${data.PMETHOD}</td>
                    <td class="text-center">${data.NPAID.toFixed(2)}</td>
                    <td class="text-right">${data.JMC.toFixed(2)}</td>
                    <td class="text-right">${data.JD.toFixed(2)}</td>
                    <td class="text-right">${data.TOTAL.toFixed(2)}</td>
                `;
                tableBody.appendChild(row);

                // Update the totals, ensuring values are numbers
                totalNP += Number(data.NPAID);
                totalJMC += Number(data.JMC);
                totalJD += Number(data.JD);
                grandTotal += Number(data.TOTAL);
            });

            // Update the tfoot elements directly
            document.getElementById('docNP').textContent = totalNP.toFixed(2);
            document.getElementById('docJMC').textContent = totalJMC.toFixed(2);
            document.getElementById('docJD').textContent = totalJD.toFixed(2);
            document.getElementById('docTotal').textContent = grandTotal.toFixed(2);
        })
        .catch(error => {
            console.error('Error fetching patient data:', error);
            const tableBody = document.getElementById('docTableBody');
            if (tableBody) {
                tableBody.innerHTML = `<tr><td colspan="10" class="py-6 text-center text-red-500 font-medium">Failed to load channeling data. Please try again.</td></tr>`;
            }
        });
}







    function downloadPDFFile(doc, filename) {
        // Direct client-side save using jsPDF
        try {
            if (doc && typeof doc.save === 'function') {
                doc.save(filename);
            } else {
                throw new Error("doc.save not available");
            }
        } catch (e) {
            console.warn("Falling back to Blob download:", e);
            const blob = doc.output('blob');
            const url = URL.createObjectURL(blob);
            const a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            setTimeout(() => {
                document.body.removeChild(a);
                URL.revokeObjectURL(url);
            }, 500);
        }
    }

    document.getElementById('docReportPDF').addEventListener('click', function() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF('l', 'mm', 'a4'); // Use landscape for wider columns!

        const fromDate = document.getElementById('docFromDate').value;
        const toDate = document.getElementById('docToDate').value;
        const doctor = document.getElementById('docSelect').value;
        const cashier = document.getElementById('nurseName1').value;

        // Add Header Clinic Info
        doc.setFontSize(20);
        doc.setTextColor(13, 148, 136); // Teal
        doc.text("JEEWAKA MEDICAL CENTRE", 14, 20);
        
        doc.setFontSize(14);
        doc.setTextColor(100, 116, 139); // Slate
        doc.text("Doctor Channeling Report", 14, 28);

        doc.setFontSize(10);
        doc.setTextColor(51, 65, 85);
        doc.text(`Doctor: ${doctor}`, 14, 38);
        doc.text(`Date Range: ${fromDate} to ${toDate}`, 14, 44);
        doc.text(`Generated By: ${cashier} | Generated On: ${new Date().toLocaleString()}`, 14, 50);

        // Get table columns and rows
        const headers = ["Serial", "Patient", "Age", "Arrived", "Remarks", "PMethod", "NPaid (LKR)", "JMC (LKR)", "JD (LKR)", "Total (LKR)"];
        
        const rows = [];
        const tableRows = document.querySelectorAll("#docTableBody tr");
        tableRows.forEach(tr => {
            const cells = tr.querySelectorAll("td");
            if (cells.length === 10) {
                rows.push([
                    cells[0].textContent,
                    cells[1].textContent,
                    cells[2].textContent,
                    cells[3].textContent,
                    cells[4].textContent,
                    cells[5].textContent,
                    cells[6].textContent,
                    cells[7].textContent,
                    cells[8].textContent,
                    cells[9].textContent
                ]);
            }
        });

        // Add Footer Totals Row
        const sumNP = document.getElementById('docNP').textContent;
        const sumJMC = document.getElementById('docJMC').textContent;
        const sumJD = document.getElementById('docJD').textContent;
        const sumTotal = document.getElementById('docTotal').textContent;
        
        rows.push([
            "Sum of Totals",
            "",
            "",
            "",
            "",
            "",
            sumNP,
            sumJMC,
            sumJD,
            sumTotal
        ]);

        doc.autoTable({
            head: [headers],
            body: rows,
            startY: 56,
            theme: 'grid',
            headStyles: { fillColor: [13, 148, 136] }, // Teal header background
            columnStyles: {
                0: { halign: 'center' },
                2: { halign: 'center' },
                3: { halign: 'center' },
                4: { halign: 'center' },
                5: { halign: 'center' },
                6: { halign: 'right' },
                7: { halign: 'right' },
                8: { halign: 'right' },
                9: { halign: 'right' }
            },
            styles: { fontSize: 9 },
            didParseCell: (data) => {
                // Style footer sum of totals row
                if (data.row.index === rows.length - 1) {
                    data.cell.styles.fontStyle = 'bold';
                    data.cell.styles.fillColor = [241, 245, 249]; // Shaded background
                }
            }
        });

        // Clean filename (remove spaces and special characters)
        const safeDocName = (doctor || 'ALL').replace(/[^a-zA-Z0-9_-]/g, '_');
        const filename = `Doctor_Channeling_Report_${safeDocName}_${fromDate}_to_${toDate}.pdf`;

        // Save the PDF using helper
        downloadPDFFile(doc, filename);
    });










    document.addEventListener('DOMContentLoaded', (event) => {
        const fromDateInput = document.getElementById('fromDate');
        const toDateInput = document.getElementById('toDate');

        function showToast(message) {
            Toastify({
                text: message,
                duration: 5000,
                close: true,
                gravity: "top",
                position: "center",
                backgroundColor: "red"
            }).showToast();
        }

        function validateDateRange() {
            if (!fromDateInput.value || !toDateInput.value) return;
            const fromDate = new Date(fromDateInput.value);
            const toDate = new Date(toDateInput.value);

            if (toDate - fromDate > 3 * 24 * 60 * 60 * 1000) { // 3 days in milliseconds
                showToast('Date range cannot exceed 3 days.');
                toDateInput.value = '';
            }
        }

        fromDateInput.addEventListener('change', () => {
            const nurse = document.getElementById('nurseName1').value;
            if (nurse !== 'RAVI  NANAYAKKARA'){
                validateDateRange();
            }
        });

        toDateInput.addEventListener('change', () => {
            const nurse = document.getElementById('nurseName1').value;
            if (nurse !== 'RAVI  NANAYAKKARA'){
                validateDateRange();
            }
        });
    });

    function getLocalTodayIso() {
        const d = new Date();
        return d.getFullYear() + '-' +
            String(d.getMonth() + 1).padStart(2, '0') + '-' +
            String(d.getDate()).padStart(2, '0');
    }

    function openCashReportModal() {
        const modal = document.getElementById('cashReportModal');
        if (modal) {
            modal.classList.remove('hidden');
            // Prefill with today's local date
            const today = getLocalTodayIso();
            document.getElementById('fromDate').value = today;
            document.getElementById('toDate').value = today;
            // Generate live time
            const now = new Date();
            document.getElementById('cashReportGenTime').textContent = now.toLocaleString();
            // Load table
            filterTable();
        }
    }

    function closeCashReportModal() {
        const modal = document.getElementById('cashReportModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function openDocReportModal() {
        const modal = document.getElementById('docReport');
        if (modal) {
            modal.classList.remove('hidden');
            // Prefill with today's local date
            const today = getLocalTodayIso();
            document.getElementById('docFromDate').value = today;
            document.getElementById('docToDate').value = today;
            // Generate live time
            const now = new Date();
            document.getElementById('docReportGenTime').textContent = now.toLocaleString();
            
            docFilterTable();
        }
    }

    function closeDocReportModal() {
        const modal = document.getElementById('docReport');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    function setTodayFilter() {
        const today = new Date().toISOString().split('T')[0];
        document.getElementById('fromDate').value = today;
        document.getElementById('toDate').value = today;
        filterTable();
    }

    function filterTable() {
        const fromDate = document.getElementById('fromDate').value;
        const toDate = document.getElementById('toDate').value;

        if (!fromDate || !toDate) {
            console.error('Please provide both from and to dates.');
            return;
        }

        fetch("./attributes/fetchPatientDeta.php?from=" + fromDate + "&to=" + toDate + "&date_by=cashier")
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }
                return response.json();
            })
            .then(patientData => {

                const startDate = new Date(fromDate);
                const endDate = new Date(toDate);

                if (isNaN(startDate) || isNaN(endDate)) {
                    console.error('Invalid date format.');
                    return;
                }

                // Start date at beginning of day, end date at end of day
                startDate.setHours(0, 0, 0, 0);
                endDate.setHours(23, 59, 59, 999);

                // Filter patients that have a cashier/billing record (lv === '1' or cashier_id IS NOT NULL) and are within date range
                const filteredData = patientData.filter(entry => {
                    if (!entry.cashier_id && entry.lv !== '1') return false;
                    const dateStr = (entry.cashier_date || entry.created_at || '').replace(' ', 'T');
                    const entryDate = new Date(dateStr);
                    return !isNaN(entryDate) && entryDate >= startDate && entryDate <= endDate;
                });

                const groupedData = {};
                filteredData.forEach(entry => {
                    const dateStr = (entry.cashier_date || entry.created_at || '').replace(' ', 'T');
                    const entryDate = new Date(dateStr);
                    const nurse = entry.cashNurse || 'System';
                    const paymentMethod = entry.paymentMethod;
                    const year = entryDate.getFullYear();
                    const month = ('0' + (entryDate.getMonth() + 1)).slice(-2);
                    const day = ('0' + entryDate.getDate()).slice(-2);
                    const dateString = `${year}/${month}/${day}`;

                    if (!groupedData[dateString]) {
                        groupedData[dateString] = {};
                    }

                    if (!groupedData[dateString][nurse]) {
                        groupedData[dateString][nurse] = {
                            cash: 0,
                            card: 0,
                            bank: 0
                        };
                    }

                    let received = parseFloat(entry.received || 0);
                    let cardValue = parseFloat(entry.card || 0);

                    if (paymentMethod === 'cash&card') {
                        groupedData[dateString][nurse].cash += (received - cardValue);
                        groupedData[dateString][nurse].card += cardValue;
                    } else if (paymentMethod === 'cash') {
                        groupedData[dateString][nurse].cash += received;
                    } else if (paymentMethod === 'card') {
                        groupedData[dateString][nurse].card += received;
                    } else if (paymentMethod === 'bank') {
                        groupedData[dateString][nurse].bank += received;
                    }
                });

                const tableBody = document.getElementById('tableBody');
                tableBody.innerHTML = '';

                let sumOfTotals = 0;
                let sumOfCard = 0;
                let sumOfCash = 0;
                let sumOfBank = 0;

                for (const date in groupedData) {
                    if (groupedData.hasOwnProperty(date)) {
                        for (const nurse in groupedData[date]) {
                            if (groupedData[date].hasOwnProperty(nurse)) {
                                const data = groupedData[date][nurse];
                                const total = data.cash + data.card + data.bank;
                                sumOfCash += data.cash;
                                sumOfCard += data.card;
                                sumOfBank += data.bank;
                                sumOfTotals += total;
                                addRow(tableBody, date, nurse, data.cash, data.card, data.bank, total);
                            }
                        }
                    }
                }

                // If table is empty, show empty state message
                if (Object.keys(groupedData).length === 0) {
                    const tr = document.createElement('tr');
                    tr.innerHTML = `<td colspan="6" class="py-8 text-center text-slate-400 font-medium bg-slate-50">No cash transactions found for this date range.</td>`;
                    tableBody.appendChild(tr);
                }

                // Display the sums in the footer
                document.getElementById('sumOfTotals').textContent = sumOfTotals.toFixed(2);
                document.getElementById('sumOfCash').textContent = sumOfCash.toFixed(2);
                document.getElementById('sumOfCard').textContent = sumOfCard.toFixed(2);
                document.getElementById('sumOfBank').textContent = sumOfBank.toFixed(2);

                // Update Metric Cards
                document.getElementById('cardSummaryCash').textContent = sumOfCash.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                document.getElementById('cardSummaryCard').textContent = sumOfCard.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                document.getElementById('cardSummaryBank').textContent = sumOfBank.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                document.getElementById('cardSummaryTotal').textContent = sumOfTotals.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            })
            .catch(error => {
                console.error('Error fetching patient data:', error);
            });
    }

    function addRow(tableBody, date, nurse, cash, card, bank, total) {
        const row = document.createElement('tr');
        row.className = "hover:bg-slate-50/80 transition-colors";

        row.innerHTML = `
            <td class="py-3 px-4 font-semibold text-slate-800">${date}</td>
            <td class="py-3 px-4 text-slate-600">${nurse}</td>
            <td class="py-3 px-4 text-right font-medium text-slate-700">${cash.toFixed(2)}</td>
            <td class="py-3 px-4 text-right font-medium text-slate-700">${card.toFixed(2)}</td>
            <td class="py-3 px-4 text-right font-medium text-slate-700">${bank.toFixed(2)}</td>
            <td class="py-3 px-4 text-right font-bold text-slate-900">${total.toFixed(2)}</td>
        `;

        tableBody.appendChild(row);
    }

    // Modern PDF Download using jsPDF-AutoTable
    document.getElementById('cashReportPDF').addEventListener('click', function() {
        const { jsPDF } = window.jspdf;
        const doc = new jsPDF();

        const fromDate = document.getElementById('fromDate').value;
        const toDate = document.getElementById('toDate').value;
        const cashier = document.getElementById('nurseName1').value;

        // Add Header Clinic Info
        doc.setFontSize(20);
        doc.setTextColor(13, 148, 136); // Teal
        doc.text("JEEWAKA MEDICAL CENTRE", 14, 20);
        
        doc.setFontSize(14);
        doc.setTextColor(100, 116, 139); // Slate
        doc.text("Cashier Shift & Cash Report", 14, 28);

        doc.setFontSize(10);
        doc.setTextColor(51, 65, 85);
        doc.text(`Date Range: ${fromDate} to ${toDate}`, 14, 38);
        doc.text(`Generated By: ${cashier}`, 14, 44);
        doc.text(`Generated On: ${new Date().toLocaleString()}`, 14, 50);

        // Get table columns and rows
        const headers = ["Date", "Nurse / Cashier", "Cash (LKR)", "Card (LKR)", "Bank (LKR)", "Total (LKR)"];
        
        const rows = [];
        const tableRows = document.querySelectorAll("#tableBody tr");
        tableRows.forEach(tr => {
            const cells = tr.querySelectorAll("td");
            if (cells.length === 6) {
                rows.push([
                    cells[0].textContent,
                    cells[1].textContent,
                    cells[2].textContent,
                    cells[3].textContent,
                    cells[4].textContent,
                    cells[5].textContent
                ]);
            }
        });

        // Add Footer Totals Row
        const sumCash = document.getElementById('sumOfCash').textContent;
        const sumCard = document.getElementById('sumOfCard').textContent;
        const sumBank = document.getElementById('sumOfBank').textContent;
        const sumTotal = document.getElementById('sumOfTotals').textContent;
        
        rows.push([
            "Sum of Totals",
            "",
            sumCash,
            sumCard,
            sumBank,
            sumTotal
        ]);

        doc.autoTable({
            head: [headers],
            body: rows,
            startY: 56,
            theme: 'grid',
            headStyles: { fillColor: [13, 148, 136] }, // Teal header background
            columnStyles: {
                0: { halign: 'left' },
                1: { halign: 'left' },
                2: { halign: 'right' },
                3: { halign: 'right' },
                4: { halign: 'right' },
                5: { halign: 'right', fontStyle: 'bold' }
            },
            didParseCell: function(data) {
                // Style the footer total row
                if (data.row.index === rows.length - 1) {
                    data.cell.styles.fontStyle = 'bold';
                    data.cell.styles.fillColor = [241, 245, 249]; // light gray background
                }
            },
            margin: { top: 30 },
            didDrawPage: (data) => {
                doc.setFontSize(8);
                doc.setTextColor(156, 163, 175);
                doc.text(`Page ${doc.internal.getNumberOfPages()}`, doc.internal.pageSize.width - 20, doc.internal.pageSize.height - 10);
            }
        });

        // Save the PDF using helper
        downloadPDFFile(doc, `Nurse_Cash_Report_${fromDate}_to_${toDate}.pdf`);
    });


    //console.log('data',data);


    //populateTable();








    var searchInput = document.getElementById('serialNumber');
    var serialList = document.getElementById('serialList');
    var patientNameInput = document.getElementById('patientName');
    var jdInput = document.getElementById('jd'); // Add a class 'jd-input' to JD input
    var npInput = document.getElementById('np'); // Add a class 'np-input' to NP input
    var totalInput = document.getElementById('total'); // Add a class 'total-input' to Total input
    var receivedInput = document.getElementById('recieved'); // Add a class 'received-input' to Received input
    var remainInput = document.getElementById('remain'); // Add a class 'remain-input' to Remain input
    var nextVisitDateInput = document.getElementById('nvd'); // Add a class 'next-visit-date-input' to Next Visit Date input
    var medicalProblemTextarea = document.getElementById('medicalHistory');
    var allergies = document.getElementById('allergies');
    var patientname2 = document.getElementById('patientname2');
    var remark = document.getElementById('remark');
    var handCash = document.getElementById('handCash');




    const cashInput = document.getElementById('cardInput');

    // Function to toggle visibility of cashInput based on radio button selection
    function toggleCashInputVisibility() {
        if (this.value === 'cash&card') {
            cashInput.classList.remove('hidden');
        } else {
            cashInput.classList.add('hidden');
        }
    }

    // Add event listener to radio buttons
    const radioButtons = document.querySelectorAll('input[name="paymentMethod"]');
    radioButtons.forEach(button => {
        button.addEventListener('change', toggleCashInputVisibility);
    });






    // Declare selectedPatient outside the event listener
    let selectedPatient;
    let cachedPatientData = null;
    let patientDataFetchPromise = null;

    function loadPatientData(forceRefresh = false) {
        if (cachedPatientData && !forceRefresh) {
            return Promise.resolve(cachedPatientData);
        }
        if (patientDataFetchPromise && !forceRefresh) {
            return patientDataFetchPromise;
        }
        patientDataFetchPromise = fetch("./attributes/fetchPatientDeta.php?unbilled_today=1")
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }
                return response.json();
            })
            .then(data => {
                cachedPatientData = data;
                patientData = data;
                patientDataFetchPromise = null;
                return data;
            })
            .catch(error => {
                patientDataFetchPromise = null;
                throw error;
            });
        return patientDataFetchPromise;
    }

    // Pre-fetch patient data eagerly on page load
    document.addEventListener('DOMContentLoaded', function() {
        loadPatientData();
    });

    function selectPatient(patient) {
        selectedPatient = patient;
        searchInput.value = patient.serial;
        if (selectedPatient) {
            patientNameInput.value = (selectedPatient.name || '').toUpperCase();
            patientname2.value = (selectedPatient.name || '').toUpperCase();
            const isQuotation = (selectedPatient.jmcStatus === 'QUOTATION' || parseInt(selectedPatient.print_status_id) === 2);
            if (isQuotation) {
                jdInput.value = 1;
                jdInput.readOnly = true;
                jdInput.title = 'Quotation bill: JD fixed at 1';
            } else {
                jdInput.value = selectedPatient.jd || '';
                jdInput.readOnly = false;
                jdInput.title = '';
            }
            document.getElementById('jmc').value = selectedPatient.jmc || '';
            
            // Asynchronously fetch unpaid sessions for the patient
            const patientIdToFetch = selectedPatient.patient_id;
            fetch(`api/patient/fetch-unpaid.php?patient_id=${patientIdToFetch}`)
                .then(response => response.json())
                .then(unpaidData => {
                    populateTableByDOB(unpaidData);
                    
                    // Calculate totals after fetching unpaid data
                    const jdVal = isQuotation ? 1 : (parseFloat(selectedPatient.jd) || 0);
                    const jmcVal = parseFloat(selectedPatient.jmc) || 0;
                    const npVal = parseFloat(notPaid) || 0;
                    const bsum = jdVal + jmcVal + npVal;
                    
                    totalInput.value = bsum;
                    document.getElementById('amount').value = 'Rs' + bsum + '/=';
                    receivedInput.value = bsum;
                    inputTotal = 'Rs' + bsum + '/=';
                    remainInput.value = 0;
                })
                .catch(err => console.error("Error fetching unpaid sessions:", err));
            
            nextVisitDateInput.value = '';
            const dpEl = document.getElementById('datePicker');
            if (dpEl) dpEl.value = '';
            if (typeof updateSaveButtonState === 'function') updateSaveButtonState();
            
            // Keep the currently selected session doctor locked (do not override from serial number)
            
            allergies.value = selectedPatient.allergies || '';
            medicalProblemTextarea.value = selectedPatient.medicalHistory || '';
            const medProbField = document.getElementById('medicalProblem');
            if (medProbField) {
                medProbField.value = selectedPatient.medicalProblem || '';
            }
            remark.value = selectedPatient.remark || '';
        }
    }

    function updateSuggestions() {
        var inputValue = searchInput.value.trim().toLowerCase();

        loadPatientData().then(data => {
            serialList.innerHTML = '';

            const filteredData = data.filter(patient => {
                if (!patient || !patient.serial) {
                    return false;
                }

                const serialMatches = patient.serial.toLowerCase().includes(inputValue) || 
                                      (patient.name && patient.name.toLowerCase().includes(inputValue));
                const lvMatches = patient.lv === '0';

                return serialMatches && lvMatches;
            });

            filteredData.forEach(patient => {
                var li = document.createElement('li');
                const isQuotation = (patient.jmcStatus === 'QUOTATION' || parseInt(patient.print_status_id) === 2);
                const quoteBadge = isQuotation ? ' <span class="ml-1 px-1.5 py-0.5 text-[10px] font-bold bg-amber-100 text-amber-800 rounded">QUOTATION</span>' : '';
                li.innerHTML = `<strong>${patient.serial}</strong> <span class="text-xs text-gray-600 uppercase">— ${(patient.name || '').toUpperCase()}</span>${quoteBadge}`;
                li.addEventListener('click', function() {
                    selectPatient(patient);
                    serialList.innerHTML = '';
                    serialList.style.display = 'none';
                });
                serialList.appendChild(li);
            });

            serialList.style.display = filteredData.length > 0 ? 'block' : 'none';
        }).catch(error => console.error('Fetch error:', error));
    }

    searchInput.addEventListener('input', function() {
        updateSuggestions();
    });

    searchInput.addEventListener('focus', function() {
        updateSuggestions();
    });

    searchInput.addEventListener('click', function() {
        updateSuggestions();
    });

    document.addEventListener('click', function(e) {
        if (!searchInput.contains(e.target) && !serialList.contains(e.target)) {
            serialList.style.display = 'none';
        }
    });



    var filteredPatient; // Define filteredPatient in a broader scope

    function showUnbilledModal(filteredData) {
        const modal = document.getElementById('unbilledPatientsModal');
        const tbody = document.getElementById('unbilledModalTbody');
        const countLabel = document.getElementById('unbilledCountLabel');
        
        if (!modal || !tbody) return;

        tbody.innerHTML = '';
        if (countLabel) {
            countLabel.textContent = `Total Unbilled: ${filteredData.length}`;
        }

        filteredData.forEach(patient => {
            const createdAtUTC = new Date(patient.created_at);
            const SLST_OFFSET = 5.5 * 60 * 60 * 1000;
            const createdAtSLST = new Date(createdAtUTC.getTime() + SLST_OFFSET);

            const year = createdAtSLST.getFullYear();
            const month = String(createdAtSLST.getMonth() + 1).padStart(2, '0');
            const day = String(createdAtSLST.getDate()).padStart(2, '0');
            const hours = String(createdAtSLST.getHours()).padStart(2, '0');
            const minutes = String(createdAtSLST.getMinutes()).padStart(2, '0');
            const createdAtFormatted = `${year}/${month}/${day} ${hours}:${minutes}`;

            const tr = document.createElement('tr');
            tr.className = "hover:bg-amber-50 transition-colors cursor-pointer";
            tr.innerHTML = `
                <td class="py-3 px-4 font-bold text-amber-700">${patient.serial}</td>
                <td class="py-3 px-4 font-semibold text-slate-900 uppercase">${(patient.name || '').toUpperCase()}</td>
                <td class="py-3 px-4 text-xs text-slate-600">${patient.cashNurse || patient.doctor || '-'}</td>
                <td class="py-3 px-4 text-xs text-slate-600">${createdAtFormatted}</td>
                <td class="py-3 px-4 text-center">
                    <button type="button" class="px-3 py-1 bg-amber-600 hover:bg-amber-700 text-white text-xs font-bold rounded shadow-sm transition-colors">
                        Bill Patient
                    </button>
                </td>
            `;

            tr.addEventListener('click', function() {
                selectPatient(patient);
                closeUnbilledModal();
            });

            tbody.appendChild(tr);
        });

        modal.classList.remove('hidden');
    }

    function closeUnbilledModal() {
        const modal = document.getElementById('unbilledPatientsModal');
        if (modal) {
            modal.classList.add('hidden');
        }
    }

    let isLoggingOut = false;

    // Function to perform logout
    function logout() {
        if (isLoggingOut) return;
        isLoggingOut = true;

        const logoutBtn = document.getElementById('logoutBtn');
        const logoutBtnText = document.getElementById('logoutBtnText');
        const logoutBtnSpinner = document.getElementById('logoutBtnSpinner');

        if (logoutBtn) {
            logoutBtn.disabled = true;
        }
        if (logoutBtnSpinner) {
            logoutBtnSpinner.classList.remove('hidden');
        }
        if (logoutBtnText) {
            logoutBtnText.textContent = "Verifying...";
        }

        function resetLogoutButton() {
            isLoggingOut = false;
            if (logoutBtn) {
                logoutBtn.disabled = false;
            }
            if (logoutBtnSpinner) {
                logoutBtnSpinner.classList.add('hidden');
            }
            if (logoutBtnText) {
                logoutBtnText.textContent = "Log Out Cashier";
            }
        }

        fetch("./attributes/fetchPatientDeta.php?unbilled_today=1")
            .then(response => {
                if (!response.ok) {
                    throw new Error(`HTTP error! Status: ${response.status}`);
                }
                return response.json();
            })
            .then(patientData => {
                resetLogoutButton();
                const filteredData = patientData.filter(patient => {
                    return patient.lv === '0';
                });

                if (filteredData.length > 0) {
                    showUnbilledModal(filteredData);
                } else {
                    if (confirm('Are you sure you want to log out?')) {
                        var xhr = new XMLHttpRequest();
                        xhr.open("GET", "./attributes/logout.php", true);
                        xhr.onreadystatechange = function() {
                            if (xhr.readyState == 4 && xhr.status == 200) {
                                window.location.href = "./index.php";
                            }
                        };
                        xhr.send();
                    }
                }
            })
            .catch(error => {
                resetLogoutButton();
                console.error('Error fetching patient data:', error);
            });
    }


    var inputElement = document.getElementById('nurseName1');
    var fullName = (inputElement.value || '').trim().toLowerCase();
    const currentUserId = <?php echo intval($user_id ?? 0); ?>;

    const todayString = getLocalTodayIso();
    fetch("./attributes/fetchPatientDeta.php?from=" + todayString + "&to=" + todayString + "&date_by=cashier")
        .then(response => {
            if (!response.ok) {
                throw new Error(`HTTP error! Status: ${response.status}`);
            }
            return response.json();
        })
        .then(todayBills => {
            let totalCash = 0;
            (todayBills || []).forEach(patient => {
                // Only count physical cash collected by the currently logged-in nurse
                const rowNurseId = parseInt(patient.cashier_nurse_id || 0);
                const rowNurseName = (patient.cashNurse || '').trim().toLowerCase();
                const isCurrentNurse = (currentUserId > 0 && rowNurseId > 0)
                    ? (rowNurseId === currentUserId)
                    : (rowNurseName === fullName);
                if (!isCurrentNurse) return;

                const pm = (patient.paymentMethod || patient.payment_method || '').toLowerCase();
                const received = parseFloat(patient.received || 0);
                const cardVal = parseFloat(patient.card || 0);
                if (pm === 'cash&card' || (pm.includes('cash') && pm.includes('card'))) {
                    totalCash += Math.max(0, received - cardVal);
                } else if (pm === 'cash') {
                    totalCash += Math.max(0, received);
                }
            });

            handCash.value = totalCash.toFixed(2);
        })
        .catch(error => {
            console.error("Error fetching patient data:", error);
        });




    function filterDataByDOB(dob, name) {
        const dobFilteredData = patientData.filter(patient => patient.dob === dob && (patient.name || '').toUpperCase() === (name || '').toUpperCase());

        // Display the filtered data in the console
        //console.log("Filtered Data by DOB:", dobFilteredData);
        populateTableByDOB(dobFilteredData)
        // You can further process or display the data as needed
    }

    // Example usage: Call this function with a specific DOB
    // Replace 'desiredDOB' with the actual DOB you want to filter

    var notPaid = 0;

    function populateTableByDOB(filteredData) {
        // Clear existing table content
        tbody.innerHTML = '';

        // Filter data where cashier record exists and remain (outstanding balance) is greater than 0
        const validData = filteredData.filter(patient => parseFloat(patient.remain) > 0);

        let totalOutstanding = 0;

        // Iterate over the filtered data and populate the table
        validData.forEach(patient => {
            const tr = document.createElement('tr');
            const serialNoCell = document.createElement('td');
            const dateCell = document.createElement('td');
            const notPaidAmountCell = document.createElement('td');

            // Format date
            const entryDate = new Date(patient.updated_at);
            const dateString = `${entryDate.getFullYear()}/${('0' + (entryDate.getMonth() + 1)).slice(-2)}/${('0' + entryDate.getDate()).slice(-2)}`;

            const remainVal = parseFloat(patient.remain) || 0;
            totalOutstanding += remainVal;

            serialNoCell.textContent = patient.serial;
            dateCell.textContent = dateString;
            notPaidAmountCell.textContent = remainVal.toFixed(2);

            tr.appendChild(serialNoCell);
            tr.appendChild(dateCell);
            tr.appendChild(notPaidAmountCell);
            tbody.appendChild(tr);
        });

        // Set the NP input value and global notPaid variable
        npInput.value = totalOutstanding.toFixed(2);
        notPaid = totalOutstanding;

        // Populate foot total
        const footerTotalTd = document.querySelector("#tbody").nextElementSibling?.querySelector("tr td:last-child");
        if (footerTotalTd) {
            footerTotalTd.textContent = totalOutstanding.toFixed(2);
        }
    }



    // Function to calculate the sum
    function calculateSum(inputTotal, jmcInputValue) {
        // Get the jmc value from the parameter
        jdValue = document.getElementById('jd').value;

        var jmcValue = parseFloat(jmcInputValue) || 0;
        var jdNValue = parseFloat(jdValue) || 0;


        // Calculate the sum
        bsum = inputTotal+ jmcValue;
        var sum = 'Rs' + bsum + '/=';

        // Display the result or use it as needed
        document.getElementById('total').value = bsum;
        document.getElementById('amount').value = sum;
        document.getElementById('recieved').value = bsum;
        //console.log('Sum:', sum);
        //console.log('Not paid:', selectedPatient.remain);


        return sum; // Return the calculated sum if needed
    }

    // Attach event listener to 'jmc' input field
    document.getElementById('jmc').addEventListener('input', function() {
        // Check if selectedPatient is defined before using it
        if (selectedPatient) {
            // Recalculate the sum when 'jmc' input changes
            var totalValue = calculateTotal(selectedPatient); // Make sure 'calculateTotal' function is defined
            var jmcInputValue = this.value; // Get the 'jmc' input value

            inputTotal = calculateSum(totalValue, jmcInputValue);
            // Pass the total and 'jmc' input value to calculateSum
        }
    });

    document.getElementById('jd').addEventListener('input', function() {

        var jdValue = this.value; // Get the 'jmc' input value
        // console.log('jdValue',jdValue)

    });
    document.getElementById('recieved').addEventListener('input', function() {
        var recievedValue = parseFloat(this.value) || 0;
        //console.log('recievedValue:', recievedValue);
        //console.log('inputTotal:', inputTotal);

        // Remove unnecessary characters from inputTotal
        var totalValue = parseFloat(inputTotal.replace(/[^\d.]/g, '')) || 0;
        //console.log('totalValue:', totalValue);


        // Check if totalValue is a valid number
        if (isNaN(totalValue)) {
            console.error('Error: inputTotal is not a valid number');
            return;
        }

        // Calculate the remaining value
        var remainingValue = totalValue - recievedValue;

        // Display the remaining value inside the console
        // console.log('Remaining:', remainingValue);
        document.getElementById('remain').value = remainingValue;
    });



    // Your existing code ...


    // Function to calculate the total based on JD, JMC, and NP values
    function calculateTotal(patient) {

        const jd = parseFloat(patient.jd) || 0;


        return jd + parseFloat(notPaid);
    }




    function fetchData() {
        // Make an AJAX request to the PHP file
        var xhr = new XMLHttpRequest();
        xhr.open("GET", "./attributes/fetchDoctors.php", true);
        xhr.onreadystatechange = function() {
            if (xhr.readyState == 4 && xhr.status == 200) {
                // Parse the JSON response
                var data = JSON.parse(xhr.responseText);
                //console.log(data);
                // Log the data in the console

                // Call a function to populate the select options
                populateSelectOptions(data);
            }
        };
        xhr.send();
    }

    // Function to populate select options
    function populateSelectOptions(data) {
        var selectElement = document.getElementById("doctor");
        var docSelect = document.getElementById("docSelect");
        var docNameInput = document.getElementById("docName");

        // Retrieve the selected index from localStorage
        var savedIndex = localStorage.getItem("selectedDoctorIndex");

        // Clear existing options and set a default option
        selectElement.innerHTML = '<option value="" selected>Select Doctor</option>';
        docSelect.innerHTML = '<option value="ALL" selected>All Doctors</option>';

        // Loop through the data and add options to the select element
        for (var i = 0; i < data.length; i++) {
            var option = document.createElement("option");
            option.value = data[i].userCode; // You can modify this as needed
            option.text = data[i].userCode;
            selectElement.add(option);
            //docSelect.add(option);
        }
        for (var i = 0; i < data.length; i++) {
            var option = document.createElement("option");
            option.value = data[i].userCode; // You can modify this as needed
            option.text = data[i].userCode;
            //selectElement.add(option);
            docSelect.add(option);
        }

        // Set the selected index based on localStorage or default to 0
        selectElement.selectedIndex = savedIndex ? parseInt(savedIndex, 10) : 0;
        docSelect.selectedIndex = savedIndex ? parseInt(savedIndex, 10) : 0;

        // Update the input field with the selected doctor's full name
        updateDocNameInput();

        // Add an event listener for the 'change' event on the select element
        selectElement.addEventListener("change", function() {
            // Save the selected index to localStorage
            localStorage.setItem("selectedDoctorIndex", selectElement.selectedIndex);

            // Update the input field with the selected doctor's full name
            updateDocNameInput();
        });

        function updateDocNameInput() {
            // Get the selected index
            var selectedIndex = selectElement.selectedIndex;

            // Update the input field with the selected doctor's full name
            if (selectedIndex > 0) {
                var selectedDoctor = data[selectedIndex - 1].fullName;
                docNameInput.value = selectedDoctor;



                //console.log(selectedDoctor )
                fetchPatientCount(selectedDoctor);
            } else {
                // Clear the input field if no doctor is selected
                docNameInput.value = "";
            }
        }

        function fetchPatientCount(doctorName) {
            // Fetch patient count from the server using AJAX
            var xhr = new XMLHttpRequest();
            xhr.onreadystatechange = function() {
                if (xhr.readyState === XMLHttpRequest.DONE) {
                    if (xhr.status === 200) {
                        var response = JSON.parse(xhr.responseText);
                        if (response.success) {
                            //console.log('Patient Count:', response.patientCount);
                            document.getElementById('patientCount').value = response.patientCount;


                        } else {
                            console.error('Error fetching patient count:', response.error);
                        }
                    } else {
                        console.error('Failed to fetch patient count. HTTP status:', xhr.status);
                    }
                }
            };

            // Send a GET request to the PHP script
            xhr.open('GET', './attributes/fetchPatientCount.php?doctor=' + encodeURIComponent(doctorName), true);
            xhr.send();
        }
    }
    // Call the fetchData function
    fetchData();

    function clearFields() {
        location.reload();
    }

    function updateSaveButtonState() {
        const submitBtn = document.getElementById('submitBtn');
        if (!submitBtn) return;
        const nvd = (document.getElementById('nvd')?.value || '').trim();
        const medProb = (document.getElementById('medicalProblem')?.value || '').trim();
        const isReady = nvd.length > 0 && medProb.length > 0;
        submitBtn.disabled = !isReady;
        submitBtn.classList.toggle('opacity-50', !isReady);
        submitBtn.classList.toggle('cursor-not-allowed', !isReady);
    }

    document.addEventListener('DOMContentLoaded', function() {
        updateSaveButtonState();
        const nvdEl = document.getElementById('nvd');
        if (nvdEl) {
            nvdEl.addEventListener('input', updateSaveButtonState);
            nvdEl.addEventListener('change', updateSaveButtonState);
        }
        const medProbEl = document.getElementById('medicalProblem');
        if (medProbEl) {
            medProbEl.addEventListener('input', updateSaveButtonState);
            medProbEl.addEventListener('change', updateSaveButtonState);
        }
    });

    let isSubmittingPayment = false;

    function submitForm() {
        if (isSubmittingPayment) return;
        const submitBtn = document.getElementById('submitBtn');
        const userCode = '<?php echo $userCode?>';
        var card = document.getElementById('cardInput').value / 2;
        var serialNumber = document.getElementById('serialNumber').value;
        var patientNameInput = document.getElementById('patientName').value;
        var jdInput = document.getElementById('jd').value /
            2; // Assuming jd is an input element with a 'value' property
        var jmcInput = document.getElementById('jmc').value /
            2; // Assuming jmc is an input element with a 'value' property
        var npInput = document.getElementById('np').value /
            2; // Assuming np is an input element with a 'value' property
        var totalInput = document.getElementById('total').value /
            2; // Assuming total is an input element with a 'value' property
        var receivedInput = document.getElementById('recieved').value /
            2; // Add a class 'received-input' to Received input
        var remainInput = document.getElementById('remain').value /
            2; // Assuming remain is an input element with a 'value' property
        var nextVisitDateInput = document.getElementById('nvd')
            .value.trim(); // Assuming nvd is an input element with a 'value' property
        if (!nextVisitDateInput) {
            alert("Next Visit Date is required.");
            document.getElementById('nvd').focus();
            return;
        }
        var medicalHistory = document.getElementById('medicalHistory').value;
        var medicalProblem = document.getElementById('medicalProblem').value.trim();
        if (!medicalProblem) {
            alert("Medical Problem is required.");
            document.getElementById('medicalProblem').focus();
            return;
        }
        var allergies = document.getElementById('allergies').value;
        var remark = document.getElementById('remark').value;
        var doctor = document.getElementById('doctor').value;

        // Get selected payment method
        var paymentMethod = document.querySelector('input[name="paymentMethod"]:checked').value;



        // Create a data object to send to the server
        var data = {
            doctor: doctor,
            card: card,
            userCode: userCode,
            serialNumber: serialNumber,
            patientNameInput: patientNameInput,
            jdInput: jdInput,
            jmcInput: jmcInput,
            npInput: npInput,
            totalInput: totalInput,
            receivedInput: receivedInput,
            remainInput: remainInput,
            nextVisitDateInput: nextVisitDateInput,
            medicalHistory: medicalHistory,
            medicalProblem: medicalProblem,
            allergies: allergies,
            remark: remark,
            paymentMethod: paymentMethod // Add payment method to data object*/
        };

        //console.log('updating data' , data);

        if (doctor == '' || doctor == 'SELECT') {
            alert('PLEASE SELECT DOCTOR BEFORE SUBMIT THE DATA');
            return;
        } else if (jmcInput == 0 || jmcInput < 0 || jmcInput == '') {
            alert('PLEASE FILL JMC BEFORE SUBMIT THE DATA');
            return;
        }

        isSubmittingPayment = true;
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('opacity-50', 'cursor-not-allowed');
        }

        var xhr = new XMLHttpRequest();
        xhr.open('POST', './attributes/updatePatient.php', true);
        xhr.setRequestHeader('Content-Type', 'application/json');
        xhr.onreadystatechange = function() {
            if (xhr.readyState === XMLHttpRequest.DONE) {
                if (xhr.status === 200) {
                    location.reload();
                } else {
                    isSubmittingPayment = false;
                    if (typeof updateSaveButtonState === 'function') updateSaveButtonState();
                    console.error('Error:', xhr.status);
                    alert('Failed to save payment. Please try again.');
                }
            }
        };
        xhr.onerror = function() {
            isSubmittingPayment = false;
            if (typeof updateSaveButtonState === 'function') updateSaveButtonState();
            alert('Network error while saving payment.');
        };
        xhr.send(JSON.stringify(data));


        // Now 'data' object contains the values of your form inputs
        /*
           fetch('./attributes/updatePatient.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(data),
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(result => {
                console.log(result);
                if (result.status === 'success') {
                    // Show a success toast message
                    Toastify({
                        text: "Success! Your action was completed.",
                        duration: 9000, // Duration in milliseconds
                        close: true, // Whether to show a close button
                        gravity: "bottom", // Display position
                        position: 'right', // Toast position (top, bottom, left, right)
                        backgroundColor: "green", // Background color
                    }).showToast();

                    // Reload the page after successful update
                    location.reload();
                } else {
                    // Show an error toast message
                    Toastify({
                        text: `Error: ${result.message}`,
                        duration: 9000, // Duration in milliseconds
                        close: true, // Whether to show a close button
                        gravity: "bottom", // Display position
                        position: 'right', // Toast position (top, bottom, left, right)
                        backgroundColor: "red", // Background color
                    }).showToast();
                }
            })
            .catch(error => {
                console.error('Error:', error);
                // Show an error toast message for network errors
                Toastify({
                    text: "Network error! Please try again later.",
                    duration: 9000, // Duration in milliseconds
                    close: true, // Whether to show a close button
                    gravity: "bottom", // Display position
                    position: 'right', // Toast position (top, bottom, left, right)
                    backgroundColor: "red", // Background color
                }).showToast();
            });*/
    }
    </script>
    <script>lucide.createIcons();</script>
</body>

</html>