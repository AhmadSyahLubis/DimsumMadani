<nav class="bg-white shadow-lg">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex justify-between h-16">
            <div class="flex">
                <div class="flex items-center">
                    <a href="dashboard.php" class="flex items-center">
                        <img src="https://img.icons8.com/color/48/000000/dim-sum.png" alt="Logo" class="h-8 w-8 mr-2">
                        <span class="text-xl font-bold text-green-600">Admin Panel</span>
                    </a>
                </div>
                <div class="hidden md:flex md:items-center md:ml-6 space-x-4">
                    <a href="dashboard.php" class="px-3 py-2 text-gray-600 hover:text-green-600">Dashboard</a>
                    <a href="orders.php" class="px-3 py-2 text-gray-600 hover:text-green-600">Orders</a>
                    <a href="products.php" class="px-3 py-2 text-gray-600 hover:text-green-600">Products</a>
                    <a href="categories.php" class="px-3 py-2 text-gray-600 hover:text-green-600">Categories</a>
                    <a href="customers.php" class="px-3 py-2 text-gray-600 hover:text-green-600">Customers</a>
                </div>
            </div>
            <div class="flex items-center">
                <div class="flex items-center">
                    <span class="text-gray-600 mr-4"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                    <a href="../logout.php" class="text-red-600 hover:text-red-800">
                        <i class="fas fa-sign-out-alt"></i> Logout
                    </a>
                </div>
            </div>
        </div>
    </div>
</nav>