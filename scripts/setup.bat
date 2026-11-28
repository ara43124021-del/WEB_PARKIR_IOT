@echo off
chcp 65001 >nul
title SmartPark - Setup
cd /d "%~dp0.."

echo ============================================
echo   SmartPark - Instalasi Otomatis
echo ============================================
echo.

rem Tambahkan PHP XAMPP ke PATH bila belum tersedia
if exist "C:\xampp\php\php.exe" set "PATH=C:\xampp\php;%PATH%"
if exist "%~dp0..\tools\php82\php.exe" set "PATH=%~dp0..\tools\php82;%PATH%"

where php >nul 2>nul
if errorlevel 1 (
    echo [ERROR] PHP belum ada di PATH. Install XAMPP/Laravel Herd dulu.
    pause
    exit /b 1
)

if not exist .env (
    echo [1/5] Menyalin .env.example -^> .env
    copy .env.example .env >nul
) else (
    echo [1/5] File .env sudah ada, dilewati.
)

if exist vendor\autoload.php (
    echo [2/5] Folder vendor sudah ada, composer install dilewati.
) else (
    where composer >nul 2>nul
    if errorlevel 1 (
        echo [ERROR] Composer belum ada di PATH. Install dari getcomposer.org.
        pause
        exit /b 1
    )
    echo [2/5] composer install
    call composer install
)

echo [3/5] php artisan key:generate
call php artisan key:generate

echo [4/5] Pastikan database 'smartpark' sudah dibuat di MySQL!
echo       Buka http://localhost/phpmyadmin lalu buat database smartpark.
echo       Sesuaikan DB_USERNAME / DB_PASSWORD di file .env bila perlu.
echo.
pause

echo [5/5] php artisan migrate --seed
call php artisan migrate --seed

echo.
echo SELESAI. Jalankan: scripts\jalankan.bat
pause
