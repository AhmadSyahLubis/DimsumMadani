<?php
require_once '../includes/admin_check.php';
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get search parameters
$search_customer = isset($_GET['search_customer']) ? $_GET['search_customer'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'date';
$order = isset($_GET['order']) ? $_GET['order'] : 'desc';

// Modify the query to include search and dynamic sorting
$query = "SELECT o.*, u.name as customer_name 
          FROM orders o 
          JOIN users u ON o.user_id = u.id 
          WHERE 1=1";

// Add search condition
if ($search_customer) {
    $query .= " AND u.name LIKE :search_customer";
}

$query .= " ORDER BY ";

// Add safe sorting options
switch($sort) {
    case 'total':
        $query .= "o.total_amount";
        break;
    case 'status':
        $query .= "o.status";
        break;
    case 'payment':
        $query .= "o.payment_status";
        break;
    default:
        $query .= "o.created_at";
}
$query .= " " . ($order === 'desc' ? 'DESC' : 'ASC');

$stmt = $conn->prepare($query);

// Bind search parameter
if ($search_customer) {
    $stmt->bindValue(':search_customer', "%$search_customer%", PDO::PARAM_STR);
}

$stmt->execute();
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/admin_nav.php'; ?>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">Manage Orders</h1>

        <!-- Replace the sorting controls with search form -->
        <div class="mb-4 bg-white p-4 rounded-lg shadow-sm">
            <form method="GET" class="flex items-center space-x-6">
                <div class="flex-1">
                    <label for="search_customer" class="block text-sm font-semibold text-gray-800 mb-2">Search by Customer</label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" 
                               id="search_customer" 
                               name="search_customer" 
                               value="<?php echo htmlspecialchars($search_customer); ?>"
                               placeholder="Enter customer name..."
                               class="pl-10 pr-4 py-2 w-full border rounded-lg focus:border-green-500 focus:ring-1 focus:ring-green-500">
                    </div>
                </div>
                <div class="flex items-end space-x-4">
                    <button type="submit" 
                            class="bg-green-600 text-white px-6 py-2 rounded-lg hover:bg-green-700 transition-colors duration-200">
                        Search
                    </button>
                    <?php if ($search_customer): ?>
                        <a href="orders.php" 
                           class="text-gray-600 hover:text-gray-800">
                            Clear
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-left">
                        <th class="px-6 py-3">Order ID</th>
                        <th class="px-6 py-3">Customer</th>
                        <th class="px-6 py-3">Total</th>
                        <th class="px-6 py-3">Status</th>
                        <th class="px-6 py-3">Payment</th>
                        <th class="px-6 py-3">Date</th>
                        <th class="px-6 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr class="border-t">
                            <td class="px-6 py-4">#<?php echo $order['id']; ?></td>
                            <td class="px-6 py-4"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td class="px-6 py-4">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></td>
                            <td class="px-6 py-4">
                                <select onchange="updateOrderStatus(<?php echo $order['id']; ?>, this.value)" 
                                        class="rounded border-gray-300 text-sm">
                                    <option value="pending" <?php echo $order['status'] === 'pending' ? 'selected' : ''; ?>>Pending</option>
                                    <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                    <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                    <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                </select>
                            </td>
                            <td class="px-6 py-4">
                                <select onchange="updatePaymentStatus(<?php echo $order['id']; ?>, this.value)" 
                                        class="rounded border-gray-300 text-sm">
                                    <option value="unpaid" <?php echo $order['payment_status'] === 'unpaid' ? 'selected' : ''; ?>>Unpaid</option>
                                    <option value="paid" <?php echo $order['payment_status'] === 'paid' ? 'selected' : ''; ?>>Paid</option>
                                </select>
                            </td>
                            <td class="px-6 py-4"><?php echo date('d/m/Y H:i', strtotime($order['created_at'])); ?></td>
                            <td class="px-6 py-4">
                                <a href="order_detail.php?id=<?php echo $order['id']; ?>" 
                                   class="text-blue-600 hover:text-blue-700">
                                    <i class="fas fa-eye"></i> View Details
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <script>
    function updateOrderStatus(orderId, status) {
        fetch('update_order_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                order_id: orderId,
                status: status
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Failed to update order status');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }

    function updatePaymentStatus(orderId, status) {
        fetch('update_payment_status.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({
                order_id: orderId,
                status: status
            })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                location.reload();
            } else {
                alert('Failed to update payment status');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('An error occurred');
        });
    }
    </script>
</body>
</html>