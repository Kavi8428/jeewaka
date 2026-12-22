<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pdf_data']) && isset($_POST['filename'])) {
    $filename = basename($_POST['filename']);
    // Ensure the filename ends with .pdf
    if (substr(strtolower($filename), -4) !== '.pdf') {
        $filename .= '.pdf';
    }
    
    $pdf_data = base64_decode($_POST['pdf_data']);
    
    header('Content-Type: application/pdf');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    header('Content-Length: ' . strlen($pdf_data));
    header('Cache-Control: private, max-age=0, must-revalidate');
    header('Pragma: public');
    
    echo $pdf_data;
    exit;
} else {
    header("HTTP/1.0 400 Bad Request");
    echo "Invalid request";
}
?>
