<?php
require_once '../includes/admin_check.php';
require_once 'includes/admin_functions.php';

header('Content-Type: application/json');

$admin = new AdminFunctions();
$sales_data = $admin->getSalesData();

$labels = array_column($sales_data, 'name');
$values = array_column($sales_data, 'total_sales');

echo json_encode([
    'labels' => $labels,
    'values' => $values
]);