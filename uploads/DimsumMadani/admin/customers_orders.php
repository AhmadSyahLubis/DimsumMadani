<?php
require_once '../includes/admin_check.php';
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get customer ID from URL
$customer_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get customer details
$customer_query = "SELECT * FROM users WHERE id = :customer_id AND role = 'customer'";
$customer_stmt = $conn->prepare($customer_query);
$customer_stmt->bindParam(':customer_id', $customer_id);
$customer_stmt->execute();
$customer = $customer_stmt->fetch(PDO::FETCH_ASSOC);

// Get customer's orders
$orders_query = "SELECT o.*, 
                COUNT(oi.id) as total_items,
                CASE 
                    WHEN o.status = 'pending' THEN 'bg-yellow-100 text-yellow-800'
                    WHEN o.status = 'processing' THEN 'bg-blue-100 text-blue-800'
                    WHEN o.status = 'completed' THEN 'bg-green-100 text-green-800'
                    WHEN o.status = 'cancelled' THEN 'bg-red-100 text-red-800'
                END as status_class
                FROM orders o 
                LEFT JOIN order_items oi ON o.id = oi.order_id 
                WHERE o.user_id = :customer_id 
                GROUP BY o.id 
                ORDER BY o.created_at DESC";
$orders_stmt = $conn->prepare($orders_query);
$orders_stmt->bindParam(':customer_id', $customer_id);
$orders_stmt->execute();
$orders = $orders_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Orders | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/admin_nav.php'; ?>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <?php if ($customer): ?>
            <div class="flex justify-between items-center mb-8">
                <div>
                    <h1 class="text-3xl font-bold">Orders for <?php echo htmlspecialchars($customer['name']); ?></h1>
                    <p class="text-gray-600 mt-2">
                        Email: <?php echo htmlspecialchars($customer['email']); ?><br>
                        Phone: <?php echo htmlspecialchars($customer['phone'] ?? 'Not provided'); ?>
                    </p>
                </div>
                <a href="customers.php" class="text-green-600 hover:text-green-700">
                    <i class="fas fa-arrow-left mr-2"></i>Back to Customers
                </a>
            </div>

            <?php if (empty($orders)): ?>
                <div class="bg-white rounded-lg shadow-md p-6 text-center">
                    <i class="fas fa-shopping-bag text-gray-400 text-5xl mb-4"></i>
                    <p class="text-gray-600">This customer hasn't placed any orders yet.</p>
                </div>
            <?php else: ?>
                <div class="space-y-6">
                    <?php foreach ($orders as $order): ?>
                        <div class="bg-white rounded-lg shadow-md overflow-hidden">
                            <div class="p-6">
                                <div class="flex justify-between items-start mb-4">
                                    <div>
                                        <h3 class="text-lg font-semibold">
                                            <a href="order_detail.php?id=<?php echo $order['id']; ?>" 
                                               class="text-blue-600 hover:text-blue-700">
                                                Order #<?php echo $order['id']; ?>
                                            </a>
                                        </h3>
                                        <p class="text-gray-600">
                                            <?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?>
                                        </p>
                                    </div>
                                    <div>
                                        <span class="<?php echo $order['status_class']; ?> px-3 py-1 rounded-full text-sm font-semibold">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="border-t border-b py-4 my-4">
                                    <div class="flex justify-between text-sm">
                                        <span class="text-gray-600">Total Items:</span>
                                        <span class="font-semibold"><?php echo $order['total_items']; ?></span>
                                    </div>
                                    <div class="flex justify-between text-sm mt-2">
                                        <span class="text-gray-600">Total Amount:</span>
                                        <span class="font-semibold">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                                    </div>
                                    <div class="flex justify-between text-sm mt-2">
                                        <span class="text-gray-600">Payment Method:</span>
                                        <span class="font-semibold"><?php echo ucfirst($order['payment_method']); ?></span>
                                    </div>
                                    <div class="flex justify-between text-sm mt-2">
                                        <span class="text-gray-600">Payment Status:</span>
                                        <span class="font-semibold"><?php echo ucfirst($order['payment_status']); ?></span>
                                    </div>
                                </div>

                                <div class="flex justify-end">
                                    <a href="order_detail.php?id=<?php echo $order['id']; ?>" 
                                       class="text-blue-600 hover:text-blue-700">
                                        <i class="fas fa-eye mr-2"></i>View Details
                                    </a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        <?php else: ?>
            <div class="bg-red-100 text-red-800 p-4 rounded-lg">
                Customer not found.
            </div>
        <?php endif; ?>
    </div>
</body>
</html>