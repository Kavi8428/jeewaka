<?php
session_start();
// Include connection file
require_once './connection.php';
require_once __DIR__ . '/dashboard/includes/access_control.php';

// Enforce Pharmacy terminal access policy
require_access('page:pharmacy');

// Check if user_id is set in session
if (isset($_SESSION["user_id"])) {
    // Get the user ID from the session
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
        $nurseCode = $row["userCode"];
    } else {
        // User not found, display error message
        echo "Error: User information not found.";
    }
} else {
    // User not logged in, redirect to login page using JavaScript
    echo '<script>window.location.href = "./index.php";</script>';
    exit();
}
?>






<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PHARMACY - JMC</title>
    
    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/choices.js/public/assets/styles/choices.min.css">
    <script src="https://cdn.jsdelivr.net/npm/choices.js/public/assets/scripts/choices.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jquery/3.6.0/jquery.min.js"></script>
    <link href="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js" crossorigin="anonymous"></script>

    <style>
        * {
            box-sizing: border-box;
        }
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            background-color: #f1f5f9 !important;
            margin: 0;
            padding: 0;
            color: #1e293b;
        }

        /* Navbar Styling */
        .app-navbar {
            background-color: #17a2b8;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.6rem 1.5rem;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
        }
        .brand-container {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .brand-title {
            font-family: cursive, sans-serif;
            color: #7e22ce;
            font-size: 1.25rem;
            font-weight: 700;
            text-decoration: none;
        }
        .page-badge {
            color: #ffffff;
            font-weight: 700;
            font-size: 0.95rem;
            letter-spacing: 0.5px;
        }
        .nav-links {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .nav-btn {
            border: 1px solid rgba(255,255,255,0.7);
            color: #0f172a;
            padding: 5px 14px;
            border-radius: 6px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s;
        }
        .nav-btn:hover {
            background: rgba(255,255,255,0.2);
            color: #ffffff;
        }
        .user-profile {
            display: flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }
        .user-profile img {
            border-radius: 50%;
            border: 2px solid rgba(255,255,255,0.8);
        }
        .user-profile input {
            background: transparent;
            border: none;
            color: #ffffff;
            font-weight: 600;
            font-size: 0.9rem;
            width: 140px;
            cursor: pointer;
        }
        .user-profile input:focus {
            outline: none;
        }

        /* Main Container Card */
        .main-card {
            background: #ffffff;
            margin: 20px;
            border-radius: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            padding: 24px 30px;
        }
        .section-title {
            font-size: 1.35rem;
            font-weight: 700;
            color: #0f172a;
            margin-top: 0;
            margin-bottom: 20px;
            letter-spacing: 0.5px;
        }

        /* Patient Info Row */
        .patient-info-row {
            display: flex;
            align-items: center;
            gap: 24px;
            margin-bottom: 24px;
        }
        .info-col-serial {
            width: 280px;
        }
        .info-col-input {
            flex: 1;
        }

        .select2-container {
            width: 100% !important;
        }
        .select2-container--default .select2-selection--single {
            height: 28px !important;
            border: none !important;
            border-radius: 0 !important;
            display: flex !important;
            align-items: center !important;
            background-color: transparent !important;
            padding-left: 0 !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__rendered {
            line-height: 28px !important;
            font-size: 0.95rem !important;
            font-weight: 600 !important;
            color: #1e293b !important;
            padding-left: 0 !important;
        }
        .select2-container--default .select2-selection--single .select2-selection__arrow {
            height: 28px !important;
            right: 0px !important;
        }
        .select2-container--default.select2-container--focus .select2-selection--single {
            border-color: transparent !important;
            box-shadow: none !important;
        }

        .custom-floating-group {
            position: relative;
            background-color: #edf2f7;
            border-radius: 6px;
            padding: 6px 14px;
            height: 48px;
            border: 1px solid #cbd5e1;
            display: flex;
            flex-direction: column;
            justify-content: center;
        }
        .custom-floating-group label {
            font-size: 0.72rem;
            font-weight: 700;
            color: #64748b;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            margin-bottom: 1px;
        }
        .custom-floating-group input {
            background: transparent;
            border: none;
            font-size: 0.95rem;
            font-weight: 600;
            color: #0f172a;
            width: 100%;
            outline: none;
            padding: 0;
        }

        /* Pharmacy Prescription Table */
        .pharmacy-table-wrapper {
            border: 1px solid #cbd5e1;
            border-radius: 8px;
            overflow: visible !important;
            margin-bottom: 24px;
            position: relative;
        }
        table#pharmacyTable select.form-select {
            width: 100%;
            height: 38px;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 4px 10px;
            font-size: 0.9rem;
            font-weight: 600;
            color: #0f172a;
            background-color: #ffffff;
            outline: none;
            transition: all 0.15s ease-in-out;
            cursor: pointer;
        }
        table#pharmacyTable select.form-select:focus,
        table#pharmacyTable select.form-select:hover {
            border-color: #17a2b8;
            box-shadow: 0 0 0 2px rgba(23, 162, 184, 0.15);
        }
        table#pharmacyTable {
            width: 100%;
            table-layout: fixed;
            border-collapse: separate;
            border-spacing: 0;
            margin-bottom: 0;
            background: #ffffff;
            overflow: visible;
        }
        table#pharmacyTable th {
            background-color: #17a2b8;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.85rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 10px 8px;
            border: 1px solid #138496;
            text-align: center;
        }
        table#pharmacyTable td {
            padding: 6px 4px;
            border: 1px solid #e2e8f0;
            text-align: center;
            vertical-align: middle;
            position: relative;
        }
        table#pharmacyTable td:first-child {
            text-align: left;
        }
        table#pharmacyTable tbody tr {
            position: relative;
            transition: background-color 0.15s ease;
        }
        table#pharmacyTable tbody tr:hover {
            background-color: #f8fafc;
        }
        table#pharmacyTable tbody tr:focus-within {
            z-index: 50;
        }
        /* Elevate the row and cell containing an active/open dropdown above all other rows and footer */
        table#pharmacyTable tbody tr:has(.choices.is-open),
        table#pharmacyTable tbody tr.has-open-choices {
            z-index: 9999 !important;
        }
        table#pharmacyTable tbody tr:has(.choices.is-open) td:first-child,
        table#pharmacyTable tbody tr.has-open-choices td:first-child {
            z-index: 10000 !important;
        }
        table#pharmacyTable input[type="number"] {
            width: 100%;
            border: 1px solid transparent;
            background: transparent;
            text-align: center;
            font-size: 0.95rem;
            font-weight: 600;
            color: #0f172a;
            padding: 6px 4px;
            border-radius: 4px;
            outline: none;
            transition: all 0.15s ease-in-out;
        }
        table#pharmacyTable input[type="number"]:focus,
        table#pharmacyTable input[type="number"]:hover {
            border-color: #cbd5e1;
            background-color: #ffffff;
        }
        table#pharmacyTable input[readonly] {
            color: #334155;
        }
        /* Hide number spinners so values get the full box width */
        table#pharmacyTable input[type="number"]::-webkit-outer-spin-button,
        table#pharmacyTable input[type="number"]::-webkit-inner-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }
        table#pharmacyTable input[type="number"] {
            -moz-appearance: textfield;
            appearance: textfield;
        }
        /* Price (P, PFD) and Total inputs: right-aligned like a bill */
        table#pharmacyTable tbody td:nth-child(10) input,
        table#pharmacyTable tbody td:nth-child(11) input,
        table#pharmacyTable tfoot td:nth-child(2) input,
        table#pharmacyTable tfoot td:nth-child(3) input {
            text-align: right;
            padding-right: 8px;
        }

        /* Choices.js Table Dropdown Fit & Z-index */
        .choices {
            margin-bottom: 0 !important;
            width: 100% !important;
            position: relative !important;
            font-size: 0.9rem !important;
        }
        .choices.is-open {
            z-index: 10050 !important;
        }
        .choices__inner {
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            background-color: #ffffff !important;
            min-height: 38px !important;
            padding: 4px 8px !important;
            font-size: 0.9rem !important;
            font-weight: 600 !important;
            display: flex !important;
            align-items: center !important;
            cursor: pointer;
        }
        .choices.is-focused .choices__inner,
        .choices.is-open .choices__inner {
            border-color: #17a2b8 !important;
            box-shadow: 0 0 0 2px rgba(23, 162, 184, 0.15) !important;
        }
        .choices.is-disabled .choices__inner {
            background-color: #f1f5f9 !important;
            cursor: not-allowed !important;
            opacity: 0.75 !important;
            border-color: #e2e8f0 !important;
        }
        .choices__list--single {
            padding: 0 !important;
            text-align: left !important;
            font-size: 0.9rem !important;
            font-weight: 600 !important;
            color: #0f172a !important;
        }
        .choices__list--dropdown,
        .choices__list[aria-expanded],
        .choices .choices__list.is-active {
            z-index: 10050 !important;
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 6px !important;
            box-shadow: 0 10px 25px rgba(0, 0, 0, 0.18) !important;
            max-height: 260px !important;
            overflow-y: auto !important;
            text-align: left !important;
            position: absolute !important;
            left: 0 !important;
            width: 100% !important;
            pointer-events: auto !important;
        }
        /* Default downward positioning when normal */
        .choices:not(.is-flipped) .choices__list--dropdown {
            top: 100% !important;
            bottom: auto !important;
        }
        /* Upward positioning when flipped near table bottom */
        .choices.is-flipped .choices__list--dropdown {
            top: auto !important;
            bottom: 100% !important;
            margin-bottom: 4px;
        }
        .choices__list--dropdown .choices__item,
        .choices__list[aria-expanded] .choices__item {
            padding: 8px 12px !important;
            font-size: 0.88rem !important;
            font-weight: 500 !important;
            color: #1e293b !important;
            text-align: left !important;
        }
        .choices__list--dropdown .choices__item--selectable.is-highlighted,
        .choices__list[aria-expanded] .choices__item--selectable.is-highlighted {
            background-color: #f1f5f9 !important;
            color: #0f172a !important;
        }
        .choices__input {
            background-color: #f8fafc !important;
            border: 1px solid #cbd5e1 !important;
            border-radius: 4px !important;
            font-size: 0.88rem !important;
            padding: 6px 10px !important;
            margin-bottom: 6px !important;
            width: 100% !important;
        }

        /* Footer Row */
        table#pharmacyTable tfoot tr {
            background-color: #f8fafc;
            font-weight: 700;
        }
        table#pharmacyTable tfoot td {
            padding: 10px 4px;
            border-top: 2px solid #cbd5e1;
            color: #0f172a;
        }
        table#pharmacyTable tfoot input {
            background-color: #ffffff !important;
            border: 1px solid #cbd5e1 !important;
            font-weight: 700 !important;
            color: #0f172a !important;
        }

        /* Action Buttons Bar */
        .action-bar {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 16px;
            margin-top: 10px;
        }
        .btn-action {
            height: 42px;
            padding: 0 24px;
            border-radius: 6px;
            font-size: 0.88rem;
            font-weight: 700;
            letter-spacing: 0.5px;
            border: none;
            cursor: pointer;
            color: #ffffff;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            transition: transform 0.1s ease, box-shadow 0.1s ease;
        }
        .btn-action:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 6px rgba(0,0,0,0.15);
        }
        .btn-quotation { background-color: #2563eb; }
        .btn-quotation:hover { background-color: #1d4ed8; }
        
        .btn-save { background-color: #17a2b8; }
        .btn-save:hover { background-color: #138496; }

        .btn-print { background-color: #64748b; }
        .btn-print:hover { background-color: #475569; }

        .btn-clear { background-color: #dc2626; }
        .btn-clear:hover { background-color: #b91c1c; }

        .btn-addrow { background-color: #16a34a; }
        .btn-addrow:hover { background-color: #15803d; }

        .btn-remove-billed { background-color: #d97706; }
        .btn-remove-billed:hover { background-color: #b45309; }

        /* Row Delete Button Styling */
        .btn-row-delete {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
            padding: 5px 10px;
            background-color: #fee2e2;
            color: #dc2626;
            border: 1px solid #fca5a5;
            border-radius: 6px;
            font-size: 0.75rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.15s ease-in-out;
            line-height: 1;
        }
        .btn-row-delete:hover {
            background-color: #dc2626;
            color: #ffffff;
            border-color: #dc2626;
            box-shadow: 0 2px 4px rgba(220, 38, 38, 0.2);
        }
        .btn-row-delete:active {
            transform: scale(0.96);
        }

        /* Modal styling */
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0;
            z-index: 1050;
            width: 100%; height: 100%;
            background-color: rgba(15, 23, 42, 0.6);
            backdrop-filter: blur(2px);
        }
        .modal.show { display: block; overflow-x: hidden; overflow-y: auto; }
        .modal-dialog {
            margin: 2rem auto;
            max-width: 650px;
        }
        .modal-content {
            background: #ffffff;
            border-radius: 10px;
            border: none;
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            overflow: hidden;
        }
        .modal-header {
            background-color: #17a2b8;
            color: #ffffff;
            padding: 14px 20px;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .modal-title { margin: 0; font-size: 1.1rem; font-weight: 700; }
        .modal-header .close {
            background: transparent;
            border: none;
            color: #ffffff;
            font-size: 1.5rem;
            cursor: pointer;
        }
        .modal-body { padding: 20px; }
        .modal-footer {
            padding: 12px 20px;
            background-color: #f8fafc;
            display: flex;
            justify-content: flex-end;
        }
    </style>
    <script src="https://unpkg.com/lucide@latest/dist/umd/lucide.min.js"></script>
</head>
<body>

    <!-- Top Navigation Bar -->
    <nav class="app-navbar">
        <div class="brand-container">
            <a class="brand-title" href="#">Jeewaka Medical Centre</a>
            <span class="page-badge">PHARMACY</span>
        </div>
        <div class="nav-links">
            <?php if (can_access('page:register')): ?>
            <a class="nav-btn" href="./home-nfc.php">PATIENT REGISTER</a>
            <?php endif; ?>
            <?php if (can_access('page:inventory/grn')): ?>
            <a class="nav-btn" href="./dashboard/index.php?page=inventory/grn">GRN INVOICES</a>
            <?php endif; ?>
            <a class="nav-btn" href="./dashboard/index.php">DASHBOARD</a>
            <div class="user-profile" data-toggle="modal" data-target="#myModal">
                <img src="./src/img/nurse1.png" width="32" height="32" alt="User image">
                <input type="text" id="nurseName1" value="<?php echo $fullName;?>" readonly>
            </div>
        </div>
    </nav>

    <!-- Report Modal -->
    <div class="modal fade" id="myModal" tabindex="-1" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable" role="document">
            <div class="modal-content" style="border-radius: 12px; overflow: hidden; border: none; box-shadow: 0 20px 25px -5px rgba(0,0,0,0.1), 0 10px 10px -5px rgba(0,0,0,0.04);">
                <div class="modal-header" style="background: linear-gradient(135deg, #0f766e 0%, #0d9488 100%); color: white; padding: 16px 24px; display: flex; align-items: center; justify-content: space-between;">
                    <h4 class="modal-title" style="font-weight: 700; font-size: 1.25rem; letter-spacing: 0.5px; margin: 0; display: flex; align-items: center; gap: 10px;">
                        <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                        DAILY PHARMACY DISPENSING REPORT
                    </h4>
                    <button type="button" class="close" data-dismiss="modal" style="color: white; opacity: 0.8; font-size: 1.75rem; font-weight: 300; background: none; border: none; cursor: pointer;">&times;</button>
                </div>
                <div class="modal-body" style="padding: 20px 24px; background-color: #f8fafc;">
                    
                    <!-- Control Bar -->
                    <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; background: white; padding: 14px 18px; border-radius: 10px; border: 1px solid #e2e8f0; margin-bottom: 20px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <label for="modalDate" style="font-weight: 600; font-size: 0.875rem; color: #475569; margin: 0;">Report Date:</label>
                            <input type="date" id="modalDate" value="<?php echo date('Y-m-d'); ?>" style="padding: 7px 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-weight: 500; color: #1e293b; background: #fff;">
                            <button id="dateButton" type="button" onclick="modalFilter()" class="btn" style="height: 38px; padding: 0 18px; background: #0d9488; color: white; font-weight: 600; border-radius: 6px; border: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; transition: all 0.2s;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                                FILTER
                            </button>
                        </div>
                        <div style="display: flex; flex-wrap: wrap; align-items: center; gap: 8px;">
                            <button type="button" onclick="printPharmacyReport()" class="btn" style="height: 38px; padding: 0 14px; background: #16a34a; color: white; font-weight: 600; border-radius: 6px; border: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; transition: all 0.2s;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="6 9 6 2 18 2 18 9"></polyline><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                PRINT (A4)
                            </button>
                            <button type="button" onclick="printPharmacyReport80mm()" class="btn" style="height: 38px; padding: 0 14px; background: #0f766e; color: white; font-weight: 600; border-radius: 6px; border: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; transition: all 0.2s;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"></path><rect x="6" y="14" width="12" height="8"></rect></svg>
                                PRINT (80MM POS)
                            </button>
                            <button type="button" id="btnDownloadPdf" onclick="downloadPharmacyReportPDF()" class="btn" style="height: 38px; padding: 0 14px; background: #0284c7; color: white; font-weight: 600; border-radius: 6px; border: none; display: inline-flex; align-items: center; gap: 6px; cursor: pointer; transition: all 0.2s;">
                                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                                <span>DOWNLOAD PDF</span>
                            </button>
                        </div>
                    </div>

                    <!-- Summary KPI Cards -->
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 14px; margin-bottom: 20px;">
                        <div style="background: white; padding: 14px 18px; border-radius: 8px; border: 1px solid #e2e8f0; border-left: 4px solid #0d9488;">
                            <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">TOTAL VISITS / SERIALS</div>
                            <div id="kpiTotalVisits" style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin-top: 4px;">0</div>
                        </div>
                        <div style="background: white; padding: 14px 18px; border-radius: 8px; border: 1px solid #e2e8f0; border-left: 4px solid #3b82f6;">
                            <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">TOTAL ITEMS DISPENSED</div>
                            <div id="kpiTotalItems" style="font-size: 1.5rem; font-weight: 700; color: #0f172a; margin-top: 4px;">0</div>
                        </div>
                        <div style="background: white; padding: 14px 18px; border-radius: 8px; border: 1px solid #e2e8f0; border-left: 4px solid #16a34a;">
                            <div style="font-size: 0.75rem; font-weight: 700; color: #64748b; text-transform: uppercase; letter-spacing: 0.5px;">GRAND TOTAL REVENUE</div>
                            <div id="kpiGrandTotal" style="font-size: 1.5rem; font-weight: 700; color: #16a34a; margin-top: 4px;">LKR 0.00</div>
                        </div>
                    </div>

                    <!-- Printable Report Content Container -->
                    <div id="printArea" style="background: white; padding: 24px; border-radius: 10px; border: 1px solid #e2e8f0; box-shadow: 0 1px 3px rgba(0,0,0,0.05);">
                        <div style="display: flex; justify-content: space-between; align-items: flex-end; padding-bottom: 14px; border-bottom: 2px solid #0f766e; margin-bottom: 16px;">
                            <div>
                                <h3 style="font-size: 1.2rem; font-weight: 800; color: #0f766e; margin: 0;">JEEWAKA MEDICAL CENTRE</h3>
                                <p style="font-size: 0.85rem; color: #64748b; margin: 2px 0 0 0; font-weight: 500;">Pharmacy Dispensing Daily Summary</p>
                            </div>
                            <div style="text-align: right;">
                                <label id="date" style="font-size: 0.825rem; font-weight: 600; color: #475569; margin: 0; display: block;"></label>
                            </div>
                        </div>
                        <script>
                            const d = new Date();
                            const formattedTimestamp = `Generated: ${d.getFullYear()}/${(d.getMonth() + 1).toString().padStart(2, '0')}/${d.getDate().toString().padStart(2, '0')} ${d.getHours().toString().padStart(2, '0')}:${d.getMinutes().toString().padStart(2, '0')}:${d.getSeconds().toString().padStart(2, '0')}`;
                            document.getElementById("date").textContent = formattedTimestamp;
                        </script>
                      
                        <div style="overflow-x: auto;">
                            <table id="modeltable" class="table" style="width:100%; border-collapse: collapse; margin-bottom: 0;">
                                <thead>
                                    <tr style="background: #0f766e; color: white;">
                                        <th style="padding: 10px 12px; text-align: left; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; border: 1px solid #0f766e; width: 15%;">SERIAL NO</th>
                                        <th style="padding: 10px 12px; text-align: center; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; border: 1px solid #0f766e; width: 18%;">STATUS</th>
                                        <th style="padding: 10px 12px; text-align: left; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; border: 1px solid #0f766e; width: 42%;">MEDICATION ITEM</th>
                                        <th style="padding: 10px 12px; text-align: center; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; border: 1px solid #0f766e; width: 10%;">QTY</th>
                                        <th style="padding: 10px 12px; text-align: right; font-size: 0.8rem; font-weight: 700; text-transform: uppercase; border: 1px solid #0f766e; width: 15%;">TOTAL (LKR)</th>
                                    </tr>
                                </thead>
                                <tbody></tbody>
                                <tfoot>
                                    <tr style="font-weight: 800; background: #f1f5f9; font-size: 0.95rem; border-top: 2px solid #0f766e;">
                                        <td colspan="4" style="padding: 12px; text-align: right; color: #0f172a; border: 1px solid #cbd5e1;">REPORT GRAND TOTAL:</td>
                                        <td id="grandTotal" style="padding: 12px; text-align: right; color: #16a34a; border: 1px solid #cbd5e1;">LKR 0.00</td>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>
                </div>
                <div class="modal-footer" style="padding: 12px 24px; background: white; border-top: 1px solid #e2e8f0; display: flex; justify-content: flex-end;">
                    <button type="button" class="btn" style="height: 38px; padding: 0 20px; background: #64748b; color: white; font-weight: 600; border-radius: 6px; border: none; cursor: pointer;" data-dismiss="modal">CLOSE</button>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Content Container -->
    <div class="main-card">
        <h2 class="section-title">PHARMACY</h2>

        <!-- Patient Details Section -->
        <div class="patient-info-row">
            <div class="info-col-serial">
                <div class="custom-floating-group">
                    <label for="serial">Serial Number</label>
                    <select class="form-select" name="serial" id="serial">
                        <option value="">Search for serial...</option>
                    </select>
                </div>
            </div>
            <div class="info-col-input">
                <div class="custom-floating-group">
                    <label for="name">Name</label>
                    <input type="text" id="name" value="" placeholder="Patient Full Name" readonly style="text-transform: uppercase;">
                </div>
            </div>
            <div class="info-col-input">
                <div class="custom-floating-group">
                    <label for="age">Age</label>
                    <input type="text" id="age" value="" placeholder="Patient Age" readonly>
                </div>
            </div>
            <div class="info-col-input">
                <div class="custom-floating-group">
                    <label for="selectedStock">Stock</label>
                    <input type="text" id="selectedStock" value="" placeholder="Available Stock" readonly>
                </div>
            </div>
        </div>

        <!-- Prescription Table -->
        <div class="pharmacy-table-wrapper">
            <table id="pharmacyTable">
                <thead>
                    <tr>
                        <th style="width: 31%;">Item Code</th>
                        <th style="width: 4.8%;">M</th>
                        <th style="width: 4.8%;">N</th>
                        <th style="width: 4.8%;">E</th>
                        <th style="width: 4.8%;">Nt</th>
                        <th style="width: 4.8%;">D</th>
                        <th style="width: 5.6%;">Qt</th>
                        <th style="width: 5.6%;">A+/A-</th>
                        <th style="width: 5.2%;">D%</th>
                        <th style="width: 12.55%;">P</th>
                        <th style="width: 12.55%;">PFD</th>
                        <th style="width: 3.5%;"></th>
                    </tr>
                </thead>
                <tbody>
                    <tr id="row_0">
                        <td>
                            <select class="form-select" name="mediName_0" id="mediName_0" disabled>
                                <option value="">SELECT</option>
                            </select>
                        </td>
                        <td><input type="number" name="morning_0" id="morning_0" min="0"></td>
                        <td><input type="number" name="noon_0" id="noon_0" min="0"></td>
                        <td><input type="number" name="evening_0" id="evening_0" min="0"></td>
                        <td><input type="number" name="night_0" id="night_0" min="0"></td>
                        <td><input type="number" name="days_0" id="days_0" min="0"></td>
                        <td>
                            <input type="number" name="qty_0" id="qty_0" min="0" readonly>
                            <input type="number" name="staticQty_0" id="staticQty_0" value="" hidden>
                            <input type="number" name="rowQty_0" id="rowQty_0" value="" hidden>
                            <input type="number" name="up_0" id="up_0" min="0" hidden>
                        </td>
                        <td><input name="add_0" id="add_0" type="number" min="0"></td>
                        <td><input name="dis_0" id="dis_0" type="number" min="0"></td> 
                        <td><input name="cost_0" id="cost_0" type="number" readonly min="0"></td>
                        <td><input name="dp_0" id="dp_0" type="number" readonly min="0"></td>
                        <td>
                            <button type="button" class="btn-row-delete" onclick="removeRow(this)" title="Delete Row">
                                <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                                    <polyline points="3 6 5 6 21 6"></polyline>
                                    <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                                </svg>
                                <!-- <span>Delete</span> -->
                            </button>
                        </td>
                    </tr>
                </tbody>
                <tfoot>
                    <tr>
                        <td colspan="9" style="text-align: right; font-weight: 700; padding-right: 15px;">Total:</td>
                        <td><input name="total" id="total" type="number" readonly style="text-align: right; font-weight: 700;"></td>
                        <td><input name="dpTotal" id="dpTotal" type="number" readonly style="text-align: right; font-weight: 700;"></td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- Action Bar -->
        <div class="action-bar">
            <button class="btn-action btn-quotation" onclick="printReceipt()">QUOTATION</button>
            <button class="btn-action btn-save" id="submit" onclick="save('PAYMENT')">SAVE</button>
            <button class="btn-action btn-print" id="p&s" onclick="printANDsave()">SALE PRINT</button>
            <button class="btn-action btn-clear" id="clear">CLEAR</button>
            <button class="btn-action btn-addrow" onclick="addNewRow()">ADD ROW</button>
            <button class="btn-action btn-remove-billed" type="button" onclick="openRemoveBilledModal()">REMOVE BILLED ITEM</button>
        </div>
    </div>

    <!-- Remove Billed Item Modal (ONLY Unsettled Bills pending Cashier) -->
    <div id="removeBilledModal" style="display:none; position:fixed; inset:0; z-index:2000; background:rgba(15,23,42,0.65); backdrop-filter:blur(2px); align-items:center; justify-content:center; padding:16px;">
        <div style="background:#fff; border-radius:12px; width:100%; max-width:980px; max-height:92vh; display:flex; flex-direction:column; overflow:hidden; box-shadow:0 25px 50px -12px rgba(0,0,0,0.3);">
            <!-- Header -->
            <div style="background:linear-gradient(135deg,#b45309,#d97706); color:#fff; padding:14px 20px; display:flex; align-items:center; justify-content:space-between;">
                <div>
                    <h3 style="margin:0; font-size:1.05rem; font-weight:700;">Remove Item from Billed Prescription</h3>
                    <p style="margin:2px 0 0; font-size:0.75rem; opacity:0.9;">Showing only <strong>unsettled bills</strong> (pending Cashier). Cashier-settled bills are hidden and locked.</p>
                </div>
                <button type="button" onclick="closeRemoveBilledModal()" style="background:none; border:none; color:#fff; font-size:1.6rem; cursor:pointer; line-height:1;">&times;</button>
            </div>

            <!-- Body -->
            <div style="padding:16px 20px; overflow-y:auto; flex:1; background:#f8fafc;">
                <!-- Search & Date Filter -->
                <div style="display:flex; flex-wrap:wrap; gap:10px; align-items:center; background:#fff; border:1px solid #e2e8f0; border-radius:8px; padding:10px 14px; margin-bottom:14px;">
                    <input type="date" id="rbDate" value="<?php echo date('Y-m-d'); ?>" onchange="loadUnsettledBills()" style="padding:6px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:0.85rem;">
                    <input type="text" id="rbSearch" placeholder="Search Serial # or Patient Name..." oninput="debounceLoadUnsettledBills()" style="flex:1; min-width:180px; padding:6px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:0.85rem;">
                    <button type="button" onclick="loadUnsettledBills()" style="padding:6px 14px; background:#0f766e; color:#fff; border:none; border-radius:6px; font-size:0.82rem; font-weight:600; cursor:pointer;">Refresh</button>
                </div>

                <!-- Two-column layout: List & Details -->
                <div style="display:grid; grid-template-columns:1fr 1.5fr; gap:14px;">
                    <!-- Left: Unsettled Bills List -->
                    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden; display:flex; flex-direction:column; max-height:420px;">
                        <div style="padding:8px 12px; background:#f1f5f9; border-bottom:1px solid #e2e8f0; font-size:0.75rem; font-weight:700; color:#475569; text-transform:uppercase;">
                            Unsettled Billed Serials (<span id="rbBillCount">0</span>)
                        </div>
                        <div id="rbBillsList" style="overflow-y:auto; flex:1; divide-y:#f1f5f9;">
                            <div style="padding:20px; text-align:center; color:#94a3b8; font-size:0.85rem;">Loading...</div>
                        </div>
                    </div>

                    <!-- Right: Selected Bill Items -->
                    <div style="background:#fff; border:1px solid #e2e8f0; border-radius:8px; overflow:hidden; display:flex; flex-direction:column; max-height:420px;">
                        <div style="padding:10px 14px; background:#f1f5f9; border-bottom:1px solid #e2e8f0; display:flex; justify-content:space-between; align-items:center;">
                            <div>
                                <div id="rbDetailTitle" style="font-size:0.9rem; font-weight:700; color:#0f172a;">Select a bill from the left</div>
                                <div id="rbDetailSub" style="font-size:0.74rem; color:#64748b;">Only items from unsettled bills can be removed with Admin approval.</div>
                            </div>
                            <button type="button" id="rbReprintBtn" onclick="reprintUpdatedBill()" style="display:none; padding:5px 12px; background:#2563eb; color:#fff; border:none; border-radius:6px; font-size:0.75rem; font-weight:700; cursor:pointer;">Re-print Updated Receipt</button>
                        </div>
                        <div id="rbFeedback" style="display:none; margin:10px 14px 0; padding:8px 12px; border-radius:6px; font-size:0.8rem; font-weight:600;"></div>
                        <div id="rbItemsContainer" style="overflow-y:auto; flex:1; padding:10px 14px;">
                            <div style="padding:36px 10px; text-align:center; color:#94a3b8; font-size:0.85rem;">No bill selected.</div>
                        </div>
                        <div id="rbDetailFooter" style="display:none; padding:10px 14px; background:#f8fafc; border-top:1px solid #e2e8f0; justify-content:space-between; align-items:center;">
                            <span style="font-size:0.8rem; font-weight:700; color:#475569;">UPDATED BILL TOTAL:</span>
                            <span id="rbCurrentTotal" style="font-size:1.05rem; font-weight:800; color:#0f766e;">Rs. 0.00</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Admin Approval Confirmation Sub-Modal -->
    <div id="adminApproveModal" style="display:none; position:fixed; inset:0; z-index:2100; background:rgba(15,23,42,0.7); align-items:center; justify-content:center; padding:16px;">
        <div style="background:#fff; border-radius:10px; width:100%; max-width:440px; overflow:hidden; box-shadow:0 20px 40px rgba(0,0,0,0.35);">
            <div style="background:#dc2626; color:#fff; padding:12px 18px; display:flex; justify-content:space-between; align-items:center;">
                <h4 style="margin:0; font-size:0.95rem; font-weight:700;">Admin Approval Required</h4>
                <button type="button" onclick="closeAdminApproveModal()" style="background:none; border:none; color:#fff; font-size:1.4rem; cursor:pointer; line-height:1;">&times;</button>
            </div>
            <form id="adminApproveForm" onsubmit="submitItemRemoval(event)" style="padding:16px 18px;">
                <input type="hidden" id="aaPharmacyDataId">
                <div style="background:#fef2f2; border:1px solid #fecaca; border-radius:6px; padding:10px 12px; margin-bottom:12px; font-size:0.82rem; color:#991b1b;">
                    <div><strong>Removing:</strong> <span id="aaItemName">-</span></div>
                    <div style="margin-top:3px;"><strong>Stock Impact:</strong> <span id="aaStockImpact">-</span></div>
                    <div style="margin-top:3px;"><strong>Bill Change:</strong> <span id="aaBillChange">-</span></div>
                </div>

                <label style="display:block; font-size:0.75rem; font-weight:700; color:#475569; margin-bottom:4px;">Reason for Removal <span style="color:#dc2626;">*</span></label>
                <select id="aaReasonPreset" onchange="toggleCustomReason()" style="width:100%; padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:0.83rem; margin-bottom:8px;">
                    <option value="Patient declined item">Patient declined item</option>
                    <option value="Price too high">Price too high</option>
                    <option value="Patient already has medicine">Patient already has medicine</option>
                    <option value="Wrong medicine billed">Wrong medicine billed</option>
                    <option value="Doctor changed prescription">Doctor changed prescription</option>
                    <option value="Other">Other (specify below)</option>
                </select>
                <input type="text" id="aaReasonCustom" placeholder="Optional note / custom reason..." style="width:100%; padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:0.83rem; margin-bottom:12px;">

                <div style="border-top:1px solid #e2e8f0; padding-top:10px; margin-bottom:12px;">
                    <div style="font-size:0.74rem; font-weight:700; color:#1e293b; margin-bottom:8px; text-transform:uppercase;">Admin Authorization</div>
                    <label style="display:block; font-size:0.73rem; font-weight:600; color:#475569; margin-bottom:3px;">Admin User Code / Name <span style="color:#dc2626;">*</span></label>
                    <input type="text" id="aaAdminUser" required autocomplete="off" placeholder="e.g. HM" style="width:100%; padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:0.85rem; margin-bottom:8px;">
                    <label style="display:block; font-size:0.73rem; font-weight:600; color:#475569; margin-bottom:3px;">Admin Password <span style="color:#dc2626;">*</span></label>
                    <input type="password" id="aaAdminPass" required autocomplete="new-password" placeholder="Enter admin password" style="width:100%; padding:7px 10px; border:1px solid #cbd5e1; border-radius:6px; font-size:0.85rem;">
                </div>

                <div id="aaError" style="display:none; background:#fee2e2; color:#991b1b; padding:7px 10px; border-radius:6px; font-size:0.78rem; font-weight:600; margin-bottom:10px;"></div>

                <div style="display:flex; justify-content:flex-end; gap:8px;">
                    <button type="button" onclick="closeAdminApproveModal()" style="padding:8px 14px; background:#e2e8f0; color:#334155; border:none; border-radius:6px; font-size:0.82rem; font-weight:600; cursor:pointer;">Cancel</button>
                    <button type="submit" id="aaSubmitBtn" style="padding:8px 16px; background:#dc2626; color:#fff; border:none; border-radius:6px; font-size:0.82rem; font-weight:700; cursor:pointer;">Approve &amp; Remove Item</button>
                </div>
            </form>
        </div>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/select2/4.0.13/js/select2.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/popper.js/1.16.0/umd/popper.min.js"></script>
<script src="https://maxcdn.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
<script src="./src/js/html2pdf.bundle.min.js"></script>

<?php
// MySQL database connection parameters
include './connection.php';

// SQL query to fetch the last ID from pharmacy_session table
$sql = "SELECT id FROM pharmacy_session ORDER BY id DESC LIMIT 1";

$result = $conn->query($sql);

if ($result && $result->num_rows > 0) {
    // Output data of each row
    while($row = $result->fetch_assoc()) {
        $billNo = $row["id"]+1;
    }
} else {
    $billNo = 1;
}
$conn->close();
?>


    <script>

function logSelectedValue() {
    const selectElement = document.getElementById('serial');
    const selectedValue = selectElement.value;
    console.log('Selected Serial Number:', selectedValue);
    enableSelectMenu(selectedValue);
}

function hasSelectedSerial() {
    const serialElem = document.getElementById('serial');
    if (!serialElem) return false;
    const val = (serialElem.value || '').trim();
    return val !== '' && val !== 'Serial Number';
}

function enableSelectMenu(selectedValue) {
    if (selectedValue == 'Serial Number') {
        location.reload();
        return;
    }
    const isSelected = hasSelectedSerial();
    const selects = document.querySelectorAll('#pharmacyTable tbody select[name^="mediName_"]');
    selects.forEach(selectElem => {
        selectElem.disabled = !isSelected;
        if (selectElem.choices) {
            try {
                if (isSelected && typeof selectElem.choices.enable === 'function') {
                    selectElem.choices.enable();
                } else if (!isSelected && typeof selectElem.choices.disable === 'function') {
                    selectElem.choices.disable();
                }
            } catch(e) {}
        }
    });
}
       
        
async function modalFilter() {
    const modalDateInput = document.getElementById('modalDate');
    if (!modalDateInput.value) {
        const todayStr = new Date().toISOString().split('T')[0];
        modalDateInput.value = todayStr;
    }
    const modalDate = modalDateInput.value;
    const tableBody = document.querySelector('#modeltable tbody');
    if (tableBody) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="5" style="text-align: center; padding: 32px; color: #0f766e; font-weight: 600;">
                    <div style="display: inline-flex; align-items: center; gap: 10px;">
                        <svg class="animate-spin" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="animation: spin 1s linear infinite;">
                            <circle opacity="0.25" cx="12" cy="12" r="10" stroke="currentColor"></circle>
                            <path opacity="0.75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span>Loading pharmacy report data...</span>
                    </div>
                </td>
            </tr>
        `;
    }
    try {
        const url1 = modalDate ? `./api/pharmacy/fetch.php?date=${encodeURIComponent(modalDate)}` : './api/pharmacy/fetch.php';
        const response1 = await fetch(url1);
        if (!response1.ok) {
            throw new Error('Network response was not ok ' + response1.statusText);
        }
        const filteredData = await response1.json();

        // Group items by serial number
        const parentArray = {};
        let grandTotal = 0;
        let totalItemsCount = filteredData.length;

        filteredData.forEach(item => {
            const serialKey = item.serial || 'N/A';
            if (!parentArray[serialKey]) {
                parentArray[serialKey] = [];
            }

            const total = parseFloat(item.dprice || 0);
            grandTotal += total;

            parentArray[serialKey].push({
                itemCode: item.itemCode,
                qty: item.qty,
                total: total.toFixed(2),
                serial: serialKey,
                status: item.status || 'SALE PRINT'
            });
        });

        // Update KPI Cards
        const totalVisitsCount = Object.keys(parentArray).length;
        document.getElementById('kpiTotalVisits').textContent = totalVisitsCount.toLocaleString();
        document.getElementById('kpiTotalItems').textContent = totalItemsCount.toLocaleString();
        document.getElementById('kpiGrandTotal').textContent = 'LKR ' + grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

        // Get the table body element
        const tableBody = document.querySelector('#modeltable tbody');
        tableBody.innerHTML = ''; // Clear existing table rows

        if (totalVisitsCount === 0) {
            tableBody.innerHTML = `<tr><td colspan="5" style="text-align: center; padding: 24px; color: #64748b; font-weight: 500;">No pharmacy dispensing records found for ${modalDate}.</td></tr>`;
            document.getElementById('grandTotal').textContent = 'LKR 0.00';
            return;
        }

        // Populate the table with structured grouped data
        Object.keys(parentArray).forEach((serial, groupIdx) => {
            let serialTotal = 0;
            const items = parentArray[serial];

            items.forEach((item, index) => {
                const row = document.createElement('tr');
                row.style.borderBottom = '1px solid #e2e8f0';
                if (groupIdx % 2 === 1) {
                    row.style.backgroundColor = '#fafafa';
                }

                // Serial cell (spans items + subtotal row)
                if (index === 0) {
                    const serialCell = document.createElement('td');
                    serialCell.rowSpan = items.length + 1;
                    serialCell.style.padding = '10px 12px';
                    serialCell.style.border = '1px solid #cbd5e1';
                    serialCell.style.fontWeight = '700';
                    serialCell.style.color = '#0f766e';
                    serialCell.style.verticalAlign = 'top';
                    serialCell.style.backgroundColor = '#f0fdf4';
                    serialCell.innerHTML = `<div style="font-size: 0.9rem;">#${serial}</div><div style="font-size: 0.72rem; color: #64748b; font-weight: 500; margin-top: 2px;">${items.length} Item(s)</div>`;
                    row.appendChild(serialCell);
                }

                // Status Badge
                let status = item.status;
                if (item.status === 'QUOTATION & PAYMENT') {
                    status = 'SALE PRINT';
                }
                
                let badgeBg = '#0284c7'; // default blue
                if (status === 'PAYMENT') badgeBg = '#16a34a'; // green
                else if (status === 'QUOTATION') badgeBg = '#ea580c'; // orange

                const statusCell = document.createElement('td');
                statusCell.style.padding = '8px 12px';
                statusCell.style.border = '1px solid #e2e8f0';
                statusCell.style.textAlign = 'center';
                statusCell.innerHTML = `<span style="background-color: ${badgeBg}; color: white; padding: 3px 8px; border-radius: 4px; font-size: 0.72rem; font-weight: 700; letter-spacing: 0.3px; display: inline-block;">${status}</span>`;
                row.appendChild(statusCell);

                // Item Name
                const itemCodeCell = document.createElement('td');
                itemCodeCell.style.padding = '8px 12px';
                itemCodeCell.style.border = '1px solid #e2e8f0';
                itemCodeCell.style.textAlign = 'left';
                itemCodeCell.style.fontWeight = '500';
                itemCodeCell.style.color = '#1e293b';
                itemCodeCell.textContent = item.itemCode;
                row.appendChild(itemCodeCell);

                // Qty
                const qtyCell = document.createElement('td');
                qtyCell.style.padding = '8px 12px';
                qtyCell.style.border = '1px solid #e2e8f0';
                qtyCell.style.textAlign = 'center';
                qtyCell.style.fontWeight = '600';
                qtyCell.style.color = '#334155';
                qtyCell.textContent = item.qty;
                row.appendChild(qtyCell);

                // Total
                const totalCell = document.createElement('td');
                totalCell.style.padding = '8px 12px';
                totalCell.style.border = '1px solid #e2e8f0';
                totalCell.style.textAlign = 'right';
                totalCell.style.fontWeight = '600';
                totalCell.style.color = '#0f172a';
                totalCell.textContent = parseFloat(item.total).toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
                row.appendChild(totalCell);

                tableBody.appendChild(row);
                serialTotal += parseFloat(item.total);
            });

            // Subtotal row for this Serial Number
            const subtotalRow = document.createElement('tr');
            subtotalRow.style.backgroundColor = '#f1f5f9';
            subtotalRow.style.fontWeight = '700';
            subtotalRow.style.borderBottom = '2px solid #cbd5e1';

            const subtotalLabelCell = document.createElement('td');
            subtotalLabelCell.colSpan = 3;
            subtotalLabelCell.style.padding = '6px 12px';
            subtotalLabelCell.style.textAlign = 'right';
            subtotalLabelCell.style.fontSize = '0.78rem';
            subtotalLabelCell.style.color = '#475569';
            subtotalLabelCell.style.border = '1px solid #cbd5e1';
            subtotalLabelCell.textContent = `SUBTOTAL FOR SERIAL #${serial}:`;

            const subtotalValueCell = document.createElement('td');
            subtotalValueCell.style.padding = '6px 12px';
            subtotalValueCell.style.textAlign = 'right';
            subtotalValueCell.style.fontSize = '0.85rem';
            subtotalValueCell.style.color = '#0f766e';
            subtotalValueCell.style.border = '1px solid #cbd5e1';
            subtotalValueCell.textContent = 'LKR ' + serialTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });

            subtotalRow.appendChild(subtotalLabelCell);
            subtotalRow.appendChild(subtotalValueCell);

            tableBody.appendChild(subtotalRow);
        });

        // Update the grand total in the table footer
        document.getElementById('grandTotal').textContent = 'LKR ' + grandTotal.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    } catch (error) {
        console.error('There was a problem with the fetch operation:', error);
    }
}

function printPharmacyReport() {
    const modalDate = document.getElementById('modalDate').value || new Date().toISOString().split('T')[0];
    const printArea = document.getElementById('printArea').innerHTML;
    const kpiVisits = document.getElementById('kpiTotalVisits').textContent;
    const kpiItems = document.getElementById('kpiTotalItems').textContent;
    const kpiGrandTotal = document.getElementById('kpiGrandTotal').textContent;

    const printWin = window.open('', '_blank', 'width=900,height=800');
    printWin.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Pharmacy Report - ${modalDate}</title>
            <style>
                @page { size: A4 portrait; margin: 12mm; }
                body { font-family: 'Segoe UI', Arial, sans-serif; font-size: 12px; color: #1e293b; margin: 0; padding: 12px; }
                .report-header { display: flex; justify-content: space-between; align-items: flex-end; border-bottom: 2px solid #0f766e; padding-bottom: 10px; margin-bottom: 14px; }
                .report-header h2 { margin: 0; font-size: 18px; color: #0f766e; }
                .report-header p { margin: 2px 0 0 0; color: #64748b; font-size: 11px; }
                .summary-bar { display: flex; gap: 15px; margin-bottom: 16px; background: #f8fafc; padding: 10px 14px; border: 1px solid #e2e8f0; border-radius: 6px; }
                .summary-box { flex: 1; }
                .summary-box .title { font-size: 10px; font-weight: bold; color: #64748b; text-transform: uppercase; }
                .summary-box .value { font-size: 14px; font-weight: bold; color: #0f172a; margin-top: 2px; }
                table { width: 100%; border-collapse: collapse; margin-top: 10px; font-size: 11px; page-break-inside: auto; }
                tr { page-break-inside: avoid; page-break-after: auto; }
                thead { display: table-header-group; }
                th { background-color: #0f766e !important; color: white !important; font-weight: bold; padding: 8px; text-transform: uppercase; border: 1px solid #0f766e; }
                td { padding: 6px 8px; border: 1px solid #cbd5e1; }
                .badge { padding: 2px 6px; border-radius: 3px; font-size: 10px; font-weight: bold; color: white; display: inline-block; }
                tfoot tr td { background-color: #f1f5f9; font-weight: bold; font-size: 12px; }
                @media print {
                    body { padding: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="summary-bar">
                <div class="summary-box">
                    <div class="title">Total Visits / Serials</div>
                    <div class="value">${kpiVisits}</div>
                </div>
                <div class="summary-box">
                    <div class="title">Total Items Dispensed</div>
                    <div class="value">${kpiItems}</div>
                </div>
                <div class="summary-box">
                    <div class="title">Grand Total Revenue</div>
                    <div class="value" style="color: #16a34a;">${kpiGrandTotal}</div>
                </div>
            </div>
            ${printArea}
            <script>
                window.onload = function() {
                    window.print();
                    setTimeout(function() { window.close(); }, 750);
                };
            <\/script>
        </body>
        </html>
    `);
    printWin.document.close();
}

function printPharmacyReport80mm() {
    const modalDate = document.getElementById('modalDate').value || new Date().toISOString().split('T')[0];
    const printArea = document.getElementById('printArea').innerHTML;
    const kpiVisits = document.getElementById('kpiTotalVisits').textContent;
    const kpiItems = document.getElementById('kpiTotalItems').textContent;
    const kpiGrandTotal = document.getElementById('kpiGrandTotal').textContent;

    const printWin = window.open('', '_blank', 'width=450,height=700');
    printWin.document.write(`
        <!DOCTYPE html>
        <html>
        <head>
            <title>Pharmacy Report 80mm - ${modalDate}</title>
            <style>
                @page { size: 80mm auto; margin: 2mm; }
                body {
                    font-family: 'Courier New', Courier, monospace, sans-serif;
                    font-size: 11px;
                    line-height: 1.3;
                    color: #000;
                    background: #fff;
                    width: 74mm;
                    margin: 0 auto;
                    padding: 2mm;
                }
                .text-center { text-align: center; }
                .text-right { text-align: right; }
                .text-left { text-align: left; }
                .bold { font-weight: bold; }
                .dashed-line { border-bottom: 1px dashed #000; margin: 6px 0; }
                .double-line { border-bottom: 3px double #000; margin: 6px 0; }
                .summary-table { width: 100%; border-collapse: collapse; margin-bottom: 6px; }
                .summary-table td { padding: 2px 0; font-size: 11px; }
                table { width: 100%; border-collapse: collapse; margin-top: 4px; font-size: 10px; }
                th, td { padding: 3px 2px; border: none; }
                th { border-bottom: 1px solid #000; text-align: left; font-size: 10px; text-transform: uppercase; }
                tr { page-break-inside: avoid; }
                .badge { font-size: 9px; font-weight: bold; text-transform: uppercase; }
                @media print {
                    body { width: 74mm; margin: 0; padding: 0; }
                    .no-print { display: none; }
                }
            </style>
        </head>
        <body>
            <div class="text-center">
                <div style="font-size: 14px; font-weight: bold;">JEEWAKA MEDICAL CENTRE</div>
                <div style="font-size: 11px; font-weight: bold; margin-top: 2px;">PHARMACY DISPENSING REPORT</div>
                <div style="font-size: 10px; margin-top: 2px;">Date: ${modalDate}</div>
            </div>
            
            <div class="dashed-line"></div>

            <table class="summary-table">
                <tr><td>Total Visits/Serials:</td><td class="text-right bold">${kpiVisits}</td></tr>
                <tr><td>Total Items Dispensed:</td><td class="text-right bold">${kpiItems}</td></tr>
                <tr><td>Grand Total:</td><td class="text-right bold" style="font-size: 12px;">${kpiGrandTotal}</td></tr>
            </table>

            <div class="double-line"></div>

            <div>${printArea}</div>

            <div class="dashed-line"></div>
            <div class="text-center" style="font-size: 9px; margin-top: 6px;">*** END OF REPORT ***</div>

            <script>
                window.onload = function() {
                    window.print();
                    setTimeout(function() { window.close(); }, 750);
                };
            <\/script>
        </body>
        </html>
    `);
    printWin.document.close();
}

async function downloadPharmacyReportPDF() {
    const downloadBtn = document.getElementById('btnDownloadPdf');
    const originalBtnHtml = downloadBtn ? downloadBtn.innerHTML : '';

    // Validate table data before downloading
    const tableBody = document.querySelector('#modeltable tbody');
    if (!tableBody || !tableBody.rows || tableBody.rows.length === 0 || tableBody.rows[0].cells.length <= 1) {
        alert('No pharmacy dispensing records found to download. Please select a date and filter first.');
        return;
    }

    const modalDate = document.getElementById('modalDate').value || new Date().toISOString().split('T')[0];
    const kpiVisits = document.getElementById('kpiTotalVisits').textContent;
    const kpiItems = document.getElementById('kpiTotalItems').textContent;
    const kpiGrandTotal = document.getElementById('kpiGrandTotal').textContent;
    const printAreaContent = document.getElementById('printArea').innerHTML;

    // Show temporary downloading feedback
    if (downloadBtn) {
        downloadBtn.disabled = true;
        downloadBtn.style.opacity = '0.75';
        downloadBtn.innerHTML = `
            <svg class="animate-spin" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" style="animation: spin 1s linear infinite;">
                <circle opacity="0.25" cx="12" cy="12" r="10" stroke="currentColor"></circle>
                <path opacity="0.75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
            </svg>
            <span>DOWNLOADING...</span>
        `;
    }

    // Build standalone clean container for the PDF
    const pdfContainer = document.createElement('div');
    pdfContainer.style.padding = '16px';
    pdfContainer.style.background = '#ffffff';
    pdfContainer.style.fontFamily = "'Segoe UI', Arial, sans-serif";
    pdfContainer.style.color = '#1e293b';
    pdfContainer.style.fontSize = '12px';

    pdfContainer.innerHTML = `
        <div style="display: flex; gap: 12px; margin-bottom: 16px; background: #f8fafc; padding: 10px 14px; border: 1px solid #e2e8f0; border-radius: 6px;">
            <div style="flex: 1; border-left: 3px solid #0d9488; padding-left: 8px;">
                <div style="font-size: 10px; font-weight: bold; color: #64748b; text-transform: uppercase;">Total Visits / Serials</div>
                <div style="font-size: 15px; font-weight: bold; color: #0f172a; margin-top: 2px;">${kpiVisits}</div>
            </div>
            <div style="flex: 1; border-left: 3px solid #3b82f6; padding-left: 8px;">
                <div style="font-size: 10px; font-weight: bold; color: #64748b; text-transform: uppercase;">Total Items Dispensed</div>
                <div style="font-size: 15px; font-weight: bold; color: #0f172a; margin-top: 2px;">${kpiItems}</div>
            </div>
            <div style="flex: 1; border-left: 3px solid #16a34a; padding-left: 8px;">
                <div style="font-size: 10px; font-weight: bold; color: #64748b; text-transform: uppercase;">Grand Total Revenue</div>
                <div style="font-size: 15px; font-weight: bold; color: #16a34a; margin-top: 2px;">${kpiGrandTotal}</div>
            </div>
        </div>
        ${printAreaContent}
    `;

    const opt = {
        margin: [10, 10, 10, 10],
        filename: `Pharmacy_Dispensing_Report_${modalDate}.pdf`,
        image: { type: 'jpeg', quality: 0.98 },
        html2canvas: { scale: 2, useCORS: true, logging: false },
        jsPDF: { unit: 'mm', format: 'a4', orientation: 'portrait' },
        pagebreak: { mode: ['avoid-all', 'css', 'legacy'] }
    };

    try {
        if (typeof html2pdf !== 'function') {
            throw new Error('PDF generator library (html2pdf) is not loaded.');
        }
        const worker = html2pdf().set(opt).from(pdfContainer).toPdf();
        const doc = await worker.get('pdf');
        doc.save(`Pharmacy_Dispensing_Report_${modalDate}.pdf`);
    } catch (err) {
        console.error('PDF download error:', err);
        alert('Failed to generate PDF: ' + err.message);
    } finally {
        if (downloadBtn) {
            downloadBtn.disabled = false;
            downloadBtn.style.opacity = '1';
            downloadBtn.innerHTML = originalBtnHtml;
        }
    }
}

function printModel() {
    downloadPharmacyReportPDF();
}



function save(status) {
    // Array to hold general data from all rows
    const generalDataArray = [];
    //console.log('status',status)

    // Array to hold medication data from all rows
    const medicationDataArray = [];

    // Array to hold both general data and medication data
    const collectedData = [];

    // New array to hold status, name, and rowQty
    const updateData = [];

    // Collecting data from the initial row
    const serial = document.getElementById('serial').value;
    const name = document.getElementById('name').value;
    const age = document.getElementById('age').value;
    const nurseCode ='<?php  echo $nurseCode?>';
   // console.log('nurseCode',nurseCode);
    // Creating an object for the general data of the initial row
    const generalDataInitial = {
        serial: serial,
        name: name,
        age: age,
        status : status,
        nurseCode : nurseCode,

    };

    // Pushing initial row general data to the generalDataArray
    generalDataArray.push(generalDataInitial);

    // Collecting data from active table rows
    const tableRows = document.querySelectorAll('#pharmacyTable tbody tr');
    tableRows.forEach(row => {
        const selectElem = row.querySelector('select[name^="mediName_"]');
        if (!selectElem) return;

        const medId = parseInt(selectElem.value, 10);
        if (!medId) {
            return; // Skip empty / unselected rows
        }
        const selectedMed = medicinesById[String(medId)] || null;
        const mediName = selectedMed ? `${selectedMed.mediName} - ${selectedMed.name}` : selectElem.options[selectElem.selectedIndex]?.text || '';

        const morning = row.querySelector('input[name^="morning_"]')?.value || 0;
        const noon = row.querySelector('input[name^="noon_"]')?.value || 0;
        const evening = row.querySelector('input[name^="evening_"]')?.value || 0;
        const night = row.querySelector('input[name^="night_"]')?.value || 0;
        const days = row.querySelector('input[name^="days_"]')?.value || 0;
        const qty = row.querySelector('input[name^="qty_"]')?.value || 0;
        const cost = row.querySelector('input[name^="cost_"]')?.value || 0;
        const add = row.querySelector('input[name^="add_"]')?.value || 0;
        const discount = row.querySelector('input[name^="dis_"]')?.value || 0;
        const dp = row.querySelector('input[name^="dp_"]')?.value || 0;
        let rowQty = row.querySelector('input[name^="rowQty_"]')?.value || 0;

        let dPrice = dp;
        if (status === 'QUOTATION') {
            rowQty = parseFloat(rowQty) + parseFloat(qty);
        }

        const medicationData = {
            medicine_id: medId,
            brand_id: selectedMed ? (parseInt(selectedMed.brand_id, 10) || 0) : 0,
            name: mediName,
            morning: morning,
            noon: noon,
            evening: evening,
            night: night,
            days: days,
            qty: qty,
            cost: cost,
            discount: discount,
            dPrice: dPrice,
            additionalNotes: add
        };

        medicationDataArray.push(medicationData);

        const [genericName, companyName] = mediName.split(" - ");
        if (rowQty <= 0) {
            rowQty = 0;
        }
        updateData.push({
            status: status,
            genericName: genericName,
            companyName: companyName,
            rowQty: rowQty
        });
    });

    // Pushing general data array and medication data array into collectedData array
    collectedData.push(generalDataArray);
    collectedData.push(medicationDataArray);

    // Logging the collected data to the console
    //console.log("updateData Data:", updateData);

    const sendingData = {
        generalData: generalDataArray,
        medicationData: medicationDataArray
    };

    // Sending collected data to server via AJAX

    


    // Sending collected data to server via AJAX
    if (!serial || serial === 'Serial Number' || serial.trim() === '') {
        alert('PLEASE SELECT A SERIAL NUMBER');
        return;
    }

    if (medicationDataArray.length === 0) {
        alert('CANNOT SAVE: NO VALID MEDICATIONS ENTERED.');
        return;
    }

    const xhr = new XMLHttpRequest();
    xhr.open('POST', './api/pharmacy/send.php');
    xhr.setRequestHeader('Content-Type', 'application/json');
    xhr.onload = function() {
        if (xhr.status === 200) {
            const response = JSON.parse(xhr.responseText);
            if (response.success) {
                alert('Saved successfully');
                location.reload();
            } else {
                alert('Error saving data: ' + response.message);
            }
        } else {
            alert('Error saving data: ' + xhr.statusText);
        }
    };
    xhr.send(JSON.stringify(sendingData));
}




    function printReceipt() {
      let billNo = document.getElementById('serial').value;
      if (!billNo || billNo === 'Serial Number' || billNo.trim() === '') {
          alert('PLEASE SELECT A SERIAL NUMBER FIRST');
          return;
      }

      // Get table data
      const tableRows = document.querySelectorAll('#pharmacyTable tbody tr');

      // Construct the content of the receipt including the table
      let tableRowsContent = '';
      let validItemCount = 0;

      tableRows.forEach(row => {
        const selectElem = row.querySelector('select[name^="mediName_"]');
        if (!selectElem) return;
        const itemVal = (selectElem.value || '').trim();
        const medId = parseInt(itemVal, 10);
        if (!medId) {
          return;
        }

        const qty = parseFloat(row.querySelector('input[name^="qty_"]')?.value || 0);
        if (qty <= 0) {
          return;
        }

        validItemCount++;
        const selectedMed = medicinesById[String(medId)] || null;
        const name = selectedMed ? selectedMed.name : (selectElem.options[selectElem.selectedIndex]?.text || '');
        const uPrice = parseFloat(row.querySelector('input[name^="up_"]')?.value || 0).toFixed(2);
        let cost = parseFloat(row.querySelector('input[name^="cost_"]')?.value || 0).toFixed(2);

        tableRowsContent += `
          <tr>
            <td style="text-align:start; font-size:11px; padding:1px 2px;">${name}</td>
            <td style="text-align:center; font-size:11px; white-space:nowrap; padding:1px 2px;">@</td>
            <td style="text-align:start; font-size:11px; white-space:nowrap; padding:1px 2px;">${uPrice}</td>
            <td style="text-align:center; font-size:11px; white-space:nowrap; padding:1px 2px;">X</td>
            <td style="text-align:start; font-size:11px; white-space:nowrap; padding:1px 2px;">${qty}</td>
            <td style="text-align:end; font-size:11px; white-space:nowrap; padding:1px 0 1px 4px;">${cost}</td>
          </tr>
        `;
      });

      if (validItemCount === 0) {
          alert('CANNOT PRINT QUOTATION: PLEASE SELECT AT LEAST ONE MEDICINE WITH QUANTITY GREATER THAN ZERO.');
          return;
      }

      totalCost = parseFloat(document.getElementById('total').value || 0).toFixed(2);
      dpTotal = parseFloat(document.getElementById('dpTotal').value || 0).toFixed(2);
      const currentDate = new Date().toLocaleDateString(); // Get the current date
      const currentTime = new Date().toLocaleTimeString();

      // Construct the receipt content
      const receiptContent = `
  
      <h1><center>RECIEPT</center></h1>
      <label><center>Bill No :${billNo}</center></label>
      <div class="flex flex-wrap -mx-3 w-full">
        <div class="w-full px-3 text-center">
        <center>  <p>${currentDate} <strong>,</strong> ${currentTime}</p> </center>
        </div>
      </div>
      <table  >
      
        <tbody >
          ${tableRowsContent}
        </tbody>
        <tfoot>
          <tr>
          <td colspan="6" ><hr></td>
          </tr>
          <tr>
            <td style="font-size:18px; white-space:nowrap;" colspan="5" class="mt-2" >TOTAL:</td>
            <td style="text-align:end; font-size:18px; white-space:nowrap;" >${totalCost}</td>
          </tr>
          <tr>
            <td style="font-size:18px; white-space:nowrap;" colspan="5">DISCOUNTED TOTAL:</td>
            <td style="text-align:end; font-size:18px; white-space:nowrap;" >${dpTotal}</td>
          </tr>
        </tfoot>
      </table>
    `;
      // Create a hidden iframe
      const iframe = document.createElement('iframe');
      iframe.style.display = 'none';
      document.body.appendChild(iframe);

      // Write the receipt content to the iframe document
      const iframeDoc = iframe.contentWindow.document;
      iframeDoc.open();
      iframeDoc.write(`
        <html>
          <head>
            <title>Receipt</title>
            <style>
              body {
                font-family: Arial, sans-serif;
                font-size : 12px;
              }
              table {
                border-collapse: collapse;
                width: 100%;
                border:none;
                font-size : 12px;

              }
              th, td {
                text-align: left;
                font-size : 12px;

              }
              th {
                background-color: #f2f2f2;
                font-size : 12px;

              }
              tfoot td {
                font-weight: bold;
                font-size : 10px;
                margin-top: 4px;

              }
            </style>
          </head>
          <body>
              .
              <br><br>
              <br><br>
              <br><br>
            ${receiptContent}
            <hr>
            <center>    <p style="font-size: 5px ;"  >© 2024,made by Cryptech Solutions for a better web.<br>
                +94704973144 | +94775450990 | admin@mdlukavishka.online
                </p></center>
</body>
        </html>
      `);
      iframeDoc.close();

      // Print the content of the iframe
      iframe.contentWindow.print();

      // Remove the iframe after printing
      setTimeout(() => {
        document.body.removeChild(iframe);
      }, 1000); // Delay for 1 second to ensure printing is complete
     save('QUOTATION')
    }


    function printANDsave(){
      let billNo = document.getElementById('serial').value;
      if (!billNo || billNo === 'Serial Number' || billNo.trim() === '') {
          alert('PLEASE SELECT A SERIAL NUMBER FIRST');
          return;
      }

      // Get table data
      const tableRows = document.querySelectorAll('#pharmacyTable tbody tr');

      // Construct the content of the receipt including the table
      let tableRowsContent = '';
      let validItemCount = 0;

      tableRows.forEach(row => {
        const selectElem = row.querySelector('select[name^="mediName_"]');
        if (!selectElem) return;
        const itemVal = (selectElem.value || '').trim();
        const medId = parseInt(itemVal, 10);
        if (!medId) {
          return;
        }

        const qty = parseFloat(row.querySelector('input[name^="qty_"]')?.value || 0);
        if (qty <= 0) {
          return;
        }

        validItemCount++;
        const selectedMed = medicinesById[String(medId)] || null;
        const name = selectedMed ? selectedMed.name : (selectElem.options[selectElem.selectedIndex]?.text || '');
        const uPrice = parseFloat(row.querySelector('input[name^="up_"]')?.value || 0).toFixed(2);
        let cost = parseFloat(row.querySelector('input[name^="cost_"]')?.value || 0).toFixed(2);

        tableRowsContent += `
          <tr>
            <td style="text-align:start; font-size:15px;">${name}</td>
            <td style="text-align:start; font-size:15px;">@</td>
            <td style="text-align:start; font-size:15px;" >${uPrice}</td>
            <td style="text-align:center; font-size:15px;">X</td>
            <td style="text-align:start; font-size:15px;" >${qty}</td>
            <td style="text-align:end; font-size:15px;" >${cost}</td>
          </tr>
        `;
      });

      if (validItemCount === 0) {
          alert('CANNOT PRINT: PLEASE SELECT AT LEAST ONE MEDICINE WITH QUANTITY GREATER THAN ZERO.');
          return;
      }

      totalCost = parseFloat(document.getElementById('total').value || 0).toFixed(2);
      dpTotal = parseFloat(document.getElementById('dpTotal').value || 0).toFixed(2);
      const currentDate = new Date().toLocaleDateString(); // Get the current date
      const currentTime = new Date().toLocaleTimeString();


      // Construct the receipt content
      const receiptContent = `
      <br><br>
      <br><br>
      <br><br>
      <h1><center>RECIEPT</center></h1>
      <label><center>Bill No :${billNo}</center></label>
      <div class="flex flex-wrap -mx-3 w-full">
        <div class="w-full px-3 text-center">
        <center>  <p>${currentDate} <strong>,</strong> ${currentTime}</p> </center>
        </div>
      </div>
      <table   style="font-size : 15px">
      
        <tbody>
          ${tableRowsContent}
        </tbody>
        <tfoot>
         <tr>
          <td colspan="6" ><hr></td>
          </tr>
          <tr>
            <td style="font-size : 25px;" colspan="5" class="mt-2" >TOTAL:</td>
            <td style="text-align:end ; font-size : 25px;" >${totalCost}</td>
          </tr>
          <tr>
            <td style="font-size : 25px;" colspan="5">DISCOUNTED TOTAL:</td>
            <td  style="text-align:end; font-size : 25px;" >${dpTotal}</td>
          </tr>
        </tfoot>
      </table>
    `;
      // Create a hidden iframe
      const iframe = document.createElement('iframe');
      iframe.style.display = 'none';
      document.body.appendChild(iframe);

      // Write the receipt content to the iframe document
      const iframeDoc = iframe.contentWindow.document;
      iframeDoc.open();
      iframeDoc.write(`
        <html>
          <head>
            <title>Receipt</title>
            <style>
              body {
                margine-top: 30px,
                font-family: Arial, sans-serif;
                font-size : 12px;
              }
              table {
                border-collapse: collapse;
                width: 100%;
                border:none;
                font-size : 12px;

              }
              th, td {
                text-align: left;
                font-size : 12px;

              }
              th {
                background-color: #f2f2f2;
                font-size : 12px;

              }
              tfoot td {
                font-weight: bold;
                font-size : 12px;

              }
            </style>
          </head>
          <body>
           .
              <br><br>
              <br><br>
              <br><br>
            ${receiptContent}
            <hr>
            <center>    <p style="font-size: 5px ;"  >© 2024,made by Cryptech Solutions for a better web.<br>
                +94704973144 | +94775450990 | admin@mdlukavishka.online
                </p></center>
          </body>
        </html>
      `);
      iframeDoc.close();

      // Print the content of the iframe
      iframe.contentWindow.print();

      // Remove the iframe after printing
      setTimeout(() => {
        document.body.removeChild(iframe);
      }, 1000); // Delay for 1 second to ensure printing is complete
      save('QUOTATION & PAYMENT')
    }


    document.addEventListener("DOMContentLoaded", function() {
    let data; // Declare data variable outside of the fetch chain

    fetch('./api/pharmacy/fetch-patients.php')
        .then(response => response.json())
        .then(fetchedData => {
            data = fetchedData; // Assign fetchedData to the data variable
            // Log the fetched data to the console for verification
           // console.log("Fetched Data:", data);

            // Filter data for entries with jd value = null (active unpaid sessions)
            const filteredData = data.filter(item => item.jd === null);

            // Sort the filtered data array in descending order based on serial numbers
            filteredData.sort((a, b) => b.serial - a.serial);

            // Populate the <select> element with filtered data using Select2
            const $serialSelect = $('#serial');
            $serialSelect.empty().append('<option value="">Search for serial...</option>');
            filteredData.forEach(item => {
                const label = item.name ? `${item.serial} - ${item.name}` : `${item.serial}`;
                $serialSelect.append(new Option(label, item.serial, false, false));
            });

            $serialSelect.select2({
                placeholder: 'Search for serial...',
                allowClear: true,
                width: '100%'
            });

            $('#serial').on('change', function (e) {
                const selectedSerial = $(this).val();
                displayNameAge(selectedSerial);
                fetchMedicinesData();
                enableSelectMenu(selectedSerial);
            });

            $('#serial').on('select2:clear', function (e) {
                enableSelectMenu('');
            });
        })
        .catch(error => {
            alert('SOMTHING NOT OK. PLEASE CONTACT DEVELOPER', error);
        });

    const reloadButton = document.getElementById('clear');

    // Add a click event listener to the reload button
    reloadButton.addEventListener('click', function() {
        // Reload the page
        location.reload();
    });

    function displayNameAge(selectedSerial) {
        //console.log('Selected Serial:', selectedSerial);
        const selectedData = data.find(item => item.serial === selectedSerial);

        if (selectedData) {
            document.getElementById('name').value = (selectedData.name || '').toUpperCase();

            // Calculate age based on date of birth
            const dob = new Date(selectedData.dob);
            const today = new Date();
            let ageYears = today.getFullYear() - dob.getFullYear();
            let ageMonths = today.getMonth() - dob.getMonth();

            // If the birth month has not occurred yet in the current year, subtract one year from age
            if (ageMonths < 0 || (ageMonths === 0 && today.getDate() < dob.getDate())) {
                ageYears--;
                ageMonths += 12;
            }

            // Display age in "Y M" format
            document.getElementById('age').value = ageYears + 'Y ' + ageMonths + 'M';
        } else {
            document.getElementById('name').value = ''; // Clear the name input field if no match found
            document.getElementById('age').value = ''; // Clear the age input field if no match found
        }
    }
});



    let rowCounter = 0; // Counter for generating unique row IDs
    let medicinesData = null; // Variable to store fetched data
    let medicinesById = {}; // Lookup map keyed by medicine_id
    let medicinesDataPromise = null;

    function fetchMedicinesData() {
      if (medicinesData) {
        return Promise.resolve(medicinesData);
      }
      if (medicinesDataPromise) {
        return medicinesDataPromise;
      }
      medicinesDataPromise = fetch('./api/pharmacy/fetch-medicines.php')
        .then(response => {
          if (!response.ok) {
            throw new Error('Network response was not ok');
          }
          return response.json();
        })
        .then(data => {
          medicinesData = data;
          medicinesById = {};
          (data || []).forEach(item => {
            medicinesById[String(item.medicine_id)] = item;
          });
          // Populate any row selects that currently have no options
          const selects = document.querySelectorAll('#pharmacyTable tbody select[name^="mediName_"]');
          selects.forEach(sel => {
            if (!sel.choices && sel.id) {
              populateSelectWithMedicines(sel.id);
            }
          });
          return medicinesData;
        })
        .catch(error => {
          console.error('There was a problem with the fetch operation:', error);
          medicinesDataPromise = null;
        });
      return medicinesDataPromise;
    }

    async function addNewRow() {
        if (!hasSelectedSerial()) {
            alert('PLEASE SELECT A SERIAL NUMBER FIRST');
            return;
        }

        // Increment row counter to generate unique IDs
        rowCounter++;

        // Get the pharmacy table
        const pharmacyTable = document.getElementById('pharmacyTable').getElementsByTagName('tbody')[0];

        // Create a new row element
        const newRow = document.createElement('tr');

        // Set unique ID for the new row
        newRow.id = 'row_' + rowCounter;

        // Construct the HTML content for the new row
        newRow.innerHTML = `
            <td>
                <select class="form-select" name="mediName_${rowCounter}" id="mediName_${rowCounter}">
                    <option value="">SELECT</option>
                </select>
            </td>
            <td><input type="number" name="morning_${rowCounter}" id="morning_${rowCounter}" class="morning-meds-input" min="0"></td>
            <td><input type="number" name="noon_${rowCounter}" id="noon_${rowCounter}" class="noon-meds-input" min="0"></td>
            <td><input type="number" name="evening_${rowCounter}" id="evening_${rowCounter}" class="night-meds-input" min="0"></td>
            <td><input type="number" name="night_${rowCounter}" id="night_${rowCounter}" class="remark-input" min="0"></td>
            <td><input type="number" name="days_${rowCounter}" id="days_${rowCounter}" class="days-input" min="0"></td>
            <td>
              <input type="number" name="qty_${rowCounter}" id="qty_${rowCounter}" class="days-input" min="0">
              <input type="number" name="staticQty_${rowCounter}" id="staticQty_${rowCounter}" value="" hidden>
              <input type="number" name="rowQty_${rowCounter}" id="rowQty_${rowCounter}" value="" hidden>
              <input name="up_${rowCounter}" id="up_${rowCounter}" type="number" hidden>
            </td>
            <td><input name="add_${rowCounter}" id="add_${rowCounter}" type="number" min="0"></td>
            <td><input class="text-right" name="dis_${rowCounter}" id="dis_${rowCounter}" type="number" min="0"></td>
            <td><input class="text-right cost-input" name="cost_${rowCounter}" id="cost_${rowCounter}" type="number" readonly min="0"></td>
            <td><input class="text-right cost-input" name="dp_${rowCounter}" id="dp_${rowCounter}" type="number" readonly min="0"></td>
            <td>
                <button type="button" class="btn-row-delete" onclick="removeRow(this)" title="Delete Row">
                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5">
                        <polyline points="3 6 5 6 21 6"></polyline>
                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"></path>
                    </svg>
                </button>
            </td>
        `;

        // Append the new row to the pharmacy table
        pharmacyTable.appendChild(newRow);

        // Ensure medicinesData is loaded, then populate
        if (!medicinesData) {
            await fetchMedicinesData();
        }
        populateSelectWithMedicines(`mediName_${rowCounter}`);

        // Recalculate sum and cost for the new row (pass DOM row)
        captureInputValuesAndCalculateSum(newRow, null);
    }

    // Call the function to fetch the data
    


    // Define costInput outside of captureInputValuesAndCalculateSum
    let costInput;

    function captureInputValuesAndCalculateSum(row, fetchCost) {
      if (!row || !row.querySelectorAll) {
        console.error('Invalid row provided');
        //alert('SOMTHING NOT OK. PLEASE CONTACT DEVELOPER');
        return;
      }

      //console.log('row',row)

      const rowIndex = row.id.split('_')[1];

      // Function to calculate the sum of all input fields
      function calculateSum() {
        // Calculate sum for each row
        const morningValue = parseFloat(document.getElementById(`morning_${rowIndex}`).value) || 0;
        const noonValue = parseFloat(document.getElementById(`noon_${rowIndex}`).value) || 0;
        const eveningValue = parseFloat(document.getElementById(`evening_${rowIndex}`).value) || 0;
        const nightValue = parseFloat(document.getElementById(`night_${rowIndex}`).value) || 0;
        const daysValue = parseFloat(document.getElementById(`days_${rowIndex}`).value) || 0;
        const addValues = parseFloat(document.getElementById(`add_${rowIndex}`).value) || 0;
        const discount = parseFloat(document.getElementById(`dis_${rowIndex}`).value) || 0;

        


        //console.log('morningValue',morningValue);
        //console.log('discount',discount);

        let sum = morningValue + noonValue + eveningValue + nightValue;
        
        // Check if daysInput has a value
        if (daysValue > 0) {
          sum *= daysValue; // Multiply sum by daysValue
        }

        sum += addValues;

        const cost = sum * fetchCost;
        let dis = (cost/100)*discount;

        const dp = cost - dis;
        //console.log('dp', dp);
        document.getElementById(`cost_${rowIndex}`).value = cost.toFixed(2);
        document.getElementById(`qty_${rowIndex}`).value = sum;
        document.getElementById(`dp_${rowIndex}`).value = dp.toFixed(2);


        //reduce qt from stock
        staticQty = document.getElementById(`staticQty_${rowIndex}`).value;//get value of stock for selected medicine
        rowQty = document.getElementById(`rowQty_${rowIndex}`);
        updatedStock= staticQty-sum; // calculate updated qt(updatedQt = availableQt - issuedQt)
        rowQty.value= updatedStock; //set value of row qt for send it to data base
        if (updatedStock <= 0)
        {
          alert('Out of Stock');
          
        }
       // console.log('updatedStock',updatedStock)

         
        updateTotalCost();// Update total cost when individual rows change

      }

      // Function to update the cost value
      function updateCost() {
        const qtyValue = parseFloat(document.getElementById(`qty_${rowIndex}`).value) || 0;
        const addValues = parseFloat(document.getElementById(`add_${rowIndex}`).value) || 0;

        const cost = qtyValue * fetchCost;
        document.getElementById(`cost_${rowIndex}`).value = cost.toFixed(2);
        

        // Update total cost when individual rows change
        updateTotalCost();
      }
      
      // Attach event listeners to input fields
      const inputs = row.querySelectorAll('input[id^=morning_], input[id^=noon_], input[id^=evening_], input[id^=night_], input[id^=days_], input[id^=qty_],input[id^=add_],input[id^=dis_]');
      inputs.forEach(input => input.addEventListener('input', calculateSum));
      
      // Store the costInput
      costInput = document.querySelectorAll('input[id^=cost_]');
      dpinput = document.querySelectorAll('input[id^=dp_]');
    
    }


   


    // Function to remove a row or reset if it is the only remaining row
    function removeRow(button) {
        const row = button ? button.closest('tr') : null;
        if (!row) return;

        const tbody = document.querySelector('#pharmacyTable tbody');
        const allRows = tbody ? tbody.querySelectorAll('tr') : [];

        // If only one row remains, reset its values instead of leaving an empty table
        if (allRows.length <= 1) {
            resetRowInputs(row);
        } else {
            const select = row.querySelector('select');
            if (select && select.choices && typeof select.choices.destroy === 'function') {
                try { select.choices.destroy(); } catch(e) {}
            }
            row.remove();
        }

        // Recalculate totals immediately
        updateTotalCost();
    }

    function resetRowInputs(row) {
        if (!row) return;
        const inputs = row.querySelectorAll('input');
        inputs.forEach(input => {
            input.value = '';
        });
        const select = row.querySelector('select');
        if (select) {
            select.value = 'SELECT';
            if (select.choices) {
                try {
                    select.choices.setChoiceByValue('SELECT');
                } catch(e) {}
            }
        }
        updateTotalCost();
    }

    // Function to update total cost dynamically from active rows in table
    function updateTotalCost() {
      let totalCost = 0;
      let totaldp = 0;

      const activeRows = document.querySelectorAll('#pharmacyTable tbody tr');
      activeRows.forEach(row => {
          const costInput = row.querySelector('input[id^="cost_"]');
          const dpInput = row.querySelector('input[id^="dp_"]');
          if (costInput) {
              totalCost += parseFloat(costInput.value) || 0;
          }
          if (dpInput) {
              totaldp += parseFloat(dpInput.value) || 0;
          }
      });

      const totalCostInput = document.getElementById('total');
      if (totalCostInput) {
        totalCostInput.value = totalCost.toFixed(2);
      }

      const totaldpInput = document.getElementById('dpTotal');
      if (totaldpInput) {
        totaldpInput.value = totaldp.toFixed(2);
      }
    }


    // Function to populate the select element with fetched data and make it searchable
    function populateSelectWithMedicines(selectId) {
      // Get the select element by its ID
      const selectElement = document.getElementById(selectId);
      if (!selectElement) return;

      const number = selectId.match(/\d+/);

      // Ensure medicinesData is fetched before populating the select
      if (medicinesData) {
        // Destroy existing choices instance if any
        if (selectElement.choices && typeof selectElement.choices.destroy === 'function') {
          try { selectElement.choices.destroy(); } catch(e) {}
          selectElement.choices = null;
        }

        // Clear existing options except default placeholder
        selectElement.innerHTML = '<option value="">SELECT</option>';

        // Loop through each item in medicinesData and add it as an option
        medicinesData.forEach(item => {
          const option = document.createElement('option');
          option.value = String(item.medicine_id); // Exact medicine ID
          option.text = item.name + " - " + item.mediName; // Display text unchanged
          selectElement.appendChild(option); // Append the option to the select element
        });

        // Initialize Choices.js for the select element to make it searchable
        const choicesInstance = new Choices(selectElement, {
          searchEnabled: true,
          placeholder: true,
          placeholderValue: 'SELECT',
          itemSelectText: '',
          shouldSort: false,
          position: 'auto',
          classNames: {
              containerOuter: 'choices',
              listDropdown: 'choices__list',
              itemChoice: 'choices__item',
          }
        });
        selectElement.choices = choicesInstance;

        if (!hasSelectedSerial()) {
          selectElement.disabled = true;
          try { choicesInstance.disable(); } catch(e) {}
        }

        // When dropdown opens/closes, toggle class on the parent tr for rock-solid z-index stacking
        const parentRow = selectElement.closest('tr');
        selectElement.addEventListener('showDropdown', function() {
            if (parentRow) parentRow.classList.add('has-open-choices');
        });
        selectElement.addEventListener('hideDropdown', function() {
            if (parentRow) parentRow.classList.remove('has-open-choices');
        });

        // Add event listener to update cost input field when selection changes
        selectElement.addEventListener('change', function(event) {
        const selectedOptionValue = event.target.value;
        let selectedMedicine;
        if (selectedOptionValue) {
          selectedMedicine = medicinesById[String(selectedOptionValue).trim()] || null;

          // Now selectedMedicine is available here
          if (selectedMedicine) {
            if (number) {
              const costInput = document.getElementById(`cost_${number[0]}`);
              const upInput = document.getElementById(`up_${number[0]}`);
              const staticQtyInput = document.getElementById(`staticQty_${number[0]}`);
              if (costInput) costInput.value = parseFloat(selectedMedicine.cost || 0).toFixed(2);
              if (upInput) upInput.value = parseFloat(selectedMedicine.cost || 0).toFixed(2);
              if (staticQtyInput) staticQtyInput.value = selectedMedicine.qt;
              const selectedStockInput = document.getElementById('selectedStock');
              if (selectedStockInput) selectedStockInput.value = selectedMedicine.qt ?? 0;

              // Fetch the corresponding row element
              const row = document.getElementById(`row_${number[0]}`);
              if (row) {
                const fetchCost = selectedMedicine.cost;
                captureInputValuesAndCalculateSum(row, fetchCost);
              }
            }
          }
        } else {
          // Clear cost value if no option is selected
          const selectedStockInput = document.getElementById('selectedStock');
          if (selectedStockInput) selectedStockInput.value = '';
          if (number) {
            const costElem = document.getElementById(`cost_${number[0]}`);
            if (costElem) costElem.value = '';
          }
          updateTotalCost();
        }

        });
      }
    }

    // Call the function to fetch medicines and populate initial row
    fetchMedicinesData().then(() => {
        populateSelectWithMedicines('mediName_0');
        captureInputValuesAndCalculateSum(document.getElementById('row_0'), null);
    });


// Initialize an empty array to hold the data globally
let storedData = [];

function processQt(rowElement, comName, genericName, quantity) {
   
    // Check if row element exists
    if (rowElement) {
        // Push new data as a new object to the global array
        storedData.push({ comName, genericName, quantity });

        // Log stored data
        //console.log("Stored Data:", storedData);

        // Update stored data attribute if needed
        // rowElement.dataset.qtData = JSON.stringify(storedData);
    } else {
       // console.log("Row element does not exist.");
    }
}

document.addEventListener('DOMContentLoaded', function() {
    var inputField = document.getElementById('qty_0');
    inputField.addEventListener('input', function() {
       // console.log('User input:', inputField.value);
    });
});




    function logout() {
        // Perform AJAX request to logout.php
        var xhr = new XMLHttpRequest();
        xhr.open("GET", "./attributes/logout.php", true);
        xhr.onreadystatechange = function () {
            if (xhr.readyState == 4 && xhr.status == 200) {
                // Redirect to index.php after successful logout
                window.location.href = "./index.php";
            }
        };
        xhr.send();
    }
    $(document).ready(function() {
  $('#dropdownMenuButton').click(function() {
    $(this).parent().toggleClass('show');
  });
});

// Prevent mouse scroll from changing number input values
document.addEventListener('wheel', function(e) {
    if (document.activeElement.type === 'number') {
        document.activeElement.blur();
    }
});

// =========================================================================
// POST-BILLING ITEM REMOVAL (UNSETTLED BILLS ONLY + ADMIN APPROVAL)
// =========================================================================
let rbSearchTimer = null;
let rbCurrentBill = null;
let isRemovingBilledItem = false;

function openRemoveBilledModal() {
    document.getElementById('removeBilledModal').style.display = 'flex';
    loadUnsettledBills();
}

function closeRemoveBilledModal() {
    document.getElementById('removeBilledModal').style.display = 'none';
}

function debounceLoadUnsettledBills() {
    clearTimeout(rbSearchTimer);
    rbSearchTimer = setTimeout(loadUnsettledBills, 250);
}

async function loadUnsettledBills() {
    const date = document.getElementById('rbDate').value;
    const search = document.getElementById('rbSearch').value.trim();
    const listEl = document.getElementById('rbBillsList');
    listEl.innerHTML = '<div style="padding:20px; text-align:center; color:#64748b; font-size:0.82rem;">Loading unsettled bills...</div>';

    try {
        const params = new URLSearchParams({ date, search });
        const res = await fetch(`./api/pharmacy/fetch-billed.php?${params.toString()}`);
        const json = await res.json();
        if (!json.success) {
            listEl.innerHTML = `<div style="padding:18px; text-align:center; color:#dc2626; font-size:0.82rem;">${json.error || 'Failed to load bills.'}</div>`;
            return;
        }
        const bills = json.data || [];
        document.getElementById('rbBillCount').textContent = bills.length;
        if (bills.length === 0) {
            listEl.innerHTML = '<div style="padding:24px 12px; text-align:center; color:#94a3b8; font-size:0.82rem;">No unsettled billed prescriptions found for this date.</div>';
            return;
        }

        listEl.innerHTML = bills.map(b => {
            const isSel = rbCurrentBill && rbCurrentBill.header && rbCurrentBill.header.serial === b.serial;
            const bg = isSel ? '#fef3c7' : '#fff';
            const badgeColor = b.print_status_id === 2 ? '#ea580c' : (b.print_status_id === 1 ? '#16a34a' : '#0284c7');
            return `
                <div onclick="loadBilledDetail(${b.serial})" style="padding:10px 12px; border-bottom:1px solid #f1f5f9; cursor:pointer; background:${bg}; transition:background 0.15s;">
                    <div style="display:flex; justify-content:space-between; align-items:center;">
                        <span style="font-weight:700; color:#0f766e; font-size:0.88rem;">#${b.serial}</span>
                        <span style="background:${badgeColor}; color:#fff; font-size:0.65rem; font-weight:700; padding:2px 6px; border-radius:4px;">${b.print_status_label}</span>
                    </div>
                    <div style="font-size:0.8rem; font-weight:600; color:#1e293b; margin-top:2px;">${(b.patient_name || '').toUpperCase()}</div>
                    <div style="display:flex; justify-content:space-between; font-size:0.74rem; color:#64748b; margin-top:3px;">
                        <span>${b.item_count} item(s)${b.removed_count > 0 ? ` • <strong style="color:#dc2626;">${b.removed_count} removed</strong>` : ''}</span>
                        <span style="font-weight:700; color:#0f172a;">Rs. ${Number(b.current_total || 0).toFixed(2)}</span>
                    </div>
                </div>
            `;
        }).join('');
    } catch (err) {
        listEl.innerHTML = '<div style="padding:18px; text-align:center; color:#dc2626; font-size:0.82rem;">Network error loading bills.</div>';
    }
}

async function loadBilledDetail(serial) {
    const container = document.getElementById('rbItemsContainer');
    const feedback = document.getElementById('rbFeedback');
    feedback.style.display = 'none';
    container.innerHTML = '<div style="padding:30px; text-align:center; color:#64748b; font-size:0.82rem;">Loading bill items...</div>';

    try {
        const res = await fetch(`./api/pharmacy/fetch-billed.php?serial=${encodeURIComponent(serial)}`);
        const json = await res.json();
        if (!json.success) {
            rbCurrentBill = null;
            document.getElementById('rbReprintBtn').style.display = 'none';
            document.getElementById('rbDetailFooter').style.display = 'none';
            container.innerHTML = `<div style="padding:20px; text-align:center; color:#dc2626; font-size:0.84rem; font-weight:600;">${json.error || 'Could not load bill details.'}</div>`;
            if (json.cashier_settled) {
                loadUnsettledBills();
            }
            return;
        }

        rbCurrentBill = json;
        const h = json.header;
        document.getElementById('rbDetailTitle').textContent = `Serial #${h.serial} — ${(h.patient_name || '').toUpperCase()}`;
        document.getElementById('rbDetailSub').textContent = `${h.print_status_label} • Billed: ${h.created_at} • Nurse: ${h.pharmacy_nurse_code || '-'}`;
        document.getElementById('rbCurrentTotal').textContent = `Rs. ${Number(h.current_total || 0).toFixed(2)}`;
        document.getElementById('rbDetailFooter').style.display = 'flex';
        document.getElementById('rbReprintBtn').style.display = (json.items && json.items.length > 0) ? 'inline-block' : 'none';

        let html = '';
        if (!json.items || json.items.length === 0) {
            html += '<div style="padding:20px; text-align:center; color:#64748b; font-size:0.83rem;">All items have been removed from this bill.</div>';
        } else {
            html += `
                <table style="width:100%; border-collapse:collapse; font-size:0.8rem;">
                    <thead>
                        <tr style="background:#f8fafc; border-bottom:1px solid #cbd5e1; text-align:left; color:#475569;">
                            <th style="padding:6px 8px;">Medicine</th>
                            <th style="padding:6px 6px; text-align:center;">Qty</th>
                            <th style="padding:6px 6px; text-align:right;">Price</th>
                            <th style="padding:6px 6px; text-align:center;">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        ${json.items.map(it => `
                            <tr style="border-bottom:1px solid #f1f5f9;">
                                <td style="padding:8px; font-weight:600; color:#1e293b;">${it.display_name}</td>
                                <td style="padding:8px 6px; text-align:center;">${it.qty}</td>
                                <td style="padding:8px 6px; text-align:right; font-weight:700;">Rs. ${Number(it.line_total || 0).toFixed(2)}</td>
                                <td style="padding:8px 6px; text-align:center;">
                                    <button type="button" onclick='openAdminApproveModal(${JSON.stringify(it).replace(/'/g, "&#39;")})' style="background:#fee2e2; color:#dc2626; border:1px solid #fca5a5; padding:4px 10px; border-radius:5px; font-size:0.74rem; font-weight:700; cursor:pointer;">Remove</button>
                                </td>
                            </tr>
                        `).join('')}
                    </tbody>
                </table>
            `;
        }

        if (json.removed_items && json.removed_items.length > 0) {
            html += `
                <div style="margin-top:14px; border-top:1px dashed #cbd5e1; padding-top:10px;">
                    <div style="font-size:0.72rem; font-weight:700; color:#dc2626; text-transform:uppercase; margin-bottom:6px;">Previously Removed Items</div>
                    ${json.removed_items.map(r => `
                        <div style="font-size:0.74rem; color:#475569; background:#fef2f2; border:1px solid #fecaca; border-radius:5px; padding:6px 8px; margin-bottom:4px; display:flex; justify-content:space-between; gap:8px;">
                            <span><strong>${r.medicine_name}</strong> (Qty: ${r.qty_removed}) — ${r.reason}</span>
                            <span style="white-space:nowrap; color:#991b1b; font-weight:600;">-Rs. ${Number(r.removed_value || 0).toFixed(2)} (by ${r.approved_by})</span>
                        </div>
                    `).join('')}
                </div>
            `;
        }

        container.innerHTML = html;
        loadUnsettledBills();
    } catch (err) {
        container.innerHTML = '<div style="padding:20px; text-align:center; color:#dc2626; font-size:0.82rem;">Network error loading bill details.</div>';
    }
}

function openAdminApproveModal(item) {
    if (!rbCurrentBill || !rbCurrentBill.header) return;
    const h = rbCurrentBill.header;
    const currentTotal = Number(h.current_total || 0);
    const lineTotal = Number(item.line_total || 0);
    const newTotal = Math.max(0, currentTotal - lineTotal);

    document.getElementById('aaPharmacyDataId').value = item.id;
    document.getElementById('aaItemName').textContent = `${item.display_name} (Qty: ${item.qty})`;
    document.getElementById('aaStockImpact').textContent = (h.print_status_id === 2)
        ? 'Quotation only — stock will NOT be changed'
        : `+${item.qty} unit(s) will be restored to stock`;
    document.getElementById('aaBillChange').textContent = `Rs. ${currentTotal.toFixed(2)} → Rs. ${newTotal.toFixed(2)} (-Rs. ${lineTotal.toFixed(2)})`;
    document.getElementById('aaReasonPreset').value = 'Patient declined item';
    document.getElementById('aaReasonCustom').value = '';
    document.getElementById('aaAdminUser').value = '';
    document.getElementById('aaAdminPass').value = '';
    document.getElementById('aaError').style.display = 'none';
    document.getElementById('adminApproveModal').style.display = 'flex';
    setTimeout(() => document.getElementById('aaAdminUser').focus(), 50);
}

function closeAdminApproveModal() {
    document.getElementById('adminApproveModal').style.display = 'none';
}

function toggleCustomReason() {
    const customInput = document.getElementById('aaReasonCustom');
    if (document.getElementById('aaReasonPreset').value === 'Other') {
        customInput.required = true;
        customInput.focus();
    } else {
        customInput.required = false;
    }
}

async function submitItemRemoval(e) {
    e.preventDefault();
    if (isRemovingBilledItem) return;

    const preset = document.getElementById('aaReasonPreset').value;
    const custom = document.getElementById('aaReasonCustom').value.trim();
    const reason = (preset === 'Other') ? custom : (custom ? `${preset} - ${custom}` : preset);
    const errEl = document.getElementById('aaError');
    const btn = document.getElementById('aaSubmitBtn');

    if (!reason) {
        errEl.textContent = 'Please enter a reason for removal.';
        errEl.style.display = 'block';
        return;
    }

    isRemovingBilledItem = true;
    btn.disabled = true;
    btn.textContent = 'Approving...';
    errEl.style.display = 'none';

    try {
        const res = await fetch('./api/pharmacy/remove-item.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                pharmacy_data_id: parseInt(document.getElementById('aaPharmacyDataId').value, 10),
                reason: reason,
                admin_username: document.getElementById('aaAdminUser').value.trim(),
                admin_password: document.getElementById('aaAdminPass').value
            })
        });
        const json = await res.json();
        if (!json.success) {
            errEl.textContent = json.error || 'Failed to remove item.';
            errEl.style.display = 'block';
            if (json.cashier_settled) {
                setTimeout(() => {
                    closeAdminApproveModal();
                    loadUnsettledBills();
                }, 1200);
            }
            return;
        }

        closeAdminApproveModal();
        const fb = document.getElementById('rbFeedback');
        fb.style.display = 'block';
        fb.style.background = '#dcfce7';
        fb.style.color = '#166534';
        fb.style.border = '1px solid #86efac';
        fb.textContent = json.message;

        await loadBilledDetail(json.serial);
    } catch (err) {
        errEl.textContent = 'Network error while removing item.';
        errEl.style.display = 'block';
    } finally {
        isRemovingBilledItem = false;
        btn.disabled = false;
        btn.textContent = 'Approve & Remove Item';
    }
}

function reprintUpdatedBill() {
    if (!rbCurrentBill || !rbCurrentBill.header) return;
    const h = rbCurrentBill.header;
    const items = rbCurrentBill.items || [];
    const totalCost = items.reduce((sum, it) => sum + (parseFloat(it.cost || it.line_total) || 0), 0).toFixed(2);
    const dpTotal = Number(h.current_total || 0).toFixed(2);
    const currentDate = new Date().toLocaleDateString();
    const currentTime = new Date().toLocaleTimeString();

    const tableRowsContent = items.map(it => `
        <tr>
            <td style="text-align:start; font-size:15px;">${it.medicine_name}</td>
            <td style="text-align:start; font-size:15px;">@</td>
            <td style="text-align:start; font-size:15px;">${Number(it.unit_price || 0).toFixed(2)}</td>
            <td style="text-align:center; font-size:15px;">X</td>
            <td style="text-align:start; font-size:15px;">${it.qty}</td>
            <td style="text-align:end; font-size:15px;">${Number(it.cost || it.line_total || 0).toFixed(2)}</td>
        </tr>
    `).join('');

    const receiptContent = `
      <br><br>
      <br><br>
      <br><br>
      <h1><center>RECIEPT</center></h1>
      <label><center>Bill No :${h.serial}</center></label>
      <div class="flex flex-wrap -mx-3 w-full">
        <div class="w-full px-3 text-center">
        <center>  <p>${currentDate} <strong>,</strong> ${currentTime}</p> </center>
        </div>
      </div>
      <table   style="font-size : 15px">
      
        <tbody>
          ${tableRowsContent}
        </tbody>
        <tfoot>
         <tr>
          <td colspan="6" ><hr></td>
          </tr>
          <tr>
            <td style="font-size : 25px;" colspan="5" class="mt-2" >TOTAL:</td>
            <td style="text-align:end ; font-size : 25px;" >${totalCost}</td>
          </tr>
          <tr>
            <td style="font-size : 25px;" colspan="5">DISCOUNTED TOTAL:</td>
            <td  style="text-align:end; font-size : 25px;" >${dpTotal}</td>
          </tr>
        </tfoot>
      </table>
    `;

    const iframe = document.createElement('iframe');
    iframe.style.display = 'none';
    document.body.appendChild(iframe);
    const iframeDoc = iframe.contentWindow.document;
    iframeDoc.open();
    iframeDoc.write(`
        <html>
          <head>
            <title>Receipt</title>
            <style>
              body {
                margine-top: 30px,
                font-family: Arial, sans-serif;
                font-size : 12px;
              }
              table {
                border-collapse: collapse;
                width: 100%;
                border:none;
                font-size : 12px;
              }
              th, td {
                text-align: left;
                font-size : 12px;
              }
              th {
                background-color: #f2f2f2;
                font-size : 12px;
              }
              tfoot td {
                font-weight: bold;
                font-size : 12px;
              }
            </style>
          </head>
          <body>
           .
              <br><br>
              <br><br>
              <br><br>
            ${receiptContent}
            <hr>
            <center>    <p style="font-size: 5px ;"  >© 2024,made by Cryptech Solutions for a better web.<br>
                +94704973144 | +94775450990 | admin@mdlukavishka.online
                </p></center>
          </body>
        </html>
    `);
    iframeDoc.close();
    iframe.contentWindow.print();
    setTimeout(() => document.body.removeChild(iframe), 1000);
}

        </script>

</body>
</html>
