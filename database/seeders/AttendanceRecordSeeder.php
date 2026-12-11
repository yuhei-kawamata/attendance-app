<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Seeder;

class AttendanceRecordSeeder extends Seeder
{
    public function run(): void
    {
        $now = Carbon::now();

        $user1 = User::query()->where('email', 'user1@example.com')->first();
        if ($user1) {
            $this->seedUser1Attendance($user1, $now);
        }

        $targetUsers = User::query()
            ->whereIn('email', ['user2@example.com', 'user3@example.com'])
            ->get();

        foreach ($targetUsers as $user) {
            $this->seedRandomAttendance($user, $now);
        }
    }

    private function seedUser1Attendance(User $user, Carbon $now): void
    {
        for ($i = 5; $i >= 1; $i--) {
            $monthStart = $now->copy()->subMonthsNoOverflow($i)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            $weekdays = collect(CarbonPeriod::create($monthStart, $monthEnd))
                ->filter(fn (Carbon $date) => $date->isWeekday())
                ->take(15);

            foreach ($weekdays as $date) {
                $this->createAttendanceWithBreaks($user, $date, '09:00', '18:00', [
                    ['break_in' => '12:00', 'break_out' => '13:00'],
                ]);
            }
        }

        $latestStart = $now->copy()->startOfMonth();
        $latestEnd = $now->copy()->endOfMonth();

        $latestDays = collect(CarbonPeriod::create($latestStart, $latestEnd))
            ->filter(fn (Carbon $date) => $date->isWeekday())
            ->take(17)
            ->values();

        foreach ($latestDays as $index => $date) {
            [$clockIn, $clockOut] = match (true) {
                $index < 10 => ['09:00', '18:00'],
                $index < 13 => ['09:00', '20:00'],
                $index < 15 => ['09:30', '18:30'],
                $index < 16 => ['09:00', '17:00'],
                default => ['08:00', '21:00'],
            };

            $this->createAttendanceWithBreaks($user, $date, $clockIn, $clockOut, [
                ['break_in' => '12:00', 'break_out' => '13:00'],
            ]);
        }
    }

    private function seedRandomAttendance(User $user, Carbon $now): void
    {
        $breaks = [
            ['break_in' => '12:00', 'break_out' => '13:00'],
            ['break_in' => '15:00', 'break_out' => '15:15'],
        ];

        for ($i = 5; $i >= 1; $i--) {
            $monthStart = $now->copy()->subMonthsNoOverflow($i)->startOfMonth();
            $monthEnd = $monthStart->copy()->endOfMonth();

            $weekdays = collect(CarbonPeriod::create($monthStart, $monthEnd))
                ->filter(fn (Carbon $date) => $date->isWeekday())
                ->take(15);

            foreach ($weekdays as $date) {
                $this->createAttendanceWithBreaks(
                    $user,
                    $date,
                    $this->randomClockIn(),
                    $this->randomClockOut(),
                    $breaks
                );
            }
        }

        $latestStart = $now->copy()->startOfMonth();
        $latestEnd = $now->copy()->endOfMonth();

        $latestDays = collect(CarbonPeriod::create($latestStart, $latestEnd))
            ->filter(fn (Carbon $date) => $date->isWeekday())
            ->take(17);

        foreach ($latestDays as $date) {
            $this->createAttendanceWithBreaks(
                $user,
                $date,
                $this->randomClockIn(),
                $this->randomClockOut(),
                $breaks
            );
        }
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
        $current = Carbon::createFromFormat('H:i', $startTime);
        $end = Carbon::createFromFormat('H:i', $endTime);
        $candidates = [];

        while ($current->lte($end)) {
            $candidates[] = $current->format('H:i');
            $current->addMinutes($stepMinutes);
        }

        return $candidates[array_rand($candidates)];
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

        foreach ($breaks as $break) {
            $record->breaks()->create($break);
        }
    }
}
