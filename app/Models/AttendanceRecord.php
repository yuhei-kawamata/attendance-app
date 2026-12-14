<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AttendanceRecord extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'date',
        'clock_in',
        'clock_out',
        'comment',
    ];

    protected $casts = [
        'date' => 'date',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function breaks(): HasMany
    {
        return $this->hasMany(AttendanceBreak::class);
    }

    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    protected function totalBreakMinutes(): Attribute
    {
        return Attribute::make(
            get: function (): int {
                $breaks = $this->relationLoaded('breaks')
                    ? $this->breaks
                    : $this->breaks()->get();

                return $breaks->sum(fn (AttendanceBreak $breakItem) => $breakItem->duration_minutes);
            }
        );
    }

    protected function workingMinutes(): Attribute
    {
        return Attribute::make(
            get: function (): ?int {
                if (! $this->clock_in || ! $this->clock_out) {
                    return null;
                }

                $start = Carbon::createFromFormat('H:i', $this->clock_in);
                $end = Carbon::createFromFormat('H:i', $this->clock_out);

                $grossMinutes = max(0, $start->diffInMinutes($end, false));

                return max(0, $grossMinutes - $this->total_break_minutes);
            }

        );
    }

    protected function totalBreakTime(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->formatMinutesAsHourMinute($this->total_break_minutes)
        );
    }

    protected function totalTime(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->working_minutes === null
                ? ''
                : $this->formatMinutesAsHourMinute($this->working_minutes)
        );
    }

    private function formatMinutesAsHourMinute(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return sprintf('%02d:%02d', $hours, $mins);
    }
}
