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

    /**
     * 申請を作成したユーザーを取得する。
     *
     * @return BelongsTo 申請を作成したユーザーのリレーションインスタンス
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 修正対象となる勤怠レコードを取得する。
     *
     * @return BelongsTo 修正対象の勤怠レコードのリレーションインスタンス
     */
    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class);
    }

    /**
     * 申請に紐づく休憩時間の変更案一覧を取得する。
     *
     * @return HasMany 休憩時間の変更案一覧のリレーションインスタンス
     */
    public function proposalBreaks(): HasMany
    {
        return $this->hasMany(ProposalBreak::class, 'application_id');
    }

    /**
     * 承認ステータスの表示ラベル変換および DB 保存値への正規化を行う。
     *
     * @return Attribute 承認ステータスのアクセサ／ミューテータインスタンス
     */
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
