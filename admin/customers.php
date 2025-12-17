<?php
require_once '../includes/admin_check.php';
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Add search parameters
$search_name = isset($_GET['search_name']) ? $_GET['search_name'] : '';
$search_email = isset($_GET['search_email']) ? $_GET['search_email'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'orders';
$order = isset($_GET['order']) ? $_GET['order'] : 'desc';

// Modify the query to include search and dynamic sorting
$query = "SELECT u.*, 
          COUNT(DISTINCT o.id) as total_orders,
          SUM(CASE WHEN o.status = 'completed' THEN o.total_amount ELSE 0 END) as total_spent
          FROM users u 
          LEFT JOIN orders o ON u.id = o.user_id
          WHERE u.role = 'customer'";

// Add search conditions
if ($search_name) {
    $query .= " AND u.name LIKE :search_name";
}
if ($search_email) {
    $query .= " AND u.email LIKE :search_email";
}

$query .= " GROUP BY u.id ORDER BY ";

// Add safe sorting options
switch($sort) {
    case 'orders':
        $query .= "total_orders";
        break;
    case 'spent':
        $query .= "total_spent";
        break;
    default:
        $query .= "u.name";
}
$query .= " " . ($order === 'desc' ? 'DESC' : 'ASC');

$stmt = $conn->prepare($query);

// Bind search parameters
if ($search_name) {
    $stmt->bindValue(':search_name', "%$search_name%", PDO::PARAM_STR);
}
if ($search_email) {
    $stmt->bindValue(':search_email', "%$search_email%", PDO::PARAM_STR);
}

$stmt->execute();
$customers = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Customers | Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/admin_nav.php'; ?>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <h1 class="text-3xl font-bold mb-8">Manage Customers</h1>

        <!-- Add search form -->
        <!-- Add search form -->
        <div class="mb-4 bg-white p-6 rounded-lg shadow-md">
            <form method="GET" class="flex items-center space-x-6">
                <div class="flex-1">
                    <label for="search_name" class="block text-sm font-semibold text-gray-800 mb-2">Search by Name</label>
                    <div class="relative">
                        <i class="fas fa-user absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="search_name" name="search_name" value="<?php echo htmlspecialchars($search_name); ?>" 
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-100 text-gray-900 rounded-lg border border-gray-300 
                                      focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:bg-white transition-colors duration-200"
                               placeholder="Enter customer name...">
                    </div>
                </div>
                <div class="flex-1">
                    <label for="search_email" class="block text-sm font-semibold text-gray-800 mb-2">Search by Email</label>
                    <div class="relative">
                        <i class="fas fa-envelope absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="search_email" name="search_email" value="<?php echo htmlspecialchars($search_email); ?>" 
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-100 text-gray-900 rounded-lg border border-gray-300 
                                      focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:bg-white transition-colors duration-200"
                               placeholder="Enter email address...">
                    </div>
                </div>
                <div class="flex-none self-end">
                    <button type="submit" class="bg-green-500 text-white px-6 py-2.5 rounded-lg hover:bg-green-600 
                                             transition-colors duration-200 flex items-center space-x-2 shadow-sm">
                        <i class="fas fa-search"></i>
                        <span>Search</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Add sorting controls here -->
        <div class="mb-4 bg-white p-4 rounded-lg shadow-sm">
            <div class="flex items-center space-x-6">
                <span class="text-gray-700 font-medium">Sort by:</span>
                <div class="flex space-x-6">
                    <a href="?sort=orders&order=<?php echo ($sort === 'orders' && $order === 'desc' ? 'asc' : 'desc'); ?>&search_name=<?php echo urlencode($search_name); ?>&search_email=<?php echo urlencode($search_email); ?>" 
                       class="flex items-center space-x-1 px-3 py-1.5 rounded-md transition-colors duration-200 <?php echo $sort === 'orders' ? 'bg-green-50 text-green-600' : 'text-gray-600 hover:bg-gray-50'; ?>">
                        <span class="font-medium">Total Orders</span>
                        <?php if ($sort === 'orders'): ?>
                            <i class="fas fa-sort-<?php echo $order === 'asc' ? 'up' : 'down'; ?> ml-1"></i>
                        <?php endif; ?>
                    </a>
                    <a href="?sort=spent&order=<?php echo ($sort === 'spent' && $order === 'desc' ? 'asc' : 'desc'); ?>&search_name=<?php echo urlencode($search_name); ?>&search_email=<?php echo urlencode($search_email); ?>" 
                       class="flex items-center space-x-1 px-3 py-1.5 rounded-md transition-colors duration-200 <?php echo $sort === 'spent' ? 'bg-green-50 text-green-600' : 'text-gray-600 hover:bg-gray-50'; ?>">
                        <span class="font-medium">Total Spent</span>
                        <?php if ($sort === 'spent'): ?>
                            <i class="fas fa-sort-<?php echo $order === 'asc' ? 'up' : 'down'; ?> ml-1"></i>
                        <?php endif; ?>
                    </a>
                </div>
            </div>
        </div>

        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <table class="w-full">
                <thead>
                    <tr class="bg-gray-50 text-left">
                        <th class="px-6 py-3">Name</th>
                        <th class="px-6 py-3">Email</th>
                        <th class="px-6 py-3">Phone</th>
                        <th class="px-6 py-3">Total Orders</th>
                        <th class="px-6 py-3">Total Spent</th>
                        <th class="px-6 py-3">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $customer): ?>
                        <tr class="border-t">
                            <td class="px-6 py-4"><?php echo htmlspecialchars($customer['name']); ?></td>
                            <td class="px-6 py-4"><?php echo htmlspecialchars($customer['email']); ?></td>
                            <td class="px-6 py-4"><?php echo htmlspecialchars($customer['phone'] ?? '-'); ?></td>
                            <td class="px-6 py-4"><?php echo $customer['total_orders']; ?></td>
                            <td class="px-6 py-4">
                                Rp <?php echo number_format($customer['total_spent'] ?? 0, 0, ',', '.'); ?>
                            </td>
                            <td class="px-6 py-4">
                                <a href="customers_orders.php?id=<?php echo $customer['id']; ?>" 
                                   class="text-blue-600 hover:text-blue-700">
                                    <i class="fas fa-shopping-bag"></i> View Orders
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>