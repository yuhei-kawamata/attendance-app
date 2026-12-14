<?php

use App\Http\Controllers\AttendanceRecordController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::middleware('auth')->group(function () {
    Route::get('/attendance', [AttendanceRecordController::class, 'attendance']);
    Route::post('/attendance', [AttendanceRecordController::class, 'store']);
    Route::get('/admin/attendance', [AttendanceRecordController::class, 'adminIndex']);
    Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy']);
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'create']);
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'store']);
});
