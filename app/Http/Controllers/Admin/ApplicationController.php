<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Application;
use App\Models\AttendanceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ApplicationController extends Controller
{
    /**
     * 承認待ち、承認済み別に、全申請を一覧で表示する。
     *
     * @return View 管理者向け申請一覧画面（admin.admin-application-list）のビューインスタンス
     */
    public function index(): View
    {
        $applications = Application::query()
            ->with('user', 'attendanceRecord')
            ->orderBy(AttendanceRecord::select('date')
                ->whereColumn('attendance_records.id', 'applications.attendance_record_id'))
            ->orderBy('application_date')
            ->get();

        return view('admin.admin-application-list', compact('applications'));
    }

    /**
     * 指定された申請レコードの詳細画面（管理者用）を表示する。
     *
     * @param  string  $attendance_correct_request_id  申請レコードID
     * @return View 管理者向け申請詳細（admin.admin-application-detail）のビューインスタンスビュー
     */
    public function show(string $attendance_correct_request_id): View
    {
        $application = Application::with('user', 'proposalBreaks')
            ->findOrFail($attendance_correct_request_id);

        return view('admin.admin-application-detail', [
            'application' => $application,
            'user' => $application->user,
        ]);
    }

    public function approve(string $attendance_correct_request_id): RedirectResponse
    {
        $application = Application::with('attendanceRecord', 'proposalBreaks')
            ->findOrFail($attendance_correct_request_id);

        if ($application->approval_status === 1) {
            return redirect()
                ->route('admin.applications.show', ['attendance_correct_request_id' => $application->id])
                ->with('status', 'すでに承認済みです');
        }

        DB::transaction(function () use ($application): void {
            $attendance = $application->attendanceRecord;

            if ($attendance) {
                $attendance->update([
                    'clock_in' => $application->new_clock_in,
                    'clock_out' => $application->new_clock_out,
                ]);

                $attendance->breaks()->delete();

                $breakPayloads = $application->proposalBreaks
                    ->filter(fn ($break) => filled($break->break_in))
                    ->map(fn ($break) => [
                        'break_in' => $break->break_in,
                        'break_out' => $break->break_out,
                    ])
                    ->values()
                    ->all();

                if ($breakPayloads !== []) {
                    $attendance->breaks()->createMany($breakPayloads);
                }
            }

            $application->update([
                'approval_status' => 1,
            ]);
        });

        return redirect('/stamp_correction_request/approve/'.$application->id);
    }
}
