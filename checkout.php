<?php
session_start();

// Generate CSRF token jika belum ada
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

require_once 'includes/auth_check.php';
require_once 'config/database.php';

// Debug: Tampilkan data session dan user
// Hapus atau comment bagian ini setelah selesai debugging
error_log("Session Data: " . print_r($_SESSION, true));

// Pastikan user sudah login
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Dapatkan data user dari database
$database = new Database();
$conn = $database->getConnection();
$user_id = $_SESSION['user_id'];
$user_query = "SELECT * FROM users WHERE id = :user_id";
$stmt = $conn->prepare($user_query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$user = $stmt->fetch(PDO::FETCH_ASSOC);

error_log("User Data: " . print_r($user, true));

// Generate CSRF token jika belum ada
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$database = new Database();
$conn = $database->getConnection();

// Get user's cart items
$user_id = $_SESSION['user_id'];
$query = "SELECT c.id, c.product_id, c.quantity, p.name, p.price, p.image 
          FROM cart c 
          JOIN products p ON c.product_id = p.id 
          WHERE c.user_id = :user_id";
$stmt = $conn->prepare($query);
$stmt->bindParam(':user_id', $user_id);
$stmt->execute();
$cart_items = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Calculate total
$total = 0;
foreach ($cart_items as $item) {
    $total += $item['price'] * $item['quantity'];
}

// Get user details
$user_query = "SELECT * FROM users WHERE id = :user_id";
$user_stmt = $conn->prepare($user_query);
$user_stmt->bindParam(':user_id', $user_id);
$user_stmt->execute();
$user = $user_stmt->fetch(PDO::FETCH_ASSOC);

// Generate order ID
$order_id = 'ORDER-' . time();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout | Dimsum Madani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: '#10B981',
                        primaryDark: '#059669',
                        primaryLight: '#34D399',
                        secondary: '#F59E0B',
                        dark: '#1F2937',
                    },
                    fontFamily: {
                        sans: ['Inter', 'sans-serif'],
                    },
                }
            }
        }
    </script>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Inter', sans-serif;
        }
        .form-input:focus, .form-select:focus {
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.2);
            border-color: #10B981;
        }
        .card {
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
            transition: all 0.3s ease;
        }
        .card:hover {
            box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -2px rgba(0, 0, 0, 0.05);
            transform: translateY(-2px);
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <header class="bg-white shadow-sm">
        <div class="max-w-7xl mx-auto px-4 py-4 sm:px-6 lg:px-8 flex justify-between items-center">
            <a href="index.php" class="text-2xl font-bold text-primary">
                <i class="fas fa-utensils mr-2"></i>Dimsum Madani
            </a>
            <nav>
                <a href="cart.php" class="bg-primary/10 text-primary hover:bg-primary/20 px-4 py-2 rounded-lg transition-colors flex items-center">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="ml-2 font-medium">Keranjang</span>
                    <span class="ml-2 bg-white text-primary text-xs font-bold px-2 py-1 rounded-full">
                        <?php echo count($cart_items); ?>
                    </span>
                </a>
            </nav>
        </div>
    </header>

    <!-- Main Content -->
    <main class="max-w-7xl mx-auto px-4 py-8 sm:px-6 lg:px-8">
        <div class="flex items-center mb-8">
            <a href="cart.php" class="text-primary hover:text-primaryDark transition-colors flex items-center">
                <i class="fas fa-arrow-left mr-2"></i> Kembali ke Keranjang
            </a>
            <h1 class="text-3xl font-bold text-dark ml-4">Checkout</h1>
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Order Summary -->
            <div class="lg:col-span-2">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden card">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="text-xl font-semibold text-gray-800">Ringkasan Pesanan</h2>
                    </div>
                    <div class="divide-y divide-gray-100">
                        <?php foreach ($cart_items as $item): ?>
                        <div class="p-6 flex items-start">
                            <div class="w-20 h-20 bg-gray-100 rounded-lg overflow-hidden flex-shrink-0">
                                <?php if (!empty($item['image'])): ?>
                                    <img src="<?php echo htmlspecialchars($item['image']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" class="w-full h-full object-cover">
                                <?php else: ?>
                                    <div class="w-full h-full flex items-center justify-center bg-gray-100 text-gray-400">
                                        <i class="fas fa-image text-2xl"></i>
                                    </div>
                                <?php endif; ?>
                            </div>
                            <div class="ml-4 flex-1">
                                <h3 class="font-medium text-gray-900"><?php echo htmlspecialchars($item['name']); ?></h3>
                                <p class="text-sm text-gray-500 mt-1">Jumlah: <?php echo $item['quantity']; ?> x Rp <?php echo number_format($item['price'], 0, ',', '.'); ?></p>
                            </div>
                            <div class="ml-4 text-right">
                                <p class="font-semibold text-gray-900">Rp <?php echo number_format($item['price'] * $item['quantity'], 0, ',', '.'); ?></p>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="px-6 py-4 border-t border-gray-100 bg-gray-50">
                        <div class="flex justify-between items-center">
                            <span class="text-gray-600">Subtotal</span>
                            <span class="font-medium">Rp <?php echo number_format($total, 0, ',', '.'); ?></span>
                        </div>
                        <div class="flex justify-between items-center mt-2">
                            <span class="text-gray-600">Ongkos Kirim</span>
                            <span class="font-medium">Rp 15.000</span>
                        </div>
                        <div class="flex justify-between items-center mt-4 pt-4 border-t border-gray-200">
                            <span class="text-lg font-semibold">Total Pembayaran</span>
                            <span class="text-xl font-bold text-primary">Rp <?php echo number_format($total + 15000, 0, ',', '.'); ?></span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Checkout Form -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-sm border border-gray-100 overflow-hidden card">
                    <div class="px-6 py-4 border-b border-gray-100">
                        <h2 class="text-xl font-semibold text-gray-800">Informasi Pengiriman</h2>
                    </div>
                    <div class="p-6">
                        <form id="checkoutForm" class="space-y-5">
                            <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                            <input type="hidden" name="order_id" value="<?php echo htmlspecialchars($_GET['order_id'] ?? 'ORDER-' . time()); ?>">
                            <input type="hidden" name="total_amount" value="<?php echo $total + 15000; ?>">
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Nama Lengkap</label>
                                <div class="relative">
                                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                        <i class="fas fa-user text-primary"></i>
                                    </div>
                                    <input type="text" name="name" required 
                                           value="<?php echo htmlspecialchars($user['name'] ?? ''); ?>"
                                           class="pl-10 w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent form-input"
                                           placeholder="Nama penerima">
                                </div>
                            </div>
                            
                            <div class="grid grid-cols-1 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Email</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i class="fas fa-envelope text-primary"></i>
                                        </div>
                                        <input type="email" name="email" required 
                                               value="<?php echo htmlspecialchars($user['email'] ?? ''); ?>"
                                               class="pl-10 w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent form-input"
                                               placeholder="email@contoh.com">
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1.5">Nomor Telepon</label>
                                    <div class="relative">
                                        <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                            <i class="fas fa-phone-alt text-primary"></i>
                                        </div>
                                        <input type="tel" name="phone" required 
                                               value="<?php echo htmlspecialchars($user['phone'] ?? ''); ?>"
                                               class="pl-10 w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent form-input"
                                               placeholder="08xxxxxxxxx">
                                    </div>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Alamat Pengiriman</label>
                                <div class="relative">
                                    <div class="absolute top-3 left-3">
                                        <i class="fas fa-map-marker-alt text-primary"></i>
                                    </div>
                                    <textarea name="address" rows="3" required
                                              class="pl-10 w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent form-input"
                                              placeholder="Nama jalan, nomor rumah, RT/RW, kecamatan, kota"><?php echo htmlspecialchars($user['address'] ?? ''); ?></textarea>
                                </div>
                            </div>
                            
                            <div>
                                <label class="block text-sm font-medium text-gray-700 mb-1.5">Catatan (Opsional)</label>
                                <div class="relative">
                                    <div class="absolute top-3 left-3">
                                        <i class="fas fa-sticky-note text-primary"></i>
                                    </div>
                                    <textarea name="notes" rows="2"
                                              class="pl-10 w-full px-4 py-2.5 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-primary focus:border-transparent form-input"
                                              placeholder="Contoh: Jangan pakai sambal, dll."></textarea>
                                </div>
                            </div>
                            
                            <div class="pt-2">
                                <h3 class="text-lg font-semibold text-gray-900 mb-4">Metode Pembayaran</h3>
                                <div class="space-y-3">
                                    <div class="relative">
                                        <input id="cod" name="payment_method" type="radio" value="cod" class="peer hidden" checked>
                                        <label for="cod" class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:border-primary hover:bg-primary/5 transition-colors peer-checked:border-primary peer-checked:ring-2 peer-checked:ring-primary/30">
                                            <div class="w-5 h-5 rounded-full border-2 border-gray-300 flex-shrink-0 mr-3 flex items-center justify-center peer-checked:bg-primary peer-checked:border-primary">
                                                <div class="w-2.5 h-2.5 rounded-full bg-white"></div>
                                            </div>
                                            <div>
                                                <span class="block font-medium text-gray-900">Bayar di Tempat (COD)</span>
                                                <p class="text-sm text-gray-500 mt-0.5">Bayar saat pesanan diterima</p>
                                            </div>
                                            <i class="fas fa-motorcycle ml-auto text-primary text-xl"></i>
                                        </label>
                                    </div>
                                    
                                    <div class="relative">
                                        <input id="transfer" name="payment_method" type="radio" value="transfer" class="peer hidden">
                                        <label for="transfer" class="flex items-center p-4 border border-gray-200 rounded-lg cursor-pointer hover:border-primary hover:bg-primary/5 transition-colors peer-checked:border-primary peer-checked:ring-2 peer-checked:ring-primary/30">
                                            <div class="w-5 h-5 rounded-full border-2 border-gray-300 flex-shrink-0 mr-3 flex items-center justify-center peer-checked:bg-primary peer-checked:border-primary">
                                                <div class="w-2.5 h-2.5 rounded-full bg-white"></div>
                                            </div>
                                            <div>
                                                <span class="block font-medium text-gray-900">Transfer Bank</span>
                                                <p class="text-sm text-gray-500 mt-0.5">Transfer ke rekening BCA/BNI/BRI</p>
                                            </div>
                                            <i class="fas fa-university ml-auto text-primary text-xl"></i>
                                        </label>
                                    </div>
                                </div>
                            </div>
                            
                            <div id="emoneyDetails" class="hidden bg-blue-50 p-4 rounded-lg border border-blue-100">
                                <h3 class="font-medium text-blue-800 mb-2 flex items-center">
                                    <i class="fas fa-info-circle mr-2"></i> Instruksi Pembayaran
                                </h3>
                                <div class="space-y-2 text-sm text-gray-700">
                                    <div class="flex items-start">
                                        <span class="w-24 flex-shrink-0">Bank</span>
                                        <span class="font-medium">BCA (Bank Central Asia)</span>
                                    </div>
                                    <div class="flex items-start">
                                        <span class="w-24 flex-shrink-0">No. Rekening</span>
                                        <span class="font-mono font-medium">123 456 7890</span>
                                    </div>
                                    <div class="flex items-start">
                                        <span class="w-24 flex-shrink-0">Atas Nama</span>
                                        <span>Dimsum Madani</span>
                                    </div>
                                    <div class="pt-2 mt-2 border-t border-blue-100 text-xs text-blue-600">
                                        <i class="fas fa-exclamation-circle mr-1"></i> Harap transfer sesuai total pesanan. Kode unik akan dikirim via WhatsApp.
                                    </div>
                                </div>
                            </div>
                            
                            <div class="pt-2">
                                <button type="submit" id="submitButton" class="w-full bg-gradient-to-r from-primary to-primaryDark hover:from-primaryDark hover:to-primary text-white font-medium py-3.5 px-6 rounded-lg transition-all duration-300 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-primary flex items-center justify-center shadow-md hover:shadow-lg transform hover:-translate-y-0.5">
                                    <span id="submitText" class="text-base">Buat Pesanan Sekarang</span>
                                    <span id="submitSpinner" class="hidden ml-3">
                                        <i class="fas fa-spinner fa-spin"></i>
                                    </span>
                                </button>
                                <p class="text-xs text-center text-gray-500 mt-3">
                                    Dengan mengklik tombol ini, Anda menyetujui <a href="#" class="text-primary hover:underline">Syarat & Ketentuan</a> kami.
                                </p>
                            </div>
                        </form>
                    </div>
                </div>
                
                <!-- Trust Badges -->
                <div class="mt-6 bg-white rounded-xl shadow-sm border border-gray-100 p-4 card">
                    <div class="flex flex-wrap justify-center gap-4">
                        <div class="flex flex-col items-center text-center px-2">
                            <div class="w-12 h-12 rounded-full bg-green-50 flex items-center justify-center text-green-500 mb-2 shadow-inner">
                                <i class="fas fa-shield-alt text-lg"></i>
                            </div>
                            <span class="text-xs text-gray-600">Pembayaran Aman</span>
                        </div>
                        <div class="flex flex-col items-center text-center px-2">
                            <div class="w-12 h-12 rounded-full bg-blue-50 flex items-center justify-center text-blue-500 mb-2 shadow-inner">
                                <i class="fas fa-headset text-lg"></i>
                            </div>
                            <span class="text-xs text-gray-600">Bantuan 24/7</span>
                        </div>
                        <div class="flex flex-col items-center text-center px-2">
                            <div class="w-12 h-12 rounded-full bg-purple-50 flex items-center justify-center text-purple-500 mb-2 shadow-inner">
                                <i class="fas fa-undo-alt text-lg"></i>
                            </div>
                            <span class="text-xs text-gray-600">Garansi Kepuasan</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <!-- Footer -->
    <footer class="bg-white border-t border-gray-100 mt-16 shadow-inner">
        <div class="max-w-7xl mx-auto px-4 py-8 sm:px-6 lg:px-8">
            <div class="text-center text-sm text-gray-500">
                <p> 2024 Dimsum Madani. All rights reserved.</p>
                <div class="mt-2 flex justify-center space-x-4">
                    <a href="#" class="text-gray-400 hover:text-primaryDark transition-colors">
                        <span class="sr-only">Facebook</span>
                        <i class="fab fa-facebook"></i>
                    </a>
                    <a href="#" class="text-gray-400 hover:text-primaryDark transition-colors">
                        <span class="sr-only">Instagram</span>
                        <i class="fab fa-instagram"></i>
                    </a>
                    <a href="#" class="text-gray-400 hover:text-primaryDark transition-colors">
                        <span class="sr-only">WhatsApp</span>
                        <i class="fab fa-whatsapp"></i>
                    </a>
                </div>
            </div>
        </div>
    </footer>

    <script>
    // Inisialisasi variabel global untuk form
    let isSubmitting = false;
    
    // Animasi scroll halus untuk semua link
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });
    
    // Fungsi untuk menampilkan notifikasi
    function showNotification(message, type = 'success') {
        const notification = document.createElement('div');
        notification.className = `fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${
            type === 'success' ? 'bg-green-100 border-l-4 border-green-500 text-green-700' : 
            type === 'error' ? 'bg-red-100 border-l-4 border-red-500 text-red-700' :
            'bg-blue-100 border-l-4 border-blue-500 text-blue-700'
        }`;
        
        notification.innerHTML = `
            <div class="flex items-center">
                <div class="flex-shrink-0">
                    ${type === 'success' ? '<i class="fas fa-check-circle"></i>' : 
                      type === 'error' ? '<i class="fas fa-exclamation-circle"></i>' :
                      '<i class="fas fa-info-circle"></i>'}
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium">${message}</p>
                </div>
                <div class="ml-4">
                    <button onclick="this.parentNode.parentNode.remove()" class="text-gray-500 hover:text-gray-700">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </div>
        `;
        
        document.body.appendChild(notification);
        
        // Hapus notifikasi setelah 5 detik
        setTimeout(() => {
            if (notification.parentNode) {
                notification.remove();
            }
        }, 5000);
    }
    
    // Toggle tampilan detail pembayaran
    document.addEventListener('DOMContentLoaded', function() {
        console.log('Halaman checkout dimuat');
        
        const paymentMethod = document.querySelectorAll('input[name="payment_method"]');
        const emoneyDetails = document.getElementById('emoneyDetails');
        
        // Tampilkan detail pembayaran berdasarkan metode yang dipilih
        function updatePaymentDetails() {
            const selectedMethod = document.querySelector('input[name="payment_method"]:checked').value;
            if (selectedMethod === 'e-wallet') {
                emoneyDetails.classList.remove('hidden');
            } else {
                emoneyDetails.classList.add('hidden');
            }
        }
        
        // Update tampilan saat metode pembayaran berubah
        paymentMethod.forEach(method => {
            method.addEventListener('change', updatePaymentDetails);
        });
        
        // Inisialisasi tampilan awal
        updatePaymentDetails();
        
        paymentMethod.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'emoney') {
                    emoneyDetails.classList.remove('hidden');
                } else {
                    emoneyDetails.classList.add('hidden');
                }
            });
        });
    });
    
    // Fungsi untuk menampilkan alert
    function showAlert(type, message) {
        console.log('Showing alert:', type, message);
        
        // Hapus alert yang sudah ada
        const existingAlert = document.querySelector('.alert-message');
        if (existingAlert) {
            existingAlert.remove();
        }
        
        // Buat elemen alert baru
        const alertDiv = document.createElement('div');
        alertDiv.className = `alert-message fixed top-4 right-4 p-4 rounded-lg shadow-lg z-50 ${
            type === 'error' ? 'bg-red-100 text-red-700' : 'bg-green-100 text-green-700'
        }`;
        
        alertDiv.innerHTML = `
            <div class="flex items-center">
                <i class="fas ${type === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle'} mr-2"></i>
                <span>${message}</span>
                <button class="ml-4 text-gray-500 hover:text-gray-700">
                    <i class="fas fa-times"></i>
                </button>
            </div>
        `;
        
        // Tambahkan event listener untuk tombol close
        const closeBtn = alertDiv.querySelector('button');
        closeBtn.addEventListener('click', () => {
            alertDiv.remove();
        });
        
        document.body.appendChild(alertDiv);
        
        // Hapus alert setelah 5 detik
        setTimeout(() => {
            if (alertDiv.parentNode) {
                alertDiv.remove();
            }
        }, 5000);
        
        return alertDiv;
    }

    // Pastikan kode dijalankan setelah DOM selesai dimuat
    // Fungsi untuk menampilkan pesan error
    function showError(message) {
        const errorDiv = document.createElement('div');
        errorDiv.className = 'bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded relative mb-4';
        errorDiv.role = 'alert';
        errorDiv.innerHTML = `
            <span class="block sm:inline">${message}</span>
            <span class="absolute top-0 bottom-0 right-0 px-4 py-3" onclick="this.parentElement.remove()">
                <svg class="fill-current h-6 w-6 text-red-500" role="button" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                    <title>Tutup</title>
                    <path d="M14.348 14.849a1.2 1.2 0 0 1-1.697 0L10 11.819l-2.651 3.029a1.2 1.2 0 1 1-1.697-1.697l2.758-3.15-2.759-3.152a1.2 1.2 0 1 1 1.697-1.697L10 8.183l2.651-3.031a1.2 1.2 0 1 1 1.697 1.697l-2.758 3.152 2.758 3.15a1.2 1.2 0 0 1 0 1.698z"/>
                </svg>
            </span>
        `;
        
        const container = document.getElementById('errorContainer');
        container.innerHTML = '';
        container.appendChild(errorDiv);
        
        // Auto-hide setelah 5 detik
        setTimeout(() => {
            errorDiv.remove();
        }, 5000);
    }
    
    // Fungsi untuk menampilkan loading state
    function setLoading(isLoading) {
        const submitButton = document.getElementById('submitButton');
        const submitText = document.getElementById('submitText');
        const submitSpinner = document.getElementById('submitSpinner');
        
        if (!submitButton || !submitText || !submitSpinner) {
            console.error('Elemen tombol submit tidak ditemukan');
            return;
        }
        
        if (isLoading) {
            submitButton.disabled = true;
            submitText.classList.add('invisible');
            submitSpinner.classList.remove('hidden');
        } else {
            submitButton.disabled = false;
            submitText.classList.remove('invisible');
            submitSpinner.classList.add('hidden');
        }
    }
    
    // Inisialisasi event listener untuk radio button pembayaran
    function initPaymentMethodToggles() {
        const paymentMethodRadios = document.querySelectorAll('input[name="payment_method"]');
        const emoneyDetails = document.getElementById('emoneyDetails');
        
        if (!emoneyDetails) {
            console.error('Elemen detail pembayaran tidak ditemukan');
            return;
        }
        
        paymentMethodRadios.forEach(radio => {
            radio.addEventListener('change', function() {
                if (this.value === 'emoney' || this.value === 'transfer') {
                    emoneyDetails.classList.remove('hidden');
                } else {
                    emoneyDetails.classList.add('hidden');
                }
            });
        });
    }
        
        // Fungsi untuk menampilkan error
        function showError(message) {
            errorContainer.innerHTML = `
                <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-4" role="alert">
                    <p>${message}</p>
                </div>
            `;
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
        
        // Validasi form
        function validateForm() {
            let isValid = true;
            const requiredFields = checkoutForm.querySelectorAll('[required]');
            
            requiredFields.forEach(field => {
                if (!field.value.trim()) {
                    isValid = false;
                    field.classList.add('border-red-500');
                } else {
                    field.classList.remove('border-red-500');
                }
            });
            
            return isValid;
        }
        
    // Inisialisasi form checkout
    function initCheckoutForm() {
        const checkoutForm = document.getElementById('checkoutForm');
        
        if (!checkoutForm) {
            console.error('Form checkout tidak ditemukan');
            return;
        }
        
        const errorContainer = document.createElement('div');
        errorContainer.id = 'errorContainer';
        checkoutForm.prepend(errorContainer);
        
        // Submit form
        checkoutForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            console.log('Form checkout disubmit');
            
            if (isSubmitting) {
                console.log('Sedang memproses, harap tunggu...');
                return;
            }
            
            const submitButton = document.getElementById('submitButton');
            const submitText = document.getElementById('submitText');
            const submitSpinner = document.getElementById('submitSpinner');
            
            if (!submitButton || !submitText || !submitSpinner) {
                showError('Gagal memproses form. Silakan refresh halaman.');
                return;
            }
            
            if (!validateForm()) {
                showError('Harap isi semua field yang diperlukan');
                return;
            }
            
            isSubmitting = true;
            submitButton.disabled = true;
            submitText.textContent = 'Memproses...';
            if (submitSpinner) submitSpinner.classList.remove('hidden');
            if (errorContainer) errorContainer.innerHTML = '';
            
            try {
                const formData = new FormData(checkoutForm);
                console.log('Mengirim data ke server...');
                
                const response = await fetch('process_checkout.php', {
                    method: 'POST',
                    body: formData,
                    credentials: 'same-origin',
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json'
                    }
                });
                
                // Tangkap response sebagai teks terlebih dahulu
                const responseText = await response.text();
                
                // Cek jika response kosong
                if (!responseText.trim()) {
                    throw new Error('Tidak ada respons dari server');
                }
                
                // Coba parse JSON
                let data;
                try {
                    data = JSON.parse(responseText);
                    console.log('Response dari server:', data);
                } catch (e) {
                    // Jika gagal parsing, cek jika ini adalah redirect
                    const redirectMatch = responseText.match(/"redirect"\s*:\s*"([^"]+)"/i);
                    if (redirectMatch && redirectMatch[1]) {
                        console.log('Mengarahkan ke:', redirectMatch[1]);
                        window.location.href = redirectMatch[1];
                        return;
                    }
                    
                    console.error('Gagal parsing JSON. Response:', responseText);
                    throw new Error('Format respons tidak valid dari server. Silakan coba lagi.');
                }
                
                // Cek jika ada error dari server
                if (!response.ok) {
                    const errorMsg = data.message || `HTTP error! status: ${response.status}`;
                    console.error('Error dari server:', errorMsg);
                    throw new Error(errorMsg);
                }
                
                // Validasi data yang diperlukan
                if (!data || typeof data !== 'object') {
                    throw new Error('Format data tidak valid');
                }

                if (data.success) {
                    // Jika pembayaran transfer, arahkan ke halaman konfirmasi pembayaran
                    const paymentMethod = document.querySelector('input[name="payment_method"]:checked').value;
                    if (paymentMethod === 'transfer' || paymentMethod === 'emoney') {
                        window.location.href = `payment_confirmation.php?order_id=${data.order_id}`;
                    } else {
                        // Untuk metode pembayaran lain, langsung ke halaman sukses
                        window.location.href = `order_success.php?order_id=${data.order_id}`;
                    }
                } else {
                    throw new Error(data.message || 'Terjadi kesalahan. Silakan coba lagi.');
                }
            } catch (error) {
                console.error('Error:', error);
                
                // Default error message
                let errorMessage = 'Terjadi kesalahan. Silakan coba lagi.';
                
                // Tentukan pesan error yang sesuai
                if (error.name === 'SyntaxError') {
                    errorMessage = 'Terjadi kesalahan pada format data. Silakan coba lagi atau hubungi admin.';
                } else if (error.message.includes('Failed to fetch')) {
                    errorMessage = 'Tidak dapat terhubung ke server. Periksa koneksi internet Anda.';
                } else if (error.message.includes('NetworkError')) {
                    errorMessage = 'Gagal terhubung ke server. Periksa koneksi internet Anda dan coba lagi.';
                } else if (error.message) {
                    // Bersihkan pesan error dari karakter yang tidak diinginkan
                    errorMessage = error.message
                        .replace(/^Error: /, '')
                        .replace(/\.+$/, '');
                }
                
                showError(errorMessage);
                
                // Log error ke console untuk debugging
                if (error.stack) {
                    console.error('Stack trace:', error.stack);
                }
                
                // Reset state
                const submitButton = document.getElementById('submitButton');
                const submitText = document.getElementById('submitText');
                const submitSpinner = document.getElementById('submitSpinner');
                
                if (submitButton && submitText && submitSpinner) {
                    isSubmitting = false;
                    submitButton.disabled = false;
                    submitText.textContent = 'Pesan Sekarang';
                    submitSpinner.classList.add('hidden');
                }
                
                // Reset button state
                submitButton.disabled = false;
                submitButton.innerHTML = 'Bayar Sekarang';
                
                // Tampilkan tombol untuk melihat error lebih detail
                const errorContainer = document.getElementById('errorContainer');
                if (errorContainer) {
                    const debugBtn = document.createElement('button');
                    debugBtn.className = 'mt-2 text-sm text-red-600 underline';
                    debugBtn.textContent = 'Lihat detail error';
                    debugBtn.onclick = () => {
                        alert('Detail Error: ' + (error.stack || error.message));
                    };
                    
                    errorContainer.appendChild(document.createElement('br'));
                    errorContainer.appendChild(debugBtn);
                }
            }
        });
    }
    
    // Inisialisasi saat DOM siap
    document.addEventListener('DOMContentLoaded', function() {
        console.log('DOM dimuat, menginisialisasi form...');
        try {
            // Inisialisasi komponen
            initPaymentMethodToggles();
            initCheckoutForm();
            
            // Tambahkan event listener untuk input
            const form = document.getElementById('checkoutForm');
            if (form) {
                const inputs = form.querySelectorAll('input, textarea');
                inputs.forEach(input => {
                    input.addEventListener('input', function() {
                        this.classList.remove('border-red-500');
                    });
                });
            }
            
            console.log('Inisialisasi form selesai');
        } catch (error) {
            console.error('Kesalahan saat inisialisasi:', error);
        }
    });
    
    // Tampilkan pesan error dari session PHP jika ada
    <?php if (isset($_SESSION['error_message'])): ?>
    document.addEventListener('DOMContentLoaded', function() {
        showError('<?php echo addslashes($_SESSION['error_message']); ?>');
        <?php unset($_SESSION['error_message']); ?>
    });
    <?php endif; ?>
    
    // Fungsi untuk memformat input nomor telepon
    function formatPhoneNumber(input) {
        // Hanya angka yang diizinkan
        let value = input.value.replace(/\D/g, '');
        
        // Batasi panjang nomor telepon
        if (value.length > 15) {
            value = value.substring(0, 15);
        }
        
        input.value = value;
    }
    
    // Tambahkan event listener untuk memformat nomor telepon
    document.addEventListener('DOMContentLoaded', function() {
        const phoneInput = document.querySelector('input[name="customer_phone"]');
        if (phoneInput) {
            phoneInput.addEventListener('input', function() {
                formatPhoneNumber(this);
            });
        }
    });
    </script>
</body>
</html>
