<?php
/**
 * Export data to CSV file
 * @param array $data Array of data to export
 * @param string $filename Name of the CSV file
 * @return void
 */
function exportToCSV($data, $filename) {
    if (empty($data)) {
        die("No data to export.");
    }
    
    // Set headers for CSV download
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="' . $filename . '"');
    
    // Create output stream
    $output = fopen('php://output', 'w');
    
    // Add UTF-8 BOM for Excel compatibility
    fputs($output, $bom = (chr(0xEF) . chr(0xBB) . chr(0xBF)));
    
    // Add headers
    fputcsv($output, array_keys($data[0]));
    
    // Add data rows
    foreach ($data as $row) {
        fputcsv($output, $row);
    }
    
    fclose($output);
    exit;
}

/**
 * Alternative function name if you prefer
 */
function export_data_to_csv($data, $filename) {
    exportToCSV($data, $filename);
}
?>