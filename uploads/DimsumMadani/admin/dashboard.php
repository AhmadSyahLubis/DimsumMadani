<?php
require_once '../includes/admin_check.php';
require_once '../config/database.php';
require_once 'includes/admin_functions.php';

$database = new Database();
$conn = $database->getConnection();
$admin = new AdminFunctions();

// Get statistics
$stats_query = "SELECT 
    (SELECT COUNT(*) FROM orders WHERE status = 'pending') as pending_orders,
    (SELECT COUNT(*) FROM orders WHERE status = 'processing') as processing_orders,
    (SELECT COUNT(*) FROM orders WHERE status = 'completed') as completed_orders,
    (SELECT COUNT(*) FROM products) as total_products,
    (SELECT COUNT(*) FROM users WHERE role = 'customer') as total_customers,
    (SELECT SUM(total_amount) FROM orders WHERE status != 'cancelled') as total_revenue";
$stats_stmt = $conn->query($stats_query);
$stats = $stats_stmt->fetch(PDO::FETCH_ASSOC);

// Get sales data
$sales_data = $admin->getSalesData();

// Get recent orders
$orders_query = "SELECT o.*, u.name as customer_name 
                FROM orders o 
                JOIN users u ON o.user_id = u.id 
                ORDER BY o.created_at DESC LIMIT 5";
$orders_stmt = $conn->query($orders_query);
$recent_orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Dimsum Madani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="bg-gray-100">
    <?php include 'includes/admin_nav.php'; ?>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <div class="flex items-center justify-between mb-8">
            <div>
                <h1 class="text-3xl font-bold text-gray-900">Dashboard Overview</h1>
                <p class="text-gray-600 mt-1">Welcome back, Admin!</p>
            </div>
            <div class="text-right">
                <p class="text-sm text-gray-600"><?php echo date('l, d F Y'); ?></p>
                <p class="text-sm text-gray-500">
                    <?php 
                    date_default_timezone_set('Asia/Jakarta');
                    echo date('H:i') . ' WIB'; 
                    ?>
                </p>
            </div>
        </div>

        <!-- Statistics Cards -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
            <!-- Total Revenue Card -->
            <div class="bg-gradient-to-br from-green-400 to-green-600 rounded-xl shadow-lg overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-white text-sm font-medium uppercase">Total Revenue</p>
                            <h3 class="text-white text-2xl font-bold mt-2">
                                Rp <?php echo number_format($stats['total_revenue'] ?? 0, 0, ',', '.'); ?>
                            </h3>
                        </div>
                        <div class="p-3 bg-white bg-opacity-30 rounded-full">
                            <i class="fas fa-dollar-sign text-white text-xl"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Orders Status Cards with Progress Bars -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-gray-800 font-semibold">Orders Status</h3>
                        <div class="p-2 bg-yellow-100 rounded-full">
                            <i class="fas fa-shopping-cart text-yellow-600"></i>
                        </div>
                    </div>
                    <!-- Pending Orders Progress -->
                    <div class="mb-3">
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-gray-600">Pending</span>
                            <span class="text-yellow-600 font-medium"><?php echo $stats['pending_orders']; ?></span>
                        </div>
                        <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full bg-yellow-400 rounded-full" style="width: <?php echo ($stats['pending_orders'] / ($stats['pending_orders'] + $stats['processing_orders'] + $stats['completed_orders'])) * 100; ?>%"></div>
                        </div>
                    </div>
                    <!-- Processing Orders Progress -->
                    <div class="mb-3">
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-gray-600">Processing</span>
                            <span class="text-blue-600 font-medium"><?php echo $stats['processing_orders']; ?></span>
                        </div>
                        <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full bg-blue-400 rounded-full" style="width: <?php echo ($stats['processing_orders'] / ($stats['pending_orders'] + $stats['processing_orders'] + $stats['completed_orders'])) * 100; ?>%"></div>
                        </div>
                    </div>
                    <!-- Completed Orders Progress -->
                    <div>
                        <div class="flex justify-between text-sm mb-1">
                            <span class="text-gray-600">Completed</span>
                            <span class="text-green-600 font-medium"><?php echo $stats['completed_orders']; ?></span>
                        </div>
                        <div class="h-2 bg-gray-200 rounded-full overflow-hidden">
                            <div class="h-full bg-green-400 rounded-full" style="width: <?php echo ($stats['completed_orders'] / ($stats['pending_orders'] + $stats['processing_orders'] + $stats['completed_orders'])) * 100; ?>%"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Products & Customers Info -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-4">
                        <h3 class="text-gray-800 font-semibold">Products & Customers</h3>
                        <div class="p-2 bg-purple-100 rounded-full">
                            <i class="fas fa-store text-purple-600"></i>
                        </div>
                    </div>
                    <div class="space-y-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="p-2 bg-blue-100 rounded-lg mr-3">
                                    <i class="fas fa-box text-blue-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Total Products</p>
                                    <p class="text-lg font-semibold text-gray-800"><?php echo $stats['total_products']; ?></p>
                                </div>
                            </div>
                        </div>
                        <div class="flex items-center justify-between">
                            <div class="flex items-center">
                                <div class="p-2 bg-green-100 rounded-lg mr-3">
                                    <i class="fas fa-users text-green-600"></i>
                                </div>
                                <div>
                                    <p class="text-sm text-gray-600">Total Customers</p>
                                    <p class="text-lg font-semibold text-gray-800"><?php echo $stats['total_customers']; ?></p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                <div class="p-6">
                    <h3 class="text-gray-800 font-semibold mb-4">Quick Actions</h3>
                    <div class="space-y-3">
                        <a href="products.php" class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition duration-200">
                            <div class="p-2 bg-green-100 rounded-lg mr-3">
                                <i class="fas fa-box text-green-600"></i>
                            </div>
                            <span class="text-gray-700">Manage Products</span>
                        </a>
                        <a href="orders.php" class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition duration-200">
                            <div class="p-2 bg-blue-100 rounded-lg mr-3">
                                <i class="fas fa-list text-blue-600"></i>
                            </div>
                            <span class="text-gray-700">View All Orders</span>
                        </a>
                        <a href="customers.php" class="flex items-center p-3 bg-gray-50 rounded-lg hover:bg-gray-100 transition duration-200">
                            <div class="p-2 bg-purple-100 rounded-lg mr-3">
                                <i class="fas fa-user-friends text-purple-600"></i>
                            </div>
                            <span class="text-gray-700">Manage Customers</span>
                        </a>
                    </div>
                </div>
            </div>
        </div>

        <!-- Recent Orders -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="p-6">
                <div class="flex items-center justify-between mb-6">
                    <h2 class="text-xl font-semibold text-gray-800">Recent Orders</h2>
                    <a href="orders.php" class="text-blue-600 hover:text-blue-800 text-sm font-medium">View All</a>
                </div>
                <div class="overflow-x-auto">
                    <table class="w-full">
                        <thead>
                            <tr class="text-left bg-gray-50">
                                <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Order ID</th>
                                <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Customer</th>
                                <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Total</th>
                                <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Date</th>
                                <th class="px-6 py-3 text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-200">
                            <?php foreach ($recent_orders as $order): ?>
                                <tr class="hover:bg-gray-50 transition duration-150">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">#<?php echo $order['id']; ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <span class="px-3 py-1 inline-flex text-xs leading-5 font-semibold rounded-full
                                            <?php
                                            echo match($order['status']) {
                                                'pending' => 'bg-yellow-100 text-yellow-800',
                                                'processing' => 'bg-blue-100 text-blue-800',
                                                'completed' => 'bg-green-100 text-green-800',
                                                'cancelled' => 'bg-red-100 text-red-800',
                                                default => 'bg-gray-100 text-gray-800'
                                            };
                                            ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-700"><?php echo date('d M Y H:i', strtotime($order['created_at'])); ?></td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <a href="order_detail.php?id=<?php echo $order['id']; ?>" 
                                           class="text-blue-600 hover:text-blue-900 mr-3">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="order_detail.php?id=<?php echo $order['id']; ?>" 
                                           class="text-green-600 hover:text-green-900">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

<!-- Menu Sales Statistics -->
<div class="bg-white rounded-xl shadow-lg overflow-hidden mb-8">
    <div class="p-6">
        <div class="flex items-center justify-between mb-4">
            <h3 class="text-gray-800 text-lg font-semibold">Menu Sales Statistics</h3>
            <div class="p-2 bg-blue-100 rounded-full">
                <i class="fas fa-chart-pie text-blue-600"></i>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead>
                    <tr class="bg-gray-50">
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Menu Item</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Total Sales</th>
                        <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Performance</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    <?php foreach ($sales_data as $item): ?>
                    <tr class="hover:bg-gray-50 transition-colors duration-200">
                        <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900">
                            <?php echo htmlspecialchars($item['name']); ?>
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">
                            <?php echo $item['total_sales']; ?> orders
                        </td>
                        <td class="px-6 py-4 whitespace-nowrap">
                            <div class="flex items-center">
                                <div class="w-full bg-gray-200 rounded-full h-2.5">
                                    <?php 
                                    $max_sales = max(array_column($sales_data, 'total_sales'));
                                    $percentage = ($item['total_sales'] / $max_sales) * 100;
                                    ?>
                                    <div class="bg-blue-600 h-2.5 rounded-full" style="width: <?php echo $percentage; ?>%"></div>
                                </div>
                                <span class="ml-2 text-sm text-gray-500"><?php echo round($percentage); ?>%</span>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
</body>
</html>