<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAttendanceRequest;
use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceRecordController extends Controller
{
    /**
     * ログインユーザーと現在の日付・時刻情報を取得し、勤怠打刻画面を表示する。

     *
     * @return View 勤怠打刻画面（user.attendance-register）のビューインスタンス
     */
    public function attendance(): View
    {
        $user = Auth::user();
        $formattedDate = now()->isoFormat('YYYY年M月D日（ddd）');
        $formattedTime = now()->format('H:i');

        return view('user.attendance-register', compact('user', 'formattedDate', 'formattedTime'));
    }

    /**
     * 当日の勤怠を打刻する（出勤、退勤、休憩入、休憩戻）
     *
     * @param  StoreAttendanceRequest  $storeAttendanceRequest  打刻種別（action）を含むリクエストに対するフォームリクエスト
     * @return RedirectResponse 勤怠打刻画面へのリダイレクトレスポンス
     */
    public function store(StoreAttendanceRequest $storeAttendanceRequest): RedirectResponse
    {
        $storeAttendanceRequest->validated();

        $user = Auth::user();
        $date = today()->format('Y-m-d');
        $now = now()->format('H:i');

        if ($storeAttendanceRequest->input('action') === 'clock_in') {
            AttendanceRecord::create([
                'user_id' => $user->id,
                'date' => $date,
                'clock_in' => $now,
            ]);

        } elseif ($storeAttendanceRequest->input('action') === 'clock_out') {
            $attendance = AttendanceRecord::where('user_id', $user->id)
                ->whereDate('date', $date)
                ->first();

            if ($attendance) {
                $attendance->update([
                    'clock_out' => $now,
                ]);
            }

        } elseif ($storeAttendanceRequest->input('action') === 'break_in') {
            $attendance = AttendanceRecord::where('user_id', $user->id)
                ->whereDate('date', $date)
                ->first();

            AttendanceBreak::create([
                'attendance_record_id' => $attendance->id,
                'break_in' => $now,
            ]);

        } elseif ($storeAttendanceRequest->input('action') === 'break_out') {
            $attendance = AttendanceRecord::where('user_id', $user->id)
                ->whereDate('date', $date)
                ->first();

            $break = AttendanceBreak::where('attendance_record_id', $attendance->id)
                ->whereNull('break_out')
                ->latest('id')
                ->first();

            if ($break) {
                $break->update([
                    'break_out' => $now,
                ]);
            }
        }

        return redirect('/attendance');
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
