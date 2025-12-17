# 🍽️ Dimsum Madani

> **Website Pemesanan Dimsum Online** dengan sistem manajemen admin untuk mengelola produk, pesanan, dan laporan penjualan.

Dimsum Madani merupakan aplikasi berbasis web yang dirancang untuk mendukung proses penjualan dimsum secara online, mulai dari pemesanan oleh pelanggan hingga pengelolaan operasional oleh admin. Proyek ini cocok digunakan sebagai **aplikasi UMKM**, **bahan portofolio**, maupun **pengembangan sistem e-commerce sederhana**.

---

## ✨ Fitur Utama

### 👤 Pelanggan

* Melihat katalog produk dimsum
* Registrasi & login akun
* Menambahkan produk ke keranjang belanja
* Melakukan pemesanan online
* Melacak status pesanan
* Upload bukti pembayaran

### 🛠️ Admin

* Login admin
* Manajemen produk (tambah, ubah, hapus)
* Manajemen kategori produk
* Mengelola & memproses pesanan masuk
* Melihat laporan penjualan
* Manajemen data pengguna

---

## ⚙️ Teknologi yang Digunakan

* **Backend**: PHP (Laravel)
* **Database**: MySQL
* **Frontend**: Blade Template, CSS, JavaScript
* **Package Manager**: Composer & NPM
* **Web Server**: Apache / Nginx

---

## 📋 Persyaratan Sistem

* PHP **7.4+**
* MySQL **5.7+**
* Composer
* Node.js & NPM
* Web Server (Apache / Nginx)

---

## 🚀 Instalasi & Konfigurasi

1. **Clone repository**

   ```bash
   git clone [url-repository]
   cd DimsumMadani
   ```

2. **Salin file environment**

   ```bash
   cp .env.example .env
   ```

3. **Install dependency PHP**

   ```bash
   composer install
   ```

4. **Generate application key**

   ```bash
   php artisan key:generate
   ```

5. **Buat database MySQL**

6. **Konfigurasi database di file `.env`**

   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=nama_database
   DB_USERNAME=root
   DB_PASSWORD=
   ```

7. **Jalankan migrasi & seeder**

   ```bash
   php artisan migrate --seed
   ```

8. **Generate symbolic link storage**

   ```bash
   php artisan storage:link
   ```

9. **Install dependency frontend**

   ```bash
   npm install
   npm run dev
   ```

10. **Jalankan server lokal**

    ```bash
    php artisan serve
    ```

---

## 🔐 Akun Default

### Admin

* **Email**: [newadmin@dimsummadani.com](mailto:newadmin@dimsummadani.com)
* **Password**: admin123

### User

* **Email**: [user@dimsummadani.com](mailto:user@dimsummadani.com)
* **Password**: user123

> ⚠️ **Catatan:** Segera ubah password setelah login pertama untuk keamanan.

---

## 🗂️ Struktur Direktori

```
DimsumMadani/
├── admin/              # Halaman admin
├── assets/             # File aset (CSS, JS, gambar)
├── config/             # File konfigurasi
├── includes/           # File include PHP
├── uploads/            # File hasil upload
└── index.php           # File utama aplikasi
```

---

## 📄 Lisensi

Proyek ini menggunakan lisensi **MIT**. Silakan gunakan, modifikasi, dan kembangkan sesuai kebutuhan.

---

## 📬 Kontak

Jika Anda memiliki pertanyaan, saran, atau ingin berkolaborasi, silakan hubungi pengembang melalui repository ini.

⭐ Jangan lupa beri **star** jika proyek ini bermanfaat!
