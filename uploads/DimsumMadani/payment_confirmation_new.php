<?php
session_start();
require_once 'includes/auth_check.php';
require_once 'config/database.php';

// Inisialisasi variabel
$error = '';
$success = '';
$order = [];

// Validasi order_id
if (!isset($_GET['order_id']) || !is_numeric($_GET['order_id'])) {
    $_SESSION['error_message'] = 'ID Pesanan tidak valid';
    header('Location: my_orders.php');
    exit();
}

$order_id = (int)$_GET['order_id'];
$user_id = $_SESSION['user_id'];

// Koneksi database
$database = new Database();
$conn = $database->getConnection();

try {
    // Dapatkan detail pesanan
    $stmt = $conn->prepare("
        SELECT o.*, 
               CASE 
                   WHEN o.payment_method = 'cod' THEN 'Bayar di Tempat (COD)'
                   WHEN o.payment_method = 'transfer' THEN 'Transfer Bank'
                   ELSE o.payment_method 
               END as payment_method_display,
               DATE_FORMAT(o.created_at, '%d %M %Y %H:%i') as order_date
        FROM orders o 
        WHERE o.id = ? AND o.user_id = ?
    
    ");
    $stmt->execute([$order_id, $user_id]);
    $order = $stmt->fetch(PDO::FETCH_ASS);
    
    if (!$order) {
        throw new Exception('Pesanan tidak ditemukan');
    }
    
    // Jika sudah melakukan pembayaran, redirect ke halaman sukses
    if ($order['payment_status'] === 'paid' || $order['payment_status'] === 'pending_verification') {
        header('Location: order_success.php?order_id=' . $order_id);
        exit();
    }
    
    // Proses upload bukti pembayaran jika form disubmit
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Validasi CSRF token
        if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== ($_SESSION['csrf_token'] ?? '')) {
            throw new Exception('Token keamanan tidak valid');
        }
        
        // Validasi file upload
        if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] !== UPLOAD_ERR_OK) {
            throw new Exception('Silakan pilih file bukti pembayaran');
        }
        
        $file = $_FILES['payment_proof'];
        $file_name = $file['name'];
        $file_tmp = $file['tmp_name'];
        $file_size = $file['size'];
        $file_error = $file['error'];
        
        // Validasi ukuran file (maks 2MB)
        $max_size = 2 * 1024 * 1024; // 2MB
        if ($file_size > $max_size) {
            throw new Exception('Ukuran file terlalu besar. Maksimal 2MB');
        }
        
        // Validasi tipe file
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg', 'application/pdf'];
        $file_info = finfo_open(FILEINFO_MIME_TYPE);
        $file_mime = finfo_file($file_info, $file_tmp);
        finfo_close($file_info);
        
        if (!in_array($file_mime, $allowed_types)) {
            throw new Exception('Format file tidak didukung. Gunakan JPG, PNG, atau PDF');
        }
        
        // Generate nama file unik
        $file_ext = pathinfo($file_name, PATHINFO_EXTENSION);
        $new_filename = 'payment_' . $order_id . '_' . time() . '.' . $file_ext;
        $upload_dir = 'uploads/payments/';
        
        // Buat direktori jika belum ada
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $target_file = $upload_dir . $new_filename;
        
        // Pindahkan file ke direktori upload
        if (move_uploaded_file($file_tmp, $target_file)) {
            // Update status pesanan di database
            $stmt = $conn->prepare("
                UPDATE orders 
                SET payment_status = 'pending_verification',
                    payment_proof = ?,
                    updated_at = NOW()
                WHERE id = ? AND user_id = ?
            ");
            $stmt->execute([$target_file, $order_id, $user_id]);
            
            // Set pesan sukses
            $success = 'Bukti pembayaran berhasil diunggah. Pesanan Anda akan segera diproses setelah verifikasi.';
            
            // Redirect ke halaman sukses
            header('Location: order_success.php?order_id=' . $order_id);
            exit();
        } else {
            throw new Exception('Gagal mengunggah file. Silakan coba lagi.');
        }
    }
    
} catch (Exception $e) {
    $error = $e->getMessage();
}

// Generate CSRF token jika belum ada
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Konfirmasi Pembayaran - Dimsum Madani</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        .file-upload {
            position: relative;
            display: inline-block;
            width: 100%;
        }
        .file-upload__label {
            display: block;
            padding: 1rem;
            background: #f3f4f6;
            border: 2px dashed #d1d5db;
            border-radius: 0.5rem;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
        }
        .file-upload__label:hover {
            background: #e5e7eb;
            border-color: #9ca3af;
        }
        .file-upload__input {
            position: absolute;
            left: 0;
            top: 0;
            right: 0;
            bottom: 0;
            width: 100%;
            opacity: 0;
            cursor: pointer;
        }
        #preview {
            display: none;
            margin-top: 1rem;
        }
        #preview img, #preview a {
            max-width: 100%;
            border-radius: 0.5rem;
        }
        .bank-logo {
            width: 40px;
            height: 40px;
            object-fit: contain;
            margin-right: 1rem;
        }
        .bank-info {
            display: flex;
            align-items: center;
            padding: 1rem;
            background: #f9fafb;
            border-radius: 0.5rem;
            margin-bottom: 1rem;
        }
    </style>
</head>
<body class="bg-gray-50">
    <!-- Header -->
    <?php include 'includes/header.php'; ?>
    
    <div class="min-h-screen bg-gray-50 py-8 px-4">
        <div class="max-w-4xl mx-auto">
            <!-- Breadcrumb -->
            <nav class="mb-6 text-sm">
                <ol class="flex items-center space-x-2 text-gray-600">
                    <li><a href="index.php" class="hover:text-blue-600">Beranda</a></li>
                    <li><span class="mx-2">/</span></li>
                    <li><a href="my_orders.php" class="hover:text-blue-600">Pesanan Saya</a></li>
                    <li><span class="mx-2">/</span></li>
                    <li class="text-gray-400">Konfirmasi Pembayaran</li>
                </ol>
            </nav>
            
            <div class="bg-white rounded-xl shadow-md overflow-hidden">
                <!-- Header -->
                <div class="bg-blue-600 text-white px-6 py-4">
                    <h1 class="text-2xl font-bold">Konfirmasi Pembayaran</h1>
                    <p class="text-blue-100">Lengkapi pembayaran untuk pesanan Anda</p>
                </div>
                
                <div class="p-6">
                    <?php if ($error): ?>
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-exclamation-circle text-red-500 mt-1"></i>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-red-700"><?php echo htmlspecialchars($error); ?></p>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Informasi Pesanan -->
                    <div class="bg-blue-50 p-4 rounded-lg mb-6">
                        <h2 class="text-lg font-semibold text-gray-800 mb-3">Informasi Pesanan</h2>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <p class="text-sm text-gray-600">Nomor Pesanan</p>
                                <p class="font-medium"><?php echo htmlspecialchars($order['order_number']); ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Tanggal Pesanan</p>
                                <p class="font-medium"><?php echo $order['order_date']; ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Metode Pembayaran</p>
                                <p class="font-medium"><?php echo htmlspecialchars($order['payment_method_display']); ?></p>
                            </div>
                            <div>
                                <p class="text-sm text-gray-600">Total Pembayaran</p>
                                <p class="text-lg font-bold text-blue-600">Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Instruksi Pembayaran -->
                    <div class="mb-8">
                        <h2 class="text-lg font-semibold text-gray-800 mb-3">Instruksi Pembayaran</h2>
                        <div class="bg-white border border-gray-200 rounded-lg p-4">
                            <div class="flex items-start">
                                <div class="flex-shrink-0 mt-1">
                                    <div class="bg-blue-100 p-2 rounded-full">
                                        <i class="fas fa-university text-blue-600"></i>
                                    </div>
                                </div>
                                <div class="ml-4">
                                    <h3 class="font-medium text-gray-900">Transfer Bank</h3>
                                    <div class="mt-1 text-sm text-gray-600 space-y-1">
                                        <p>Silakan transfer ke rekening berikut:</p>
                                        <div class="bg-gray-50 p-3 rounded-md mt-2">
                                            <div class="flex items-center mb-2">
                                                <img src="assets/images/bca.png" alt="BCA" class="h-8 mr-2">
                                                <div>
                                                    <p class="font-medium">Bank Central Asia (BCA)</p>
                                                    <p class="text-sm text-gray-600">a.n. DIMSUM MADANI</p>
                                                </div>
                                            </div>
                                            <div class="mt-2">
                                                <p class="text-sm">Nomor Rekening:</p>
                                                <p class="font-mono text-lg font-bold">123 456 7890</p>
                                            </div>
                                            <div class="mt-2">
                                                <p class="text-sm">Jumlah Transfer:</p>
                                                <p class="text-xl font-bold text-blue-600">Rp <?php echo number_format($order['total'], 0, ',', '.'); ?></p>
                                            </div>
                                        </div>
                                        <p class="mt-2 text-sm">Setelah melakukan pembayaran, silakan unggah bukti transfer pada form di bawah ini.</p>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Upload Bukti Pembayaran -->
                    <div>
                        <h2 class="text-lg font-semibold text-gray-800 mb-3">Upload Bukti Pembayaran</h2>
                        <div class="bg-white border border-gray-200 rounded-lg p-6">
                            <form action="" method="POST" enctype="multipart/form-data" class="space-y-4">
                                <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                                
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Unggah Bukti Transfer</label>
                                    <p class="text-sm text-gray-500 mb-3">Format: JPG, PNG, atau PDF (maks. 2MB)</p>
                                    
                                    <div class="file-upload">
                                        <label for="payment_proof" class="file-upload__label">
                                            <i class="fas fa-upload mr-2"></i>
                                            <span id="file-name">Pilih File</span>
                                        </label>
                                        <input type="file" name="payment_proof" id="payment_proof" class="file-upload__input" accept="image/*,.pdf" required>
                                    </div>
                                    
                                    <div id="preview" class="mt-4">
                                        <p class="text-sm text-gray-600 mb-2">Pratinjau:</p>
                                        <div class="border border-gray-200 rounded-lg p-4 inline-block">
                                            <img id="image-preview" src="#" alt="Pratinjau Gambar" class="max-h-48 mx-auto">
                                            <a id="file-preview" href="#" target="_blank" class="text-blue-600 hover:underline hidden">Lihat File</a>
                                        </div>
                                    </div>
                                </div>
                                
                                <div class="mt-6">
                                    <button type="submit" class="w-full bg-blue-600 text-white py-3 px-4 rounded-lg hover:bg-blue-700 transition duration-200 flex items-center justify-center">
                                        <i class="fas fa-paper-plane mr-2"></i>
                                        Kirim Bukti Pembayaran
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Tombol Kembali -->
            <div class="mt-6 text-center">
                <a href="my_orders.php" class="inline-flex items-center text-blue-600 hover:text-blue-800">
                    <i class="fas fa-arrow-left mr-2"></i>
                    Kembali ke Daftar Pesanan
                </a>
            </div>
        </div>
    </div>

    <script>
    // Preview file yang diupload
    document.getElementById('payment_proof').addEventListener('change', function(e) {
        const file = this.files[0];
        const preview = document.getElementById('preview');
        const imagePreview = document.getElementById('image-preview');
        const filePreview = document.getElementById('file-preview');
        const fileName = document.getElementById('file-name');
        
        if (file) {
            // Update nama file
            fileName.textContent = file.name;
            
            // Tampilkan preview
            preview.style.display = 'block';
            
            // Cek tipe file
            if (file.type.startsWith('image/')) {
                // Preview gambar
                const reader = new FileReader();
                reader.onload = function(e) {
                    imagePreview.src = e.target.result;
                    imagePreview.style.display = 'block';
                    filePreview.style.display = 'none';
                };
                reader.readAsDataURL(file);
            } else if (file.type === 'application/pdf') {
                // Preview PDF
                imagePreview.style.display = 'none';
                filePreview.style.display = 'inline-block';
                filePreview.textContent = 'Lihat PDF';
                filePreview.href = URL.createObjectURL(file);
            } else {
                // Format tidak didukung
                preview.innerHTML = '<p class="text-red-500">Format file tidak didukung untuk pratinjau</p>';
            }
        } else {
            preview.style.display = 'none';
        }
    });
    </script>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>
