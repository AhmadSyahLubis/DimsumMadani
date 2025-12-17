<?php
require_once '../includes/admin_check.php';
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get order ID from URL
$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// Get order details with customer information
$query = "SELECT o.*, u.name as customer_name, u.email as customer_email 
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          WHERE o.id = :order_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':order_id', $order_id);
$stmt->execute();
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Get order items with product details
$items_query = "SELECT oi.*, p.name as product_name, p.image as product_image 
                FROM order_items oi 
                JOIN products p ON oi.product_id = p.id 
                WHERE oi.order_id = :order_id";
$items_stmt = $conn->prepare($items_query);
$items_stmt->bindParam(':order_id', $order_id);
$items_stmt->execute();
$order_items = $items_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Details | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/admin_nav.php'; ?>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <div class="flex items-center justify-between mb-8">
            <h1 class="text-3xl font-bold">Order #<?php echo $order_id; ?></h1>
            <a href="orders.php" class="text-green-600 hover:text-green-700">
                <i class="fas fa-arrow-left mr-2"></i>Back to Orders
            </a>
        </div>

        <?php if ($order): ?>
        <!-- Order Information -->
        <div class="bg-white rounded-lg shadow-md p-6 mb-6">
            <h2 class="text-xl font-semibold mb-4">Order Information</h2>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                <div>
                    <p class="text-gray-600 mb-2">Customer Name: <span class="text-gray-900"><?php echo htmlspecialchars($order['customer_name']); ?></span></p>
                    <p class="text-gray-600 mb-2">Email: <span class="text-gray-900"><?php echo htmlspecialchars($order['customer_email']); ?></span></p>
                    <p class="text-gray-600 mb-2">Order Date: <span class="text-gray-900"><?php echo date('F j, Y g:i A', strtotime($order['created_at'])); ?></span></p>
                </div>
                <div>
                    <p class="text-gray-600 mb-2">
                        Order Status: 
                        <span class="px-2 py-1 rounded-full text-sm font-semibold
                            <?php
                            switch($order['status']) {
                                case 'pending':
                                    echo 'bg-yellow-100 text-yellow-800';
                                    break;
                                case 'processing':
                                    echo 'bg-blue-100 text-blue-800';
                                    break;
                                case 'completed':
                                    echo 'bg-green-100 text-green-800';
                                    break;
                                case 'cancelled':
                                    echo 'bg-red-100 text-red-800';
                                    break;
                            }
                            ?>">
                            <?php echo ucfirst($order['status']); ?>
                        </span>
                    </p>
                    <p class="text-gray-600 mb-2">
                        Payment Status: 
                        <span class="px-2 py-1 rounded-full text-sm font-semibold
                            <?php echo $order['payment_status'] === 'paid' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                            <?php echo ucfirst($order['payment_status']); ?>
                        </span>
                    </p>
                    <p class="text-gray-600 mb-2">Payment Method: <span class="text-gray-900"><?php echo htmlspecialchars($order['payment_method']); ?></span></p>
                </div>
            </div>
            <div class="mt-4">
                <p class="text-gray-600 mb-2">Delivery Address:</p>
                <p class="text-gray-900 bg-gray-50 p-3 rounded"><?php echo nl2br(htmlspecialchars($order['delivery_address'])); ?></p>
                <?php if ($order['delivery_notes']): ?>
                <p class="text-gray-600 mt-2 mb-1">Delivery Notes:</p>
                <p class="text-gray-900 bg-gray-50 p-3 rounded"><?php echo nl2br(htmlspecialchars($order['delivery_notes'])); ?></p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Order Items -->
        <div class="bg-white rounded-lg shadow-md p-6">
            <h2 class="text-xl font-semibold mb-4">Order Items</h2>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead>
                        <tr class="text-left bg-gray-50">
                            <th class="px-4 py-2">Product</th>
                            <th class="px-4 py-2">Price</th>
                            <th class="px-4 py-2">Quantity</th>
                            <th class="px-4 py-2">Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($order_items as $item): ?>
                        <tr class="border-t">
                            <td class="px-4 py-2">
                                <div class="flex items-center">
                                    <?php if ($item['product_image']): ?>
                                        <img src="<?php echo str_starts_with($item['product_image'], 'http') ? 
                                            htmlspecialchars($item['product_image']) : 
                                            '../' . htmlspecialchars($item['product_image']); ?>" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                             class="w-12 h-12 object-cover rounded mr-3">
                                    <?php else: ?>
                                        <img src="https://source.unsplash.com/100x100/?dimsum,food" 
                                             alt="<?php echo htmlspecialchars($item['product_name']); ?>" 
                                             class="w-12 h-12 object-cover rounded mr-3">
                                    <?php endif; ?>
                                    <span><?php echo htmlspecialchars($item['product_name']); ?></span>
                                </div>
                            </td>
                            <td class="px-4 py-2">Rp <?php echo number_format($item['unit_price'], 0, ',', '.'); ?></td>
                            <td class="px-4 py-2"><?php echo $item['quantity']; ?></td>
                            <td class="px-4 py-2">Rp <?php echo number_format($item['subtotal'], 0, ',', '.'); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <tr class="border-t font-bold">
                            <td colspan="3" class="px-4 py-2 text-right">Total:</td>
                            <td class="px-4 py-2">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Action Buttons -->
        <div class="mt-6 flex space-x-4">
            <button onclick="updateOrderStatus('<?php echo $order['id']; ?>')" 
                    class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700">
                Update Status
            </button>
            <button onclick="updatePaymentStatus('<?php echo $order['id']; ?>')" 
                    class="bg-blue-600 text-white px-6 py-2 rounded-lg hover:bg-blue-700">
                Update Payment
            </button>
        </div>
        <?php else: ?>
        <div class="bg-red-100 text-red-800 p-4 rounded-lg">
            Order not found.
        </div>
        <?php endif; ?>
    </div>

    <script>
    function updateOrderStatus(orderId) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-30 flex items-center justify-center z-50';
        modal.innerHTML = `
            <div class="bg-white p-6 rounded-lg shadow-lg w-96">
                <h3 class="text-xl font-semibold mb-4">Update Order Status</h3>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="orderStatus">
                        Select Status
                    </label>
                    <div class="relative">
                        <select id="orderStatus" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline appearance-none">
                            <option value="pending" style="background-color: #fef3c7; color: #854d0e; padding: 8px;">Pending</option>
                            <option value="processing" style="background-color: #dbeafe; color: #1e40af; padding: 8px;">Processing</option>
                            <option value="completed" style="background-color: #dcfce7; color: #166534; padding: 8px;">Completed</option>
                            <option value="cancelled" style="background-color: #fee2e2; color: #991b1b; padding: 8px;">Cancelled</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                            <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z"/>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end space-x-3">
                    <button onclick="closeModal()" class="px-4 py-2 text-gray-600 hover:text-gray-800">
                        Cancel
                    </button>
                    <button onclick="confirmOrderUpdate('${orderId}')" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">
                        Update
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    function updatePaymentStatus(orderId) {
        const modal = document.createElement('div');
        modal.className = 'fixed inset-0 bg-gray-600 bg-opacity-30 flex items-center justify-center z-50';
        modal.innerHTML = `
            <div class="bg-white p-6 rounded-lg shadow-lg w-96">
                <h3 class="text-xl font-semibold mb-4">Update Payment Status</h3>
                <div class="mb-4">
                    <label class="block text-gray-700 text-sm font-bold mb-2" for="paymentStatus">
                        Select Payment Status
                    </label>
                    <div class="relative">
                        <select id="paymentStatus" class="shadow border rounded w-full py-2 px-3 text-gray-700 leading-tight focus:outline-none focus:shadow-outline appearance-none">
                            <option value="unpaid" style="background-color: #fee2e2; color: #991b1b; padding: 8px;">Unpaid</option>
                            <option value="paid" style="background-color: #dcfce7; color: #166534; padding: 8px;">Paid</option>
                            <option value="refunded" style="background-color: #fef3c7; color: #854d0e; padding: 8px;">Refunded</option>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                            <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                <path d="M9.293 12.95l.707.707L15.657 8l-1.414-1.414L10 10.828 5.757 6.586 4.343 8z"/>
                            </svg>
                        </div>
                    </div>
                </div>
                <div class="flex justify-end space-x-3">
                    <button onclick="closeModal()" class="px-4 py-2 text-gray-600 hover:text-gray-800">
                        Cancel
                    </button>
                    <button onclick="confirmPaymentUpdate('${orderId}')" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">
                        Update
                    </button>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }

    // Helper functions for status colors
    function getStatusColor(status) {
        switch(status) {
            case 'pending': return '#fef3c7';    // yellow-100
            case 'processing': return '#dbeafe';  // blue-100
            case 'completed': return '#dcfce7';   // green-100
            case 'cancelled': return '#fee2e2';   // red-100
            default: return '#ffffff';
        }
    }

    function getStatusTextColor(status) {
        switch(status) {
            case 'pending': return '#854d0e';    // yellow-800
            case 'processing': return '#1e40af';  // blue-800
            case 'completed': return '#166534';   // green-800
            case 'cancelled': return '#991b1b';   // red-800
            default: return '#000000';
        }
    }

    function getPaymentStatusColor(status) {
        switch(status) {
            case 'unpaid': return '#fee2e2';     // red-100
            case 'paid': return '#dcfce7';        // green-100
            case 'refunded': return '#fef3c7';    // yellow-100
            default: return '#ffffff';
        }
    }

    function getPaymentStatusTextColor(status) {
        switch(status) {
            case 'unpaid': return '#991b1b';      // red-800
            case 'paid': return '#166534';         // green-800
            case 'refunded': return '#854d0e';     // yellow-800
            default: return '#000000';
        }
    }

    function closeModal() {
        const modal = document.querySelector('.fixed.inset-0');
        if (modal) {
            modal.remove();
        }
    }

    function confirmOrderUpdate(orderId) {
        const newStatus = document.getElementById('orderStatus').value;
        fetch('update_order_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                order_id: orderId,
                status: newStatus
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeModal();
                location.reload();
            } else {
                alert('Failed to update status: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => alert('Error: ' + error));
    }

    function confirmPaymentUpdate(orderId) {
        const newStatus = document.getElementById('paymentStatus').value;
        fetch('update_payment_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                order_id: orderId,
                status: newStatus
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                closeModal();
                location.reload();
            } else {
                alert('Failed to update payment status: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred while updating payment status');
        });
    }
    </script>
</body>
</html>