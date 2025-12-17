<?php
require_once 'includes/auth_check.php';
require_once 'config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get user's orders
$user_id = $_SESSION['user_id'];
$query = "SELECT o.*, 
          COUNT(oi.id) as total_items,
          CASE 
            WHEN o.status = 'pending' THEN 'bg-yellow-100 text-yellow-800'
            WHEN o.status = 'processing' THEN 'bg-blue-100 text-blue-800'
            WHEN o.status = 'completed' THEN 'bg-green-100 text-green-800'
            WHEN o.status = 'cancelled' THEN 'bg-red-100 text-red-800'
          END as status_class
          FROM orders o 
          LEFT JOIN order_items oi ON o.id = oi.order_id 
          WHERE o.user_id = :user_id 
          GROUP BY o.id 
          ORDER BY o.created_at DESC";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders | Dimsum Madani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <!-- Navigation -->
    <nav class="bg-white shadow-lg sticky top-0 z-50">
        <div class="max-w-7xl mx-auto px-4">
            <div class="flex justify-between h-16">
                <div class="flex items-center">
                    <a href="index.php" class="flex items-center">
                        <img src="https://img.icons8.com/color/48/000000/dim-sum.png" alt="Logo" class="h-8 w-8 mr-2">
                        <span class="text-2xl font-bold text-green-600">Dimsum Madani</span>
                    </a>
                </div>
                <div class="flex items-center space-x-4">
                    <a href="index.php" class="text-gray-600 hover:text-green-600">
                        <i class="fas fa-home mr-2"></i>Back to Home
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">My Orders</h1>

        <?php if (empty($orders)): ?>
            <div class="text-center py-12">
                <div class="text-gray-500 mb-4">
                    <i class="fas fa-box-open text-6xl"></i>
                </div>
                <h2 class="text-2xl font-bold text-gray-900">No orders yet</h2>
                <p class="mt-2 text-gray-600">Start shopping to see your orders here</p>
                <a href="index.php" class="mt-6 inline-block bg-green-600 text-white px-6 py-3 rounded-full hover:bg-green-700 transition duration-300">
                    Browse Menu
                </a>
            </div>
        <?php else: ?>
            <div class="space-y-6">
                <?php foreach ($orders as $order): ?>
                    <div class="bg-white rounded-lg shadow-md overflow-hidden">
                        <div class="p-6">
                            <div class="flex justify-between items-start mb-4">
                                <div>
                                    <h3 class="text-lg font-semibold">Order #<?php echo $order['id']; ?></h3>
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

                            <div class="text-sm">
                                <p class="text-gray-600">Delivery Address:</p>
                                <p class="font-semibold mt-1"><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
                                <?php if ($order['delivery_notes']): ?>
                                    <p class="text-gray-600 mt-2">Notes:</p>
                                    <p class="font-semibold mt-1"><?php echo nl2br(htmlspecialchars($order['delivery_notes'])); ?></p>
                                <?php endif; ?>
                            </div>

                            <?php if ($order['status'] === 'pending'): ?>
                                <div class="mt-6">
                                    <button onclick="cancelOrder(<?php echo $order['id']; ?>)" 
                                            class="text-red-600 hover:text-red-800 font-semibold">
                                        Cancel Order
                                    </button>
                                </div>
                            <?php elseif ($order['status'] === 'cancelled'): ?>
                                <div class="mt-6">
                                    <button onclick="deleteOrder(<?php echo $order['id']; ?>)" 
                                            class="text-gray-600 hover:text-gray-800 font-semibold">
                                        <i class="fas fa-trash mr-2"></i>Delete History
                                    </button>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <script>
    function cancelOrder(orderId) {
        if (confirm('Are you sure you want to cancel this order?')) {
            fetch('cancel_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: orderId
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert('Order cancelled successfully!');
                    location.reload();
                } else {
                    alert(data.message || 'Failed to cancel order. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }
    }

    function deleteOrder(orderId) {
        if (confirm('Are you sure you want to delete this order history? This action cannot be undone.')) {
            fetch('delete_order.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    order_id: orderId
                })
            })
            .then(response => {
                if (!response.ok) {
                    throw new Error('Network response was not ok');
                }
                return response.json();
            })
            .then(data => {
                if (data.success) {
                    alert('Order history deleted successfully!');
                    location.reload();
                } else {
                    alert(data.message || 'Failed to delete order history. Please try again.');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred. Please try again.');
            });
        }
    }
    </script>
</body>
</html>