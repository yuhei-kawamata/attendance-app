<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateAttendanceRequest;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceRecordController extends Controller
{
    /**
     * 指定日（デフォルトは当日）の全ユーザー勤怠一覧を表示する。
     *
     * @param  Request  $request  クエリパラメータ（date）を含むHTTPリクエスト
     * @return View 管理者向け勤怠一覧画面（admin.admin-attendance-list）のビューインスタンス
     */
    public function index(Request $request): View
    {
        $dateParam = (string) $request->query('date', '');

        try {
            $date = preg_match('/^\d{4}-\d{2}-\d{2}$/', $dateParam)
                ? Carbon::createFromFormat('Y-m-d', $dateParam)->startOfDay()
                : today()->startOfDay();
        } catch (\Throwable) {
            $date = today()->startOfDay();
        }

        $previousDay = $date->copy()->subDay()->format('Y-m-d');
        $nextDay = $date->copy()->addDay()->format('Y-m-d');

        $users = User::query()
            ->orderBy('id')
            ->get();

        $attendanceRecords = AttendanceRecord::with('breaks')
            ->whereDate('date', $date->toDateString())
            ->get()
            ->keyBy('user_id');

        return view('admin.admin-attendance-list', compact(
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords'
        ));
    }

    /**
     * 指定された勤怠レコードの詳細画面（管理者用）を表示する。
     *
     * @param  string  $id  勤怠レコードID
     * @return View 管理者向け勤怠詳細（admin.admin-detail）のビューインスタンスビュー
     */
    public function show(string $id): View
    {
        $record = AttendanceRecord::with(['user', 'breaks'])
            ->findOrFail($id);

        $user = $record->user;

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

        $attendanceRecord = [
            'id' => $record->id,
            'year' => $record->date->format('Y年'),
            'date' => $record->date->locale('ja')->isoFormat('M月D日'),
            'clock_in' => $record->clock_in ? substr((string) $record->clock_in, 0, 5) : '',
            'clock_out' => $record->clock_out ? substr((string) $record->clock_out, 0, 5) : '',
            'breaks' => $breaks,
            'comment' => $record->comment ?? '',
        ];

        return view('admin.admin-detail', compact('user', 'attendanceRecord'));
    }

    /**
     * 勤怠修正を行う（管理者権限により、修正内容で直接対象の勤怠情報等を更新する）
     *
     * @param  UpdateAttendanceRequest  $updateAttendanceRequest  検証済みの修正入力リクエスト
     * @param  string  $id  勤怠レコードID
     * @return RedirectResponse 勤怠詳細画面へのリダイレクトレスポンス
     */
    public function update(UpdateAttendanceRequest $updateAttendanceRequest, string $id): RedirectResponse
    {
        $validated = $updateAttendanceRequest->validated();

        $record = AttendanceRecord::findOrFail($id);

        DB::transaction(function () use ($validated, $record): void {
            $record->update([
                'clock_in' => $validated['new_clock_in'],
                'clock_out' => $validated['new_clock_out'],
                'comment' => $validated['comment'],
            ]);

            $breakIns = collect($validated['new_break_in'] ?? []);
            $breakOuts = collect($validated['new_break_out'] ?? []);

            $breaks = $breakIns->keys()
                ->merge($breakOuts->keys())
                ->unique()
                ->map(fn ($key): array => [
                    'break_in' => $breakIns->get($key),
                    'break_out' => $breakOuts->get($key),
                ])
                ->filter(fn (array $break): bool => $break['break_in'] !== null && $break['break_out'] !== null)
                ->values();

            $record->breaks()->delete();

            $breaks->each(function (array $break) use ($record): void {
                $record->breaks()->create([
                    'break_in' => $break['break_in'],
                    'break_out' => $break['break_out'],
                ]);
            });
        });

        return redirect('/admin/attendance/'.$record->id);
    }
}
