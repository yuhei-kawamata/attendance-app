<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable implements MustVerifyEmail
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'admin_status',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'admin_status' => 'boolean',
    ];

    /**
     * ユーザーに紐づく勤怠記録一覧を取得
     */
    public function attendanceRecords(): HasMany
    {
        return $this->hasMany(AttendanceRecord::class);
    }

    /**
     * ユーザーに紐づく勤怠修正申請一覧を取得
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * ユーザーの打刻状況に応じた勤務状況（勤務外、退勤済、休憩中、出勤中）を返すアクセサ
     */
    protected function attendanceStatus(): Attribute
    {
        return Attribute::make(
            get: function (): string {
                $today = now()->toDateString();

                $record = $this->relationLoaded('attendanceRecords')
                    ? $this->attendanceRecords->first(fn ($item) => optional($item->date)->toDateString() === $today)
                    : $this->attendanceRecords()->with('breaks')->whereDate('date', $today)->first();

                if (! $record || ! $record->clock_in) {
                    return '勤務外';
                }

                if ($record->clock_out) {
                    return '退勤済';
                }

                $breaks = $record->relationLoaded('breaks')
                    ? $record->breaks
                    : $record->breaks()->get();

                $hasOpenBreak = $breaks
                    ->whereNotNull('break_in')
                    ->whereNull('break_out')
                    ->isNotEmpty();

                return $hasOpenBreak
                    ? '休憩中'
                    : '出勤中';
            }
        );
    }
}
