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
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$order) {
        throw new Exception('Pesanan tidak ditemukan');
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
            $_SESSION['success_message'] = $success;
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


if (!$order) {
    header('Location: my_orders.php?status=error&message=Pesanan+tidak+ditemukan');
    exit;
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate file upload
        if (!isset($_FILES['payment_proof']) || $_FILES['payment_proof']['error'] === UPLOAD_ERR_NO_FILE) {
            throw new Exception('Harap unggah bukti pembayaran');
        }

        $file = $_FILES['payment_proof'];
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 2 * 1024 * 1024; // 2MB

        // Validate file type
        if (!in_array($file['type'], $allowed_types)) {
            throw new Exception('Format file tidak didukung. Gunakan JPG, JPEG, atau PNG');
        }

        // Validate file size
        if ($file['size'] > $max_size) {
            throw new Exception('Ukuran file terlalu besar. Maksimal 2MB');
        }

        // Create uploads directory if not exists
        $upload_dir = 'uploads/payments/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }

        // Generate unique filename
        $file_extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $filename = 'payment_' . time() . '_' . uniqid() . '.' . $file_extension;
        $target_path = $upload_dir . $filename;

        // Move uploaded file
        if (!move_uploaded_file($file['tmp_name'], $target_path)) {
            throw new Exception('Gagal mengunggah file. Silakan coba lagi.');
        }

        // Update order status and save payment proof
        $update_query = "UPDATE orders 
                        SET payment_status = 'processing',
                            payment_proof = :payment_proof,
                            payment_date = NOW(),
                            updated_at = NOW()
                        WHERE id = :order_id AND user_id = :user_id";

        $stmt = $conn->prepare($update_query);
        $stmt->bindParam(':payment_proof', $filename);
        $stmt->bindParam(':order_id', $order_id);
        $stmt->bindParam(':user_id', $user_id);
        
        if (!$stmt->execute()) {
            throw new Exception('Gagal memperbarui status pembayaran');
        }

        // Redirect with success message
        header('Location: my_orders.php?status=success&message=Bukti+pembayaran+berhasil+diunggah.+Admin+akan+memverifikasi+pembayaran+Anda+dalam+1x24+jam');
        exit;

    } catch (Exception $e) {
        $error = $e->getMessage();
    }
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
        }
        .file-upload__label {
            display: block;
            padding: 1em 2em;
            color: #fff;
            background: #3B82F6;
            border-radius: 0.5em;
            transition: background 0.3s;
            cursor: pointer;
            text-align: center;
        }
        .file-upload__input {
            position: absolute;
            left: 0;
            top: 0;
            right: 0;
            bottom: 0;
            font-size: 1;
            width: 100%;
            height: 100%;
            opacity: 0;
            cursor: pointer;
        }
        .file-upload__label:hover {
            background: #2563EB;
        }
        #preview {
            max-width: 100%;
            margin-top: 1rem;
            display: none;
        }
        #preview img, #preview a {
            max-width: 100%;
            border-radius: 0.5rem;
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
                    <?php if (isset($error)): ?>
                        <div class="bg-red-50 border-l-4 border-red-500 p-4 mb-6 rounded">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <svg class="h-5 w-5 text-red-500" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zM8.707 7.293a1 1 0 00-1.414 1.414L8.586 10l-1.293 1.293a1 1 0 101.414 1.414L10 11.414l1.293 1.293a1 1 0 001.414-1.414L11.414 10l1.293-1.293a1 1 0 00-1.414-1.414L10 8.586 8.707 7.293z" clip-rule="evenodd" />
    <!-- Main Content -->
    <div class="max-w-3xl mx-auto px-4 py-8">
        <h1 class="text-2xl font-bold mb-6">Konfirmasi Pembayaran</h1>
        
        <?php if (isset($error)): ?>
            <div class="bg-red-100 border-l-4 border-red-500 text-red-700 p-4 mb-6" role="alert">
                <p><?php echo htmlspecialchars($error); ?></p>
            </div>
        <?php endif; ?>

        <div class="bg-white shadow overflow-hidden sm:rounded-lg">
            <div class="px-4 py-5 sm:px-6">
                <h3 class="text-lg leading-6 font-medium text-gray-900">
                    Pesanan #<?php echo htmlspecialchars($order['order_number']); ?>
                </h3>
                <p class="mt-1 max-w-2xl text-sm text-gray-500">
                    Total Pembayaran: <span class="font-semibold">Rp <?php echo number_format($order['total_amount'], 0, ',', '.'); ?></span>
                </p>
            </div>
            <div class="border-t border-gray-200 px-4 py-5 sm:p-0">
                <div class="px-4 py-4 sm:px-6">
                    <form action="" method="POST" enctype="multipart/form-data" class="space-y-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">
                                Unggah Bukti Pembayaran
                            </label>
                            <div class="mt-1 flex justify-center px-6 pt-5 pb-6 border-2 border-gray-300 border-dashed rounded-md">
                                <div class="space-y-1 text-center">
                                    <svg class="mx-auto h-12 w-12 text-gray-400" stroke="currentColor" fill="none" viewBox="0 0 48 48" aria-hidden="true">
                                        <path d="M28 8H12a4 4 0 00-4 4v20m32-12v8m0 0v8a4 4 0 01-4 4H12a4 4 0 01-4-4v-4m32-4l-3.172-3.172a4 4 0 00-5.656 0L28 28M8 32l9.172-9.172a4 4 0 015.656 0L28 28m0 0l4 4m4-24h8m-4-4v8m-12 4h.02" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" />
                                    </svg>
                                    <div class="flex text-sm text-gray-600">
                                        <label for="payment_proof" class="relative cursor-pointer bg-white rounded-md font-medium text-indigo-600 hover:text-indigo-500 focus-within:outline-none">
                                            <span>Unggah file</span>
                                            <input id="payment_proof" name="payment_proof" type="file" class="sr-only" accept="image/*" required>
                                        </label>
                                        <p class="pl-1">atau drag and drop</p>
                                    </div>
                                    <p class="text-xs text-gray-500">
                                        PNG, JPG, JPEG (maks. 2MB)
                                    </p>
                                </div>
                            </div>
                            <p class="mt-2 text-sm text-gray-500">
                                Pastikan bukti pembayaran terlihat jelas dan sesuai dengan nominal yang tertera.
                            </p>
                        </div>

                        <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4">
                            <div class="flex">
                                <div class="flex-shrink-0">
                                    <i class="fas fa-info-circle text-yellow-500"></i>
                                </div>
                                <div class="ml-3">
                                    <p class="text-sm text-yellow-700">
                                        Setelah mengunggah bukti pembayaran, admin akan memverifikasi pembayaran Anda dalam 1x24 jam. 
                                        Status pembayaran dapat dilihat di halaman <a href="my_orders.php" class="font-medium underline">Pesanan Saya</a>.
                                    </p>
                                </div>
                            </div>
                        </div>

                        <div class="pt-5">
                            <div class="flex justify-end">
                                <a href="my_orders.php" class="bg-white py-2 px-4 border border-gray-300 rounded-md shadow-sm text-sm font-medium text-gray-700 hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500">
                                    Batal
                                </a>
                                <button type="submit" class="ml-3 inline-flex justify-center py-2 px-4 border border-transparent shadow-sm text-sm font-medium rounded-md text-white bg-green-600 hover:bg-green-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-green-500">
                                    Konfirmasi Pembayaran
                                </button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
    // Preview image before upload
    document.getElementById('payment_proof').addEventListener('change', function(e) {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.createElement('img');
                preview.src = e.target.result;
                preview.className = 'mt-2 max-h-48 mx-auto';
                
                const previewContainer = document.querySelector('.space-y-1');
                const existingPreview = previewContainer.querySelector('img');
                if (existingPreview) {
                    previewContainer.replaceChild(preview, existingPreview);
                } else {
                    previewContainer.appendChild(preview);
                }
            }
            reader.readAsDataURL(file);
        }
    });
    </script>
</body>
</html>
