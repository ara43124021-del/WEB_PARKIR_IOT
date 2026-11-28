<?php

use App\Http\Controllers\Api\DeviceController;
use App\Http\Controllers\Api\ExitController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SlotController;
use App\Http\Controllers\Api\StatsController;
use App\Http\Controllers\Api\TicketController;
use Illuminate\Support\Facades\Route;

/*
| Endpoint ini mengikuti Tabel L4.3 proposal.
| Semua respons berformat JSON: { "ok": boolean, ... }
*/

Route::post('/device/sync', [DeviceController::class, 'sync']);
Route::get('/device/status', [DeviceController::class, 'status']);

Route::get('/slots', [SlotController::class, 'index']);

Route::get('/tickets', [TicketController::class, 'index']);
Route::post('/tickets', [TicketController::class, 'store']);
Route::get('/tickets/{token}', [TicketController::class, 'show']);
Route::post('/tickets/{id}/pay', [TicketController::class, 'pay']);

Route::post('/exit/scan', [ExitController::class, 'scan']);

Route::get('/settings', [SettingController::class, 'index']);
Route::put('/settings', [SettingController::class, 'update']);

Route::get('/stats', [StatsController::class, 'index']);
