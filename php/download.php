<?php
$documents = [
    1 => 'barangay_certificate.pdf',
    2 => 'business_permit.pdf', 
    3 => 'indigency_certificate.pdf',
    4 => 'annual_report.pdf'
];

if (isset($_GET['id']) && isset($documents[$_GET['id']])) {
    $filename = $documents[$_GET['id']];
    $filepath = '../uploads/documents/' . $filename;
    
    if (file_exists($filepath)) {
        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        readfile($filepath);
        exit;
    } else {
        echo "File not found: " . $filepath;
    }
} else {
    echo "Invalid document ID";
}
?>