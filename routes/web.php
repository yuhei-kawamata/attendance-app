<?php

use App\Http\Controllers\AdminApplicationController;
use App\Http\Controllers\AdminAttendanceController;
use App\Http\Controllers\AdminStaffController;
use App\Http\Controllers\ApplicationController;
use App\Http\Controllers\AttendanceRecordController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::middleware('auth')->group(function () {
    Route::get('/attendance', [AttendanceRecordController::class, 'attendance']);
    Route::post('/attendance', [AttendanceRecordController::class, 'store']);
    Route::get('/attendance/list', [AttendanceRecordController::class, 'index']);

    Route::get('/attendance/detail/{id}', [AttendanceRecordController::class, 'show']);
    Route::post('/attendance/detail/{id}', [AttendanceRecordController::class, 'correct']);

    Route::get('/attendance/{id}', function (Request $request, string $id) {
        if ($request->user()?->admin_status) {
            return app()->call(
                [app(AdminAttendanceController::class), 'show'],
                ['id' => $id]
            );
        }

        return app()->call(
            [app(AttendanceRecordController::class), 'show'],
            ['id' => $id],
        );
    });

    Route::post('/attendance/{id}', function (Request $request, string $id) {
        if ($request->user()?->admin_status) {
            return app()->call(
                [app(AdminAttendanceController::class), 'update'],
                ['id' => $id]
            );
        }

        return app()->call(
            [app(AttendanceRecordController::class), 'correct'],
            ['id' => $id],
        );
    });

    Route::get('/application/{id}', [ApplicationController::class, 'show']);
});

Route::middleware(['auth', 'dispatch'])->group(function () {
    Route::get('/stamp_correction_request/list', [ApplicationController::class, 'index']);
});

Route::middleware(['auth', 'admin'])->prefix('/admin')->group(function () {
    Route::get('/attendance/list', [AdminAttendanceController::class, 'index']);
    Route::get('/attendance/{id}', [AdminAttendanceController::class, 'show']);
    Route::post('/attendance/{id}', [AdminAttendanceController::class, 'update']);

    Route::get('/staff/list', [AdminStaffController::class, 'index']);
    Route::get('/attendance/staff/{id}', [AdminStaffController::class, 'show']);

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/stamp_correction_request/list', [AdminApplicationController::class, 'index']);
    Route::get('/stamp_correction_request/approve/{attendance_correct_request_id}', [AdminApplicationController::class, 'show']);
    Route::post('/stamp_correction_request/approve/{attendance_correct_request_id}', [AdminApplicationController::class, 'approve']);
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'create']);
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'store']);
});
