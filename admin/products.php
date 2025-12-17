<?php
require_once '../includes/admin_check.php';
require_once '../config/database.php';

$database = new Database();
$conn = $database->getConnection();

// Get all categories for the dropdown
$categories_query = "SELECT * FROM categories ORDER BY name";
$stmt = $conn->prepare($categories_query);
$stmt->execute();
$all_categories = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get search parameters
$search_name = isset($_GET['search_name']) ? $_GET['search_name'] : '';
$search_category = isset($_GET['search_category']) ? $_GET['search_category'] : '';
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$order = isset($_GET['order']) ? $_GET['order'] : 'asc';

// Modify the query to include dynamic sorting
$query = "SELECT p.*, c.name as category_name 
          FROM products p 
          LEFT JOIN categories c ON p.category_id = c.id 
          WHERE 1=1";

// Add search conditions
if ($search_name) {
    $query .= " AND p.name LIKE :search_name";
}
if ($search_category) {
    $query .= " AND c.name = :search_category";
}

$query .= " ORDER BY ";
// Add safe sorting options
switch($sort) {
    case 'price':
        $query .= "p.price";
        break;
    case 'category':
        $query .= "c.name";
        break;
    default:
        $query .= "p.name";
}
$query .= " " . ($order === 'desc' ? 'DESC' : 'ASC');

$stmt = $conn->prepare($query);

// Bind search parameters
if ($search_name) {
    $search_name_param = "%{$search_name}%";
    $stmt->bindParam(':search_name', $search_name_param);
}
if ($search_category) {
    $stmt->bindParam(':search_category', $search_category);
}

$stmt->execute();
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Products | Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body class="bg-gray-50">
    <?php include 'includes/admin_nav.php'; ?>

    <div class="max-w-7xl mx-auto px-4 py-8">
        <div class="flex justify-between items-center mb-8">
            <h1 class="text-3xl font-bold text-gray-900">Product Management</h1>
            <a href="add_product.php" class="bg-green-500 text-white px-6 py-2 rounded-full hover:bg-green-600 transition duration-300 flex items-center">
                <i class="fas fa-plus mr-2"></i>Add New Product
            </a>
        </div>

        <!-- Add sorting controls here -->
        <!-- Replace the sorting controls with search form -->
        <div class="mb-4 bg-white p-6 rounded-lg shadow-md">
            <form method="GET" class="flex items-center space-x-6">
                <div class="flex-1">
                    <label for="search_name" class="block text-sm font-semibold text-gray-800 mb-2">Search by Name</label>
                    <div class="relative">
                        <i class="fas fa-search absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <input type="text" id="search_name" name="search_name" value="<?php echo htmlspecialchars($search_name); ?>" 
                               class="w-full pl-10 pr-4 py-2.5 bg-gray-100 text-gray-900 rounded-lg border border-gray-300 
                                      focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:bg-white transition-colors duration-200"
                               placeholder="Enter product name...">
                    </div>
                </div>
                <div class="flex-1">
                    <label for="search_category" class="block text-sm font-semibold text-gray-800 mb-2">Filter by Category</label>
                    <div class="relative">
                        <i class="fas fa-tags absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <select id="search_category" name="search_category" 
                                class="w-full pl-10 pr-4 py-2.5 bg-gray-100 text-gray-900 rounded-lg border border-gray-300 
                                       focus:border-green-500 focus:ring-2 focus:ring-green-200 focus:bg-white transition-colors duration-200
                                       appearance-none">
                            <option value="">All Categories</option>
                            <?php foreach ($all_categories as $cat): ?>
                                <option value="<?php echo htmlspecialchars($cat['name']); ?>" 
                                        <?php echo $search_category === $cat['name'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($cat['name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <div class="pointer-events-none absolute inset-y-0 right-0 flex items-center px-2 text-gray-700">
                            <i class="fas fa-chevron-down"></i>
                        </div>
                    </div>
                </div>
                <div class="flex-1">
                    <label class="block text-sm font-semibold text-gray-800 mb-2">Sort by Price</label>
                    <div class="relative">
                        <i class="fas fa-dollar-sign absolute left-3 top-1/2 transform -translate-y-1/2 text-gray-400"></i>
                        <a href="?sort=price&order=<?php echo ($sort === 'price' && $order === 'asc' ? 'desc' : 'asc'); 
                            ?>&search_name=<?php echo urlencode($search_name); ?>&search_category=<?php echo urlencode($search_category); ?>" 
                               class="flex items-center w-full pl-10 pr-4 py-2.5 bg-gray-100 text-gray-900 rounded-lg border border-gray-300 
                                      hover:bg-gray-200 transition-colors duration-200">
                            <span class="flex-grow">Price</span>
                            <?php if ($sort === 'price'): ?>
                                <i class="fas fa-sort-<?php echo $order === 'asc' ? 'up' : 'down'; ?> ml-2 text-green-600"></i>
                            <?php endif; ?>
                        </a>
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

        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="p-6">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200">
                        <thead class="bg-gray-50">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Image</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Product</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Category</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Price</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Actions</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white divide-y divide-gray-200">
                            <?php foreach ($products as $product): ?>
                            <tr class="hover:bg-gray-50 transition duration-150">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="h-20 w-20 rounded-lg overflow-hidden">
                                        <?php if ($product['image']): ?>
                                            <img src="../<?php echo htmlspecialchars($product['image']); ?>" 
                                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                 class="h-full w-full object-cover">
                                        <?php else: ?>
                                            <img src="https://source.unsplash.com/100x100/?dimsum" 
                                                 alt="Default product image"
                                                 class="h-full w-full object-cover">
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="px-6 py-4">
                                    <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                    <div class="text-sm text-gray-500"><?php echo htmlspecialchars(substr($product['description'], 0, 100)) . '...'; ?></div>
                                </td>
                                <td class="px-6 py-4">
                                    <span class="px-2 inline-flex text-xs leading-5 font-semibold rounded-full bg-green-100 text-green-800">
                                        <?php echo htmlspecialchars($product['category_name']); ?>
                                    </span>
                                </td>
                                <td class="px-6 py-4 text-sm text-gray-900">
                                    Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                </td>
                                <td class="px-6 py-4 text-sm font-medium">
                                    <div class="flex space-x-3">
                                        <a href="edit_product.php?id=<?php echo $product['id']; ?>" 
                                           class="text-indigo-600 hover:text-indigo-900">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <button onclick="deleteProduct(<?php echo $product['id']; ?>)" 
                                                class="text-red-600 hover:text-red-900">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <script>
    function deleteProduct(productId) {
        if (confirm('Are you sure you want to delete this product?')) {
            fetch('delete_product.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    product_id: productId
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert(data.message || 'Error deleting product');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Error deleting product');
            });
        }
    }
    </script>
</body>
</html>