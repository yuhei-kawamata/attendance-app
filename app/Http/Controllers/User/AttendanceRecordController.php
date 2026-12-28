<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Http\Requests\User\CorrectAttendanceRequest;
use App\Http\Requests\User\StoreAttendanceRequest;
use App\Models\Application;
use App\Models\AttendanceBreak;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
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
        $now = now()->format('H:i:s');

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

            if ($attendance) {
                AttendanceBreak::create([
                    'attendance_record_id' => $attendance->id,
                    'break_in' => $now,
                ]);
            }
        } elseif ($storeAttendanceRequest->input('action') === 'break_out') {
            $attendance = AttendanceRecord::where('user_id', $user->id)
                ->whereDate('date', $date)
                ->first();

            if ($attendance) {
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
        }

        return redirect('/attendance');
    }

    /**
     * 指定月（未指定時は当月）の勤怠一覧を表示する。
     *
     * @param  Request  $request  対象月パラメータ（date: Y-m）を含むリクエスト
     * @return View 勤怠一覧画面（user.user-attendance-list）のビューインスタンス
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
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

        return view('user.user-attendance-list', compact(
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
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

        $record = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->findOrFail($id);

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

    /**
     * 勤怠修正申請を登録する。
     *
     * @param  CorrectAttendanceRequest  $correctAttendanceRequest  検証済みの修正入力リクエスト
     * @param  string  $id  勤怠レコードID
     * @return RedirectResponse 勤怠詳細画面へのリダイレクトレスポンス
     */
    public function correct(CorrectAttendanceRequest $correctAttendanceRequest, string $id): RedirectResponse
    {
        $user = Auth::user();
        $validated = $correctAttendanceRequest->validated();

        $record = AttendanceRecord::where('user_id', $user->id)
            ->findOrFail($id);

        DB::transaction(function () use ($validated, $user, $record): void {
            $hasPending = Application::where('attendance_record_id', $record->id)
                ->where('approval_status', 0)
                ->exists();

            if ($hasPending) {
                return;
            }

            $application = Application::create([
                'user_id' => $user->id,
                'attendance_record_id' => $record->id,
                'new_date' => $record->date,
                'new_clock_in' => $validated['new_clock_in'],
                'new_clock_out' => $validated['new_clock_out'],
                'comment' => $validated['comment'],
                'approval_status' => 0,
                'application_date' => today(),
            ]);

            $breakIns = collect($validated['new_break_in'] ?? []);
            $breakOuts = collect($validated['new_break_out'] ?? []);

            $breakIns->keys()
                ->merge($breakOuts->keys())
                ->unique()
                ->map(fn ($key): array => [
                    'break_in' => $breakIns->get($key),
                    'break_out' => $breakOuts->get($key),
                ])
                ->filter(fn (array $break): bool => $break['break_in'] !== null && $break['break_out'] !== null)
                ->each(function (array $break) use ($application): void {
                    $application->proposalBreaks()->create([
                        'break_in' => $break['break_in'],
                        'break_out' => $break['break_out'],
                    ]);
                });
        });

        return redirect('/attendance/'.$record->id);
    }

    /**
     * ログインユーザーのマイ勤怠レポート（前月以前6ヶ月の統計＋当月の異常検知）を表示する。
     *
     * @return View マイ勤怠レポート画面（reports.index）のビューインスタンス
     */
    public function report(): View
    {
        $userId = (int) Auth::id();

        $standardWorkMinutes = 480;
        $longWorkThresholdMinutes = 600;
        $scheduledStartHms = '09:00:00';
        $scheduledEndHms = '18:00:00';

        $currentMonthStart = today()->startOfMonth();
        $currentMonthEnd = $currentMonthStart->copy()->endOfMonth();

        $reportEndMonth = $currentMonthStart->copy()->subMonth();
        $reportStartMonth = $reportEndMonth->copy()->subMonths(5);
        $reportEndDate = $reportEndMonth->copy()->endOfMonth();

        $records = AttendanceRecord::with('breaks')
            ->where('user_id', $userId)
            ->whereBetween('date', [$reportStartMonth->toDateString(), $currentMonthEnd->toDateString()])
            ->orderBy('date')
            ->get();

        $pastSixMonthRecords = $records->filter(
            fn (AttendanceRecord $record): bool => $record->date->betweenIncluded($reportStartMonth, $reportEndDate)
        );

        $monthlyBuckets = collect();
        for ($i = 0; $i < 6; $i++) {
            $monthKey = $reportStartMonth->copy()->addMonths($i)->format('Y-m');
            $monthlyBuckets->put($monthKey, [
                'month' => $monthKey,
                'work_minutes' => 0,
                'overtime_minutes' => 0,
            ]);
        }

        $totalWorkMinutes = 0;
        $totalOvertimeMinutes = 0;
        $totalWorkDays = 0;

        foreach ($pastSixMonthRecords as $record) {
            $workMinutes = $record->working_minutes;
            if ($workMinutes === null) {
                continue;
            }

            $overtimeMinutes = max(0, $workMinutes - $standardWorkMinutes);
            $monthKey = $record->date->format('Y-m');

            $totalWorkMinutes += $workMinutes;
            $totalOvertimeMinutes += $overtimeMinutes;
            $totalWorkDays++;

            if ($monthlyBuckets->has($monthKey)) {
                $bucket = $monthlyBuckets->get($monthKey);
                $bucket['work_minutes'] += $workMinutes;
                $bucket['overtime_minutes'] += $overtimeMinutes;
                $monthlyBuckets->put($monthKey, $bucket);
            }
        }

        $summary = [
            'total_work_minutes' => $totalWorkMinutes,
            'total_overtime_minutes' => $totalOvertimeMinutes,
            'avg_work_minutes' => $totalWorkDays > 0 ? (int) floor($totalWorkMinutes / $totalWorkDays) : 0,
        ];

        $monthlyTrend = $monthlyBuckets->values()->all();

        $currentMonthRecords = $records->filter(
            fn (AttendanceRecord $record): bool => $record->date->format('Y-m') === $currentMonthStart->format('Y-m')
        );

        $lateCount = 0;
        $earlyLeaveCount = 0;
        $longWorkCount = 0;

        foreach ($currentMonthRecords as $record) {
            $clockInHms = $this->normalizeToHms((string) $record->clock_in);
            $clockOutHms = $this->normalizeToHms((string) $record->clock_out);

            if ($clockInHms !== '' && $clockInHms > $scheduledStartHms) {
                $lateCount++;
            }

            if ($clockOutHms !== '' && $clockOutHms < $scheduledEndHms) {
                $earlyLeaveCount++;
            }

            $workMinutes = $record->working_minutes;
            if ($workMinutes !== null && $workMinutes > $longWorkThresholdMinutes) {
                $longWorkCount++;
            }
        }

        $anomalies = [
            'late_count' => $lateCount,
            'early_leave_count' => $earlyLeaveCount,
            'long_work_count' => $longWorkCount,
        ];

        return view('reports.index', compact(
            'summary',
            'monthlyTrend',
            'anomalies'
        ));
    }

    /**
     * 時刻文字列を HH:MM:SS 形式へ正規化する。
     */
    private function normalizeToHms(string $time): string
    {
        $trimmed = trim($time);
        if ($trimmed === '') {
            return '';
        }

        return preg_match('/^\d{2}:\d{2}$/', $trimmed) === 1
            ? $trimmed.':00'
            : substr($trimmed, 0, 8);
    }
}
