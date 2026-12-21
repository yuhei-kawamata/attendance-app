<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class AttendanceRecordSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        User::query()
            ->where('email', 'user1@example.com')
            ->get()
            ->each(fn (User $user) => $this->seedUser1Attendance($user, $now));

        User::query()
            ->whereIn('email', ['user2@example.com', 'user3@example.com'])
            ->get()
            ->each(fn (User $user) => $this->seedRandomAttendance($user, $now));
    }

    private function seedUser1Attendance(User $user, Carbon $now): void
    {
        $defaultBreaks = [
            ['break_in' => '12:00', 'break_out' => '13:00'],
        ];

        $pastRecords = collect(range(5, 1))
            ->flatMap(fn (int $monthsAgo) => $this->weekdaysInMonth($now->copy()->subMonthsNoOverflow($monthsAgo))
                ->take(15)
                ->map(fn (Carbon $date) => [
                    'date' => $date,
                    'clock_in' => '09:00',
                    'clock_out' => '18:00',
                ]));

        $latestRecords = $this->weekdaysInMonth($now)
            ->take(17)
            ->values()
            ->map(function (Carbon $date, int $index): array {
                [$clockIn, $clockOut] = match (true) {
                    $index < 10 => ['09:00', '18:00'],
                    $index < 13 => ['09:00', '20:00'],
                    $index < 15 => ['09:30', '18:30'],
                    $index < 16 => ['09:00', '17:00'],
                    default => ['08:00', '21:00'],
                };

                return [
                    'date' => $date,
                    'clock_in' => $clockIn,
                    'clock_out' => $clockOut,
                ];
            });

        $pastRecords
            ->concat($latestRecords)
            ->groupBy(fn (array $row) => $row['date']->format('Y-m'))
            ->flatMap(fn (Collection $rows) => $rows)
            ->each(fn (array $row) => $this->createAttendanceWithBreaks(
                $user,
                $row['date'],
                $row['clock_in'],
                $row['clock_out'],
                $defaultBreaks
            ));
    }

    private function seedRandomAttendance(User $user, Carbon $now): void
    {
        $breaks = [
            ['break_in' => '12:00', 'break_out' => '13:00'],
            ['break_in' => '15:00', 'break_out' => '15:15'],
        ];

        $pastDays = collect(range(5, 1))
            ->flatMap(fn (int $monthsAgo) => $this->weekdaysInMonth($now->copy()->subMonthsNoOverflow($monthsAgo))
                ->take(15));

        $latestDays = $this->weekdaysInMonth($now)->take(17);

        $pastDays
            ->concat($latestDays)
            ->groupBy(fn (Carbon $date) => $date->format('Y-m'))
            ->flatMap(fn (Collection $dates) => $dates)
            ->each(fn (Carbon $date) => $this->createAttendanceWithBreaks(
                $user,
                $date,
                $this->randomClockIn(),
                $this->randomClockOut(),
                $breaks
            ));
    }

    private function weekdaysInMonth(Carbon $baseDate): Collection
    {
        $start = $baseDate->copy()->startOfMonth();
        $end = $baseDate->copy()->endOfMonth();

        return collect(CarbonPeriod::create($start, $end))
            ->filter(fn (Carbon $date) => $date->isWeekday())
            ->values();
    }

    private function randomClockIn(): string
    {
        return $this->pickRandomTimeFromRange('08:00', '09:30', 15);
    }

    private function randomClockOut(): string
    {
        return $this->pickRandomTimeFromRange('17:00', '20:00', 15);
    }

    private function pickRandomTimeFromRange(string $startTime, string $endTime, int $stepMinutes): string
    {
        $start = Carbon::createFromFormat('H:i', $startTime);
        $end = Carbon::createFromFormat('H:i', $endTime);
        $totalMinutes = $start->diffInMinutes($end);

        $candidates = collect(range(0, $totalMinutes, $stepMinutes))
            ->map(fn (int $offset) => $start->copy()->addMinutes($offset)->format('H:i'));

        return $candidates->random();
    }

    private function createAttendanceWithBreaks(
        User $user,
        Carbon $date,
        string $clockIn,
        string $clockOut,
        array $breaks
    ): void {
        $record = AttendanceRecord::query()->updateOrCreate(
            [
                'user_id' => $user->id,
                'date' => $date->toDateString(),
            ],
            [
                'clock_in' => $clockIn,
                'clock_out' => $clockOut,
                'comment' => null,
            ]
        );

        $record->breaks()->delete();

        $payloads = collect($breaks)
            ->map(fn (array $break) => [
                'break_in' => $break['break_in'],
                'break_out' => $break['break_out'],
            ])
            ->all();

        if ($payloads !== []) {
            $record->breaks()->createMany($payloads);
        }
    }
}
