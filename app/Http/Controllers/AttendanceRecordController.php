<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceRecordController extends Controller
{
    public function attendance(): View
    {
        $user = Auth::user();
        $formattedDate = Carbon::now()->isoFormat('YYYY年M月D日（ddd）');
        $formattedTime = now();

        return view('user.attendance-register', compact('user', 'formattedDate', 'formattedTime'));
    }

    public function adminIndex(): View
    // 仮作成コントローラー　別途修正
    {
        $date = now();
        $previousDay = now();
        $nextDay = now();
        $users = User::all();
        $attendanceRecords = AttendanceRecord::all();

        return view('admin.admin-attendance-list', compact('date', 'previousDay', 'nextDay', 'users', 'attendanceRecords'));
    }
}
