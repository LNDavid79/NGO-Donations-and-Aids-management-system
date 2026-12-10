<?php
session_start();
require_once '../includes/config.php';

// Check if user is logged in and is an admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit();
}

// Get filters from GET parameters
$filter_user = $_GET['user'] ?? '';
$filter_action = $_GET['action'] ?? '';
$filter_date_from = $_GET['date_from'] ?? '';
$filter_date_to = $_GET['date_to'] ?? '';

// Build query with filters
$where_conditions = [];
$params = [];

if (!empty($filter_user)) {
    $where_conditions[] = "u.name LIKE ?";
    $params[] = "%$filter_user%";
}

if (!empty($filter_action)) {
    $where_conditions[] = "al.action = ?";
    $params[] = $filter_action;
}

if (!empty($filter_date_from)) {
    $where_conditions[] = "DATE(al.created_at) >= ?";
    $params[] = $filter_date_from;
}

if (!empty($filter_date_to)) {
    $where_conditions[] = "DATE(al.created_at) <= ?";
    $params[] = $filter_date_to;
}

$where_clause = '';
if (!empty($where_conditions)) {
    $where_clause = "WHERE " . implode(" AND ", $where_conditions);
}

// Get audit logs for export
$query = "
    SELECT al.*, u.name as user_name, u.role as user_role
    FROM audit_logs al
    LEFT JOIN users u ON al.user_id = u.id
    $where_clause
    ORDER BY al.created_at DESC
";

$stmt = $pdo->prepare($query);
$stmt->execute($params);
$audit_logs = $stmt->fetchAll();

// Set headers for CSV download
header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=audit_logs_' . date('Y-m-d_H-i-s') . '.csv');

// Create output stream
$output = fopen('php://output', 'w');

// Add BOM for UTF-8
fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));

// CSV header
fputcsv($output, [
    'ID',
    'Timestamp',
    'User Name', 
    'User Role',
    'Action',
    'Description',
    'Details',
    'IP Address',
    'User Agent'
]);

// Add data rows
foreach ($audit_logs as $log) {
    fputcsv($output, [
        $log['id'],
        $log['created_at'],
        $log['user_name'] ?? 'System',
        $log['user_role'] ?? 'System',
        $log['action'],
        $log['description'] ?? 'No description',
        $log['details'] ?? '',
        $log['ip_address'] ?? 'N/A',
        $log['user_agent'] ?? 'N/A'
    ]);
}

fclose($output);
exit;