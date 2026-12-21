<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\View\View;

class StaffAttendanceController extends Controller
{
    /**
     * 全一般ユーザー一覧を表示する。
     *
     * @return View 管理者向け一般ユーザー一覧画面（admin.staff-list）のビューインスタンス
     */
    public function index(): View
    {
        $users = User::where('admin_status', 0)->get();

        return view('admin.staff-list', compact('users'));
    }

    /**
     * 指定したユーザー勤怠一覧（操作を行った日が属する月の勤怠）を表示する。
     *
     * @param  Request  $request  クエリパラメータ（date）を含むHTTPリクエスト
     * @return View 管理者向け対象者勤怠一覧画面（admin.staff-attendance-list）のビューインスタンス
     */
    public function show(Request $request, string $id): View
    {
        $user = User::findOrFail($id);
        $dateParam = (string) $request->query('date', '');

        try {
            $date = preg_match('/^\d{4}-\d{2}$/', $dateParam)
                ? Carbon::createFromFormat('Y-m', $dateParam)->startOfMonth()
                : today()->startOfMonth();
        } catch (\Throwable) {
            $date = today()->startOfMonth();
        }

        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();

        $recordsByDate = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->get()
            ->keyBy(fn (AttendanceRecord $record) => $record->date->toDateString());

        $formattedAttendanceRecords = collect(CarbonPeriod::create($startOfMonth, $endOfMonth))
            ->map(function (Carbon $day) use ($recordsByDate): array {
                /** @var AttendanceRecord|null $record */
                $record = $recordsByDate->get($day->toDateString());

                $clockIn = $record?->clock_in ? substr((string) $record->clock_in, 0, 5) : '';
                $clockOut = $record?->clock_out ? substr((string) $record->clock_out, 0, 5) : '';

                $totalBreakTime = '';
                if ($record && ($record->clock_in || $record->breaks->isNotEmpty())) {
                    $totalBreakTime = $record->total_break_time;
                }

                $totalTime = $record ? $record->total_time : '';

                return [
                    'id' => $record?->id,
                    'date' => $day->isoFormat('MM/DD（ddd）'),
                    'clock_in' => $clockIn,
                    'clock_out' => $clockOut,
                    'total_break_time' => $totalBreakTime,
                    'total_time' => $totalTime,
                ];
            })
            ->all();

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));

    }
}
