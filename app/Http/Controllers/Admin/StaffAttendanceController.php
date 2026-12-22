<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ExportAttendanceRequest;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
     * @param  string  $id  対象ユーザーのID
     * @return View 管理者向け対象者勤怠一覧画面（admin.staff-attendance-list）のビューインスタンス
     */
    public function show(Request $request, string $id): View
    {
        $user = User::findOrFail($id);
        $date = $this->resolveTargetMonthFromString((string) $request->query('date', ''));

        $previousMonth = $date->copy()->subMonth()->format('Y-m');
        $nextMonth = $date->copy()->addMonth()->format('Y-m');

        $formattedAttendanceRecords = $this->buildMonthlyAttendanceRecords($user, $date)->all();

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    /**
     * 指定したユーザーの指定月勤怠一覧を CSV ファイルとしてダウンロードする。
     *
     * @param  ExportAttendanceRequest  $exportAttendanceRequest  検証済みの対象ユーザーIDと対象月を含むリクエスト
     * @return StreamedResponse CSVダウンロード用のストリーミングレスポンス
     */
    public function export(ExportAttendanceRequest $exportAttendanceRequest): StreamedResponse
    {
        $validated = $exportAttendanceRequest->validated();

        $user = User::findOrFail($validated['user_id']);
        $date = $this->resolveTargetMonthFromString((string) ($validated['year_month'] ?? ''));
        $records = $this->buildMonthlyAttendanceRecords($user, $date);

        $fileName = sprintf('attendance_%d_%s.csv', $user->id, $date->format('Y-m'));

        return response()->streamDownload(function () use ($user, $records): void {
            $handle = fopen('php://output', 'w');

            fwrite($handle, "\xEF\xBB\xBF");

            fputcsv($handle, ['氏名', '日付', '出勤', '退勤', '休憩', '合計']);

            $records->each(function (array $row) use ($handle, $user): void {
                fputcsv($handle, [
                    $user->name,
                    $row['date'],
                    $row['clock_in'],
                    $row['clock_out'],
                    $this->formatTimeForDisplay((string) $row['total_break_time']),
                    $this->formatTimeForDisplay((string) $row['total_time']),
                ]);
            });

            fclose($handle);
        }, $fileName, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * 対象月文字列（YYYY-MM）から月初 Carbon を解決する。
     *
     * @param  string  $dateParam  対象月の文字列（YYYY-MM）
     * @return Carbon 対象月の月初インスタンス
     */
    private function resolveTargetMonthFromString(string $dateParam): Carbon
    {
        try {
            return preg_match('/^\d{4}-\d{2}$/', $dateParam)
                ? Carbon::createFromFormat('Y-m', $dateParam)->startOfMonth()
                : today()->startOfMonth();
        } catch (\Throwable) {
            return today()->startOfMonth();
        }
    }

    /**
     * 指定ユーザーの指定月分の勤怠レコードを日次配列コレクションへ整形する。
     *
     * @param  User  $user  対象ユーザーモデル
     * @param  Carbon  $date  対象月の月初インスタンス
     * @return Collection<int, array<string, mixed>> 日次勤怠データのコレクション
     */
    private function buildMonthlyAttendanceRecords(User $user, Carbon $date): Collection
    {
        $startOfMonth = $date->copy()->startOfMonth();
        $endOfMonth = $date->copy()->endOfMonth();

        $recordsByDate = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->whereBetween('date', [$startOfMonth->toDateString(), $endOfMonth->toDateString()])
            ->get()
            ->keyBy(fn (AttendanceRecord $record) => $record->date->toDateString());

        return collect(CarbonPeriod::create($startOfMonth, $endOfMonth))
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
            });
    }

    /**
     * `HH:MM` 形式の時間文字列を表示用（`G:i`）へ整形する。
     *
     * @param  string  $time  `HH:MM` 形式の時間文字列
     * @return string `G:i` 形式の文字列（空文字の場合はそのまま空文字）
     */
    private function formatTimeForDisplay(string $time): string
    {
        if ($time === '') {
            return '';
        }

        return Carbon::parse($time)->format('G:i');
    }
}
