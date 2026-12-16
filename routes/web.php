<?php

use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AttendanceRecordController;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::middleware('auth')->group(function () {
    Route::get('/attendance', [AttendanceRecordController::class, 'attendance']);
    Route::post('/attendance', [AttendanceRecordController::class, 'store']);
    Route::get('/attendance/list', [AttendanceRecordController::class, 'index']);
    Route::get('/attendance/{id}', [AttendanceRecordController::class, 'show']);
    Route::post('/attendance/{id}', [AttendanceRecordController::class, 'correct']);

    Route::get('/stamp_correction_request/list', [ApplicationController::class, 'index']);
    Route::get('/application/{id}', [ApplicationController::class, 'show']);

    Route::post('/admin/logout', [AuthenticatedSessionController::class, 'destroy']);
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'create']);
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'store']);
});
