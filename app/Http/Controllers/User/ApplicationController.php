<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AttendanceRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    /**
     * ログインユーザーに紐づく勤怠修正一覧画面を表示する。
     *
     * @return View 修正申請一覧画面（user.user-application-list）のビューインスタンス
     */
    public function index(): View
    {
        $user = Auth::user();

        $formattedApplications = Application::with('attendanceRecord')
            ->where('user_id', $user->id)
            ->get()
            ->map(fn (Application $application): array => [
                'id' => $application->id,
                'approval_status' => $application->approval_status,
                'date' => $application->new_date?->format('Y/m/d') ?? '',
                'comment' => $application->comment,
                'application_date' => $application->application_date?->format('Y/m/d') ?? '',
            ]);

        return view('user.user-application-list', compact('user', 'formattedApplications'));
    }

    /**
     * 指定された勤怠レコードの詳細画面を表示する。
     *
     * @param  string  $id  勤怠レコードID
     * @return View 勤怠詳細画面（user.user-detail）のビューインスタンス
     */
    public function show(string $id): View
    {
        $user = Auth::user();

        $application = Application::where('user_id', $user->id)
            ->findOrFail($id);

        $record = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->findOrFail($application->attendance_record_id);

        $pendingApplication = Application::where('attendance_record_id', $record->id)
            ->where('approval_status', 0)
            ->latest('id')
            ->first();

        $breaks = $record->breaks
            ->sortBy('id')
            ->values()
            ->map(function ($break): array {
                return [
                    'break_in' => $break->break_in ? substr((string) $break->break_in, 0, 5) : '',
                    'break_out' => $break->break_out ? substr((string) $break->break_out, 0, 5) : '',
                ];
            })
            ->all();

        $data = [
            'id' => $record->id,
            'year' => $record->date->format('Y年'),
            'date' => $record->date->locale('ja')->isoFormat('M月D日'),
            'clock_in' => $record->clock_in ? substr((string) $record->clock_in, 0, 5) : '',
            'clock_out' => $record->clock_out ? substr((string) $record->clock_out, 0, 5) : '',
            'breaks' => $breaks,
            'comment' => $record->comment ?? '',
            'application' => $pendingApplication,
        ];

        return view('user.user-detail', compact('user', 'data'));
    }
}
