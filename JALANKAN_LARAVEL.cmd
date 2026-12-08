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
set "KREKA_TEMP=%CD%\storage\php-temp"
set "KREKA_LOG=%CD%\storage\logs\php-error.log"

if not exist "%KREKA_TEMP%" mkdir "%KREKA_TEMP%"
if not exist "storage\logs" mkdir "storage\logs"

cd public

php -d "sys_temp_dir=%KREKA_TEMP%" -d "upload_tmp_dir=%KREKA_TEMP%" -d "display_errors=Off" -d "display_startup_errors=Off" -d "log_errors=On" -d "error_log=%KREKA_LOG%" -S 127.0.0.1:5180 -t . "..\vendor\laravel\framework\src\Illuminate\Foundation\resources\server.php"
pause
exit /b 0
:gagal
echo Cek pesan error di atas. Tidak ada perpindahan otomatis ke PHP native.
pause
exit /b 1
