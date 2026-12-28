<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AttendanceBreak extends Model
{
    use HasFactory;

    protected $table = 'breaks';

    protected $fillable = [
        'attendance_record_id',
        'break_in',
        'break_out',
    ];

    /**
     * 休憩レコードが紐づく勤怠レコードを取得する。
     *
     * @return BelongsTo 紐づく勤怠レコードのリレーションインスタンス
     */
    public function attendanceRecord(): BelongsTo
    {
        return $this->belongsTo(AttendanceRecord::class, 'attendance_record_id');
    }

    /**
     * 休憩開始・終了時刻から休憩時間（分）を算出するアクセサを取得する。
     *
     * @return Attribute 休憩時間（分）を返すアクセサインスタンス
     */
    protected function durationMinutes(): Attribute
    {
        return Attribute::make(
            get: function (): int {
                if (! $this->break_in || ! $this->break_out) {
                    return 0;
                }

                $start = $this->parseTime((string) $this->break_in);
                $end = $this->parseTime((string) $this->break_out);

                if (! $start || ! $end) {
                    return 0;
                }

                return max(0, $start->diffInMinutes($end, false));
            }
        );
    }

    /**
     * 時刻文字列（H:i または H:i:s）を Carbon インスタンスへ変換する。
     */
    private function parseTime(string $time): ?Carbon
    {
        foreach (['H:i:s', 'H:i'] as $format) {
            try {
                return Carbon::createFromFormat($format, $time);
            } catch (\Throwable) {
            }
        }

        return null;
    }
}
