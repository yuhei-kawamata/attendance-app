<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Application extends Model
{
    use HasFactory;

    public const STATUS_PENDING = 0;

    public const STATUS_APPROVED = 1;

    protected $fillable = [
        'user_id',
        'attendance_record_id',
        'new_date',
        'new_clock_in',
        'new_clock_out',
        'comment',
        'approval_status',
        'application_date',
    ];

    protected $casts = [
        'new_date' => 'date',
        'application_date' => 'date',
        'approval_status' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    public function proposalBreaks(): HasMany
    {
        return $this->hasMany(ProposalBreak::class, 'application_id');
    }

    protected function approvalStatus(): Attribute
    {
        return Attribute::make(
            get: fn (mixed $value): string => match ((int) $value) {
                self::STATUS_APPROVED => '承認済み',
                default => '承認待ち',
            },
            set: function (mixed $value): int {
                if (is_int($value) || (is_string($value) && is_numeric($value))) {
                    return (int) $value;
                }

                return match ($value) {
                    '承認済み', 'approved', true => self::STATUS_APPROVED,
                    default => self::STATUS_PENDING,
                };
            }
        );
    }
}
