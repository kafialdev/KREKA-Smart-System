@echo off
setlocal
cd /d "%~dp0backend-laravel"
if exist "C:\Program Files\xampp\php\php.exe" set "PATH=C:\Program Files\xampp\php;%PATH%"
if exist "C:\xampp\php\php.exe" if not exist "C:\Program Files\xampp\php\php.exe" set "PATH=C:\xampp\php;%PATH%"
if not exist vendor\autoload.php (echo Jalankan SETUP_KREKA.cmd terlebih dahulu. & pause & exit /b 1)
if not exist .env (echo Jalankan SETUP_KREKA.cmd terlebih dahulu. & pause & exit /b 1)
php artisan config:clear || goto gagal
php tools\check.php || goto gagal
echo Customer: http://127.0.0.1:5180/
echo Admin:    http://127.0.0.1:5180/admin
echo API:      http://127.0.0.1:5180/api/v1/health
php artisan serve --host=127.0.0.1 --port=5180
pause
exit /b 0
:gagal
echo Cek pesan error di atas. Tidak ada perpindahan otomatis ke PHP native.
pause
exit /b 1
