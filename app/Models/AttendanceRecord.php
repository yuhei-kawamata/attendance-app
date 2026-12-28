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

    /**
     * 勤怠レコードが紐づくユーザーを取得する。
     *
     * @return BelongsTo 紐づくユーザーのリレーションインスタンス
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * 勤怠レコードに紐づく休憩レコード一覧を取得する。
     *
     * @return HasMany 休憩レコード一覧のリレーションインスタンス
     */
    public function breaks(): HasMany
    {
        return $this->hasMany(AttendanceBreak::class);
    }

    /**
     * 勤怠レコードに紐づく修正申請一覧を取得する。
     *
     * @return HasMany 修正申請一覧のリレーションインスタンス
     */
    public function applications(): HasMany
    {
        return $this->hasMany(Application::class);
    }

    /**
     * 紐づく休憩レコードの合計休憩時間（分）を算出するアクセサを取得する。
     *
     * `breaks` リレーションがロード済みであれば再利用し、未ロード時のみクエリを実行する。
     *
     * @return Attribute 合計休憩時間（分）を返すアクセサインスタンス
     */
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

    /**
     * 出勤・退勤時刻から休憩時間を差し引いた実労働時間（分）を算出するアクセサを取得する。
     *
     * 出勤または退勤時刻が欠けている場合は `null` を返し、逆転や超過時は `0` 以上に丸める。
     *
     * @return Attribute 実労働時間（分）または null を返すアクセサインスタンス
     */
    protected function workingMinutes(): Attribute
    {
        return Attribute::make(
            get: function (): ?int {
                if (! $this->clock_in || ! $this->clock_out) {
                    return null;
                }

                $start = $this->parseTime((string) $this->clock_in);
                $end = $this->parseTime((string) $this->clock_out);

                if (! $start || ! $end) {
                    return null;
                }

                $grossMinutes = max(0, $start->diffInMinutes($end, false));

                return max(0, $grossMinutes - $this->total_break_minutes);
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

    /**
     * 合計休憩時間を `HH:MM` 形式の文字列へ整形するアクセサを取得する。
     *
     * @return Attribute `HH:MM` 形式の休憩時間文字列を返すアクセサインスタンス
     */
    protected function totalBreakTime(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->formatMinutesAsHourMinute($this->total_break_minutes)
        );
    }

    /**
     * 実労働時間を `HH:MM` 形式の文字列へ整形するアクセサを取得する。
     *
     * 実労働時間が算出できない場合は空文字を返す。
     *
     * @return Attribute `HH:MM` 形式の実労働時間文字列または空文字を返すアクセサインスタンス
     */
    protected function totalTime(): Attribute
    {
        return Attribute::make(
            get: fn (): string => $this->working_minutes === null
                ? ''
                : $this->formatMinutesAsHourMinute($this->working_minutes)
        );
    }

    /**
     * 分単位の数値をゼロ埋めされた `HH:MM` 形式へ変換する。
     *
     * @param  int  $minutes  変換対象の分数
     * @return string `HH:MM` 形式の時刻文字列
     */
    private function formatMinutesAsHourMinute(int $minutes): string
    {
        $hours = intdiv($minutes, 60);
        $mins = $minutes % 60;

        return sprintf('%02d:%02d', $hours, $mins);
    }
}
