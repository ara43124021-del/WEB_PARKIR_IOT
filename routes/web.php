<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\KioskController;
use App\Http\Controllers\LoginController;
use App\Http\Controllers\TicketViewController;
use App\Http\Controllers\ExitViewController;
use Illuminate\Support\Facades\Route;

Route::get('/', [HomeController::class, 'index'])->name('home');
Route::get('/kios', [KioskController::class, 'index'])->name('kiosk');
Route::get('/tiket/{token}', [TicketViewController::class, 'show'])->name('tiket.show');
Route::get('/keluar', [ExitViewController::class, 'index'])->name('keluar');

Route::get('/login', [LoginController::class, 'showLoginForm'])->name('login')->middleware('guest');
Route::post('/login', [LoginController::class, 'login'])->name('login.store')->middleware('guest');
Route::post('/logout', [LoginController::class, 'logout'])->name('logout')->middleware('auth');

Route::middleware('auth')->prefix('admin')->name('admin.')->group(function () {
    Route::get('/', [AdminController::class, 'dashboard'])->name('dashboard');
    Route::get('/tiket', [AdminController::class, 'tickets'])->name('tickets');
    Route::get('/pengaturan', [AdminController::class, 'settings'])->name('settings');
});
