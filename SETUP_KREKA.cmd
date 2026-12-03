@echo off
setlocal
cd /d "%~dp0backend-laravel"
if exist "C:\Program Files\xampp\php\php.exe" set "PATH=C:\Program Files\xampp\php;%PATH%"
if exist "C:\xampp\php\php.exe" if not exist "C:\Program Files\xampp\php\php.exe" set "PATH=C:\xampp\php;%PATH%"
where php >nul 2>&1 || (echo PHP tidak ditemukan. & goto gagal)
where composer >nul 2>&1 || (echo Composer tidak ditemukan. & goto gagal)
php -v || goto gagal
if not exist .env copy .env.example .env >nul
call composer validate --no-check-publish || goto gagal
call composer install --no-interaction || goto gagal
php artisan config:clear || goto gagal
php tools\check.php --init || goto gagal
php artisan config:clear || goto gagal
php artisan migrate --force || goto gagal
php tools\check.php || goto gagal
echo.
echo Instalasi Laravel selesai. Jalankan JALANKAN_LARAVEL.cmd.
pause
exit /b 0
:gagal
echo Instalasi berhenti pada error di atas. Database lama tidak dihapus.
pause
exit /b 1
