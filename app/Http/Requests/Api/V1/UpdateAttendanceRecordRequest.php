<?php

namespace App\Http\Requests\Api\V1;

use Carbon\Carbon;
use DateTimeInterface;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAttendanceRecordRequest extends FormRequest
{
    /**
     * リクエストの実行権限を判定する。
     *
     * @return bool 認可されている場合は true
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * 勤怠更新 API 用のバリデーションルールを定義する。
     *
     * @return array<string, mixed> フィールド名をキーとしたバリデーションルール配列
     */
    public function rules(): array
    {
        $record = $this->resolveAttendanceRecord();
        $userId = $this->input('user_id')
            ?? (is_object($record) ? ($record->user_id ?? null) : null)
            ?? $this->user()?->id;

        return [
            'date' => [
                'sometimes',
                'date_format:Y-m-d',
                Rule::unique('attendance_records')
                    ->ignore($record)
                    ->where('user_id', $userId),
            ],
            'clock_in' => [
                'sometimes',
                'required',
                'date_format:H:i:s',
            ],
            'clock_out' => [
                'sometimes',
                'nullable',
                'date_format:H:i:s',
            ],
            'comment' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    /**
     * 既存レコードと合わせた出勤・退勤時刻の前後関係を検証する。
     *
     * @param  Validator  $validator  検証対象のバリデータインスタンス
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->has('clock_in') || $validator->errors()->has('clock_out')) {
                return;
            }

            $record = $this->resolveAttendanceRecord();

            $clockInSource = $this->has('clock_in')
                ? $this->input('clock_in')
                : (is_object($record) ? ($record->clock_in ?? null) : null);

            $clockOutSource = $this->has('clock_out')
                ? $this->input('clock_out')
                : (is_object($record) ? ($record->clock_out ?? null) : null);

            if ($clockInSource === null || $clockInSource === '' || $clockOutSource === null || $clockOutSource === '') {
                return;
            }

            $start = $this->has('clock_in')
                ? $this->parseStrictTime((string) $clockInSource)
                : $this->parseTimeForComparison($clockInSource);

            $end = $this->has('clock_out')
                ? $this->parseStrictTime((string) $clockOutSource)
                : $this->parseTimeForComparison($clockOutSource);

            if ($start !== null && $end !== null && $end->lessThanOrEqualTo($start)) {
                $validator->errors()->add('clock_out', '退勤時刻は出勤時刻より後の時刻を指定してください。');
            }
        });
    }

    /**
     * バリデーションエラー時のカスタムメッセージを定義する。
     *
     * @return array<string, string> ルールキーをキーとしたエラーメッセージ配列
     */
    public function messages(): array
    {
        return [
            'date.required' => '勤怠日は必須です。',
            'date.date_format' => '勤怠日は YYYY-MM-DD 形式で指定してください。',
            'date.unique' => 'この日付の勤怠は既に登録されています。',
            'clock_in.required' => '出勤時刻は必須です。',
            'clock_in.date_format' => '出勤時刻は HH:MM:SS 形式で指定してください。',
            'clock_out.date_format' => '退勤時刻は HH:MM:SS 形式で指定してください。',
            'clock_out.after' => '退勤時刻は出勤時刻より後の時刻を指定してください。',
            'comment.max' => '備考は 255 文字以内で入力してください。',
        ];
    }

    /**
     * ルートモデルバインディングされた勤怠レコードを取得する。
     *
     * @return mixed 勤怠レコードモデル、または未取得時の値
     */
    private function resolveAttendanceRecord(): mixed
    {
        return $this->route('attendanceRecord')
            ?? $this->route('attendance')
            ?? $this->route('attendance_record');
    }

    /**
     * HH:MM:SS 形式の文字列を厳密に Carbon インスタンスへ変換する。
     *
     * @param  string  $time  検証対象の時刻文字列
     * @return Carbon|null 有効な H:i:s の場合は Carbon、それ以外は null
     */
    private function parseStrictTime(string $time): ?Carbon
    {
        try {
            $parsed = Carbon::createFromFormat('H:i:s', $time);

            return $parsed->format('H:i:s') === $time ? $parsed : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * 既存レコードの時刻フォーマット差を吸収して比較用 Carbon へ変換する。
     *
     * @param  mixed  $value  既存レコードの時刻値（文字列または DateTimeInterface）
     * @return Carbon|null 同一基準日（2000-01-01）に揃えた Carbon、解釈不能時は null
     */
    private function parseTimeForComparison(mixed $value): ?Carbon
    {
        if ($value instanceof DateTimeInterface) {
            return Carbon::createFromTime(
                (int) $value->format('H'),
                (int) $value->format('i'),
                (int) $value->format('s')
            );
        }

        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return null;
        }

        foreach (['H:i:s', 'H:i', 'Y-m-d H:i:s', 'Y-m-d H:i'] as $format) {
            try {
                $parsed = Carbon::createFromFormat($format, $trimmed);
                if ($parsed->format($format) === $trimmed) {
                    return Carbon::createFromTime(
                        (int) $parsed->format('H'),
                        (int) $parsed->format('i'),
                        (int) $parsed->format('s')
                    );
                }
            } catch (\Throwable) {
                // 次のフォーマットを試行
            }
        }

        return null;
    }
}
