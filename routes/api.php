<?php

use App\Http\Controllers\Api\V1\AttendanceRecordController;
use Illuminate\Support\Facades\Route;

Route::prefix('/v1/attendance-records')->group(function () {
    Route::get('/', [AttendanceRecordController::class, 'index']);
    Route::get('/{attendanceRecord}', [AttendanceRecordController::class, 'show']);

    Route::middleware('auth:sanctum')->group(function () {
        Route::post('/', [AttendanceRecordController::class, 'store']);
        Route::put('/{attendanceRecord}', [AttendanceRecordController::class, 'update']);
        Route::delete('/{attendanceRecord}', [AttendanceRecordController::class, 'destroy']);
    });
});
