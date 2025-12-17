<nav class="bg-white shadow-lg sticky top-0 z-50">
    <div class="max-w-7xl mx-auto px-4">
        <div class="flex justify-between h-16">
            <div class="flex items-center">
                <img src="https://img.icons8.com/color/48/000000/dim-sum.png" alt="Logo" class="h-8 w-8 mr-2">
                <a href="index.php" class="text-2xl font-bold text-green-600">Dimsum Madani</a>
            </div>
            <div class="flex items-center space-x-6">
                <a href="profile.php" class="flex items-center space-x-2 text-gray-700 hover:text-green-600">
                    <img class="h-8 w-8 rounded-full object-cover" 
                         src="<?php echo $_SESSION['profile_picture'] ?? 'https://ui-avatars.com/api/?name=' . urlencode($_SESSION['user_name']); ?>" 
                         alt="Profile">
                    <span class="text-sm font-medium"><?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
                </a>
                <a href="orders.php" class="text-green-600 hover:text-green-700">
                    <i class="fas fa-receipt mr-2"></i>My Orders
                </a>
                <a href="cart.php" class="text-green-600 hover:text-green-700 relative">
                    <i class="fas fa-shopping-cart text-xl"></i>
                    <span id="cart-count" class="absolute -top-2 -right-2 bg-red-500 text-white rounded-full px-2 py-1 text-xs">0</span>
                </a>
                <a href="logout.php" class="text-sm font-medium text-red-600 hover:text-red-700 flex items-center">
                    <i class="fas fa-sign-out-alt mr-2"></i>Logout
                </a>
            </div>
        </div>
    </div>
</nav>