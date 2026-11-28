@echo off
chcp 65001 >nul
title SmartPark - Reset Database
cd /d "%~dp0.."
echo PERINGATAN: semua tiket & riwayat akan dihapus!
pause
php artisan migrate:fresh --seed
echo Database berhasil direset.
pause
