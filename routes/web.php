<?php

use App\Http\Controllers\Admin\ApplicationController as AdminApplicationController;
use App\Http\Controllers\Admin\AttendanceRecordController as AdminAttendanceRecordController;
use App\Http\Controllers\Admin\StaffAttendanceController;
use App\Http\Controllers\User\ApplicationController;
use App\Http\Controllers\User\AttendanceRecordController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Fortify\Http\Controllers\AuthenticatedSessionController;

Route::get('/', function (Request $request) {
    $user = $request->user();

    if (! $user) {
        return redirect('/login');
    }

    if ($user->admin_status) {
        return redirect('/admin/attendance/list');
    }

    if (! $user->hasVerifiedEmail()) {
        return redirect()->route('verification.notice');
    }

    return redirect('/attendance');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/attendance', [AttendanceRecordController::class, 'attendance']);
    Route::post('/attendance', [AttendanceRecordController::class, 'store']);
    Route::get('/attendance/list', [AttendanceRecordController::class, 'index']);
    Route::get('/attendance/report', [AttendanceRecordController::class, 'report']);

    Route::get('/attendance/detail/{id}', [AttendanceRecordController::class, 'show']);
    Route::post('/attendance/detail/{id}', [AttendanceRecordController::class, 'correct']);

    Route::get('/attendance/{id}', function (Request $request, string $id) {
        if ($request->user()?->admin_status) {
            return app()->call(
                [app(AdminAttendanceRecordController::class), 'show'],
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
                [app(AdminAttendanceRecordController::class), 'update'],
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

Route::middleware(['auth', 'verified', 'dispatch'])->group(function () {
    Route::get('/stamp_correction_request/list', [ApplicationController::class, 'index']);
});

Route::middleware(['auth', 'admin'])->prefix('/admin')->group(function () {
    Route::get('/attendance/list', [AdminAttendanceRecordController::class, 'index']);
    Route::get('/attendance/{id}', [AdminAttendanceRecordController::class, 'show']);
    Route::post('/attendance/{id}', [AdminAttendanceRecordController::class, 'update']);

    Route::get('/staff/list', [StaffAttendanceController::class, 'index']);
    Route::get('/attendance/staff/{id}', [StaffAttendanceController::class, 'show']);

    Route::post('/logout', [AuthenticatedSessionController::class, 'destroy']);
});

Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/stamp_correction_request/approve/{attendance_correct_request_id}', [AdminApplicationController::class, 'show']);
    Route::post('/stamp_correction_request/approve/{attendance_correct_request_id}', [AdminApplicationController::class, 'approve']);
    Route::post('/export', [StaffAttendanceController::class, 'export']);
});

Route::middleware('guest')->group(function () {
    Route::get('/admin/login', [AuthenticatedSessionController::class, 'create']);
    Route::post('/admin/login', [AuthenticatedSessionController::class, 'store']);
});
