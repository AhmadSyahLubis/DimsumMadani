@echo off
echo Memulai proses update sistem...

:: Buat folder backup jika belum ada
if not exist "backup_old_files" (
    mkdir "backup_old_files"
)

:: Backup file lama
echo Mem-backup file lama...
if exist "cart.php" (
    move /Y "cart.php" "backup_old_files\cart_%date:~-4,4%%date:~-10,2%%date:~-7,2%_%time:~0,2%%time:~3,2%.php.bak"
)
if exist "checkout.php" (
    move /Y "checkout.php" "backup_old_files\checkout_%date:~-4,4%%date:~-10,2%%date:~-7,2%_%time:~0,2%%time:~3,2%.php.bak"
)
if exist "process_order.php" (
    move /Y "process_order.php" "backup_old_files\process_order_%date:~-4,4%%date:~-10,2%%date:~-7,2%_%time:~0,2%%time:~3,2%.php.bak"
)

:: Ganti nama file baru
echo Mengganti nama file baru...
if exist "cart_new.php" (
    rename "cart_new.php" "cart.php"
)
if exist "checkout_new.php" (
    rename "checkout_new.php" "checkout.php"
)
if exist "process_order_new.php" (
    rename "process_order_new.php" "process_order.php"
)

echo.
echo ====================================
echo Proses update file selesai!
echo ====================================
echo.
echo Langkah selanjutnya yang perlu dilakukan:
echo 1. Buka phpMyAdmin (http://localhost/phpmyadmin)
echo 2. Pilih database yang digunakan
echo 3. Buka tab "SQL"
echo 4. Buka file update_tables.sql di text editor
    dan salin isinya ke halaman SQL phpMyAdmin
echo 5. Klik "Go" untuk mengeksekusi perintah SQL
echo.
echo Setelah itu, silakan uji sistem:
echo 1. Tambahkan produk ke keranjang
echo 2. Lakukan checkout
echo 3. Selesaikan pembayaran
echo 4. Periksa di admin panel

pause
