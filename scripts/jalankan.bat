@echo off
chcp 65001 >nul
title SmartPark - Server
cd /d "%~dp0.."

if exist "C:\xampp\php\php.exe" set "PATH=C:\xampp\php;%PATH%"
if exist "%~dp0..\tools\php82\php.exe" set "PATH=%~dp0..\tools\php82;%PATH%"

where php >nul 2>nul
if errorlevel 1 (
    echo [ERROR] PHP belum ada di PATH. Install XAMPP/Laravel Herd dulu.
    pause
    exit /b 1
)

echo Menjalankan SmartPark di http://127.0.0.1:8001
echo Untuk akses ESP8266, gunakan IP laptop Anda (lihat ipconfig).
echo.
php artisan serve --host 0.0.0.0 --port 8001 --no-reload
pause
