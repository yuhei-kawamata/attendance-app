<?php

use App\Http\Controllers\AttendanceRecordController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::middleware('auth')->group(function () {
    // ログイン機能チェック用の仮ルート　要修正
    Route::get('/attendance', [AttendanceRecordController::class, 'index']);
    Route::get('/admin/attendance', [AttendanceRecordController::class, 'adminIndex']);
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'create']);
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'store']);
    Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy']);
});
