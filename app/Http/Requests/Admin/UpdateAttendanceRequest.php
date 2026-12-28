<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAttendanceRequest extends FormRequest
{
    /**
     * リクエストの実行権限を判定する。
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * バリデーション前に時刻の HH:MM:SS 正規化と休憩の空行除外を行う。
     */
    protected function prepareForValidation(): void
    {
        $merge = [];

        foreach (['new_clock_in', 'new_clock_out'] as $field) {
            if ($this->has($field) && $this->input($field) !== null) {
                $val = trim((string) $this->input($field));
                $merge[$field] = $this->normalizeTimeString($val);
            }
        }

        $breakIns = $this->input('new_break_in', []);
        $breakOuts = $this->input('new_break_out', []);

        if (is_array($breakIns) || is_array($breakOuts)) {
            $insCollection = collect((array) $breakIns);
            $outsCollection = collect((array) $breakOuts);

            $entries = $insCollection->keys()
                ->merge($outsCollection->keys())
                ->unique()
                ->map(function ($key) use ($insCollection, $outsCollection): array {
                    $inRaw = trim((string) $insCollection->get($key, ''));
                    $outRaw = trim((string) $outsCollection->get($key, ''));

                    $in = $inRaw !== '' ? $this->normalizeTimeString($inRaw) : null;
                    $out = $outRaw !== '' ? $this->normalizeTimeString($outRaw) : null;

                    return [
                        'key' => $key,
                        'in' => $in,
                        'out' => $out,
                    ];
                })
                ->filter(fn (array $row): bool => $row['in'] !== null || $row['out'] !== null);

            $merge['new_break_in'] = $entries->pluck('in', 'key')->all();
            $merge['new_break_out'] = $entries->pluck('out', 'key')->all();
        }

        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * バリデーションルールを定義する。
     *
     * @return array<string, string>
     */
    public function rules(): array
    {
        return [
            'new_clock_in' => 'required|date_format:H:i:s',
            'new_clock_out' => 'required|date_format:H:i:s',
            'new_break_in' => 'nullable|array',
            'new_break_in.*' => 'nullable|date_format:H:i:s',
            'new_break_out' => 'nullable|array',
            'new_break_out.*' => 'nullable|date_format:H:i:s',
            'comment' => 'required|string|max:255',
        ];
    }

    /**
     * 時刻の前後関係・勤務時間内かどうかなどの追加検証を行う。
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $clockInRaw = $this->input('new_clock_in');
            $clockOutRaw = $this->input('new_clock_out');

            $hasClockInError = $validator->errors()->has('new_clock_in');
            $hasClockOutError = $validator->errors()->has('new_clock_out');

            $clockIn = (! $hasClockInError && is_string($clockInRaw))
                ? $this->parseTime($clockInRaw)
                : null;
            $clockOut = (! $hasClockOutError && is_string($clockOutRaw))
                ? $this->parseTime($clockOutRaw)
                : null;

            if ($clockIn !== null && $clockOut !== null && $clockIn->gt($clockOut)) {
                $validator->errors()->add('new_clock_out', '出勤時間もしくは退勤時間が不適切な値です');
            }

            $breakIns = collect((array) $this->input('new_break_in', []));
            $breakOuts = collect((array) $this->input('new_break_out', []));

            $breakIns->keys()
                ->merge($breakOuts->keys())
                ->unique()
                ->each(function ($key) use ($validator, $breakIns, $breakOuts, $clockIn, $clockOut): void {
                    $inRaw = $breakIns->get($key);
                    $outRaw = $breakOuts->get($key);

                    $hasBreakInError = $validator->errors()->has("new_break_in.{$key}");
                    $hasBreakOutError = $validator->errors()->has("new_break_out.{$key}");

                    $in = (! $hasBreakInError && $inRaw !== null)
                        ? $this->parseTime((string) $inRaw)
                        : null;
                    $out = (! $hasBreakOutError && $outRaw !== null)
                        ? $this->parseTime((string) $outRaw)
                        : null;

                    $breakInKey = "new_break_in.{$key}";
                    $breakOutKey = "new_break_out.{$key}";
                    $addedBreakInRangeError = false;

                    if ($in !== null && $clockIn !== null && $clockOut !== null) {
                        if ($in->lt($clockIn) || $in->gt($clockOut)) {
                            $validator->errors()->add($breakInKey, '休憩時間が不適切な値です');
                            $addedBreakInRangeError = true;
                        }
                    }

                    if ($out !== null && $clockOut !== null && $out->gt($clockOut)) {
                        $validator->errors()->add($breakOutKey, '休憩時間もしくは退勤時間が不適切な値です');
                    }

                    if ($in !== null && $out !== null && $out->lt($in) && ! $addedBreakInRangeError) {
                        $validator->errors()->add($breakInKey, '休憩時間が不適切な値です');
                    }
                });
        });
    }

    /**
     * バリデーションエラー時のカスタムメッセージを定義する。
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'new_clock_in.required' => '出勤時間を入力してください',
            'new_clock_in.date_format' => '出勤時間は HH:MM:SS 形式で入力してください',
            'new_clock_out.required' => '退勤時間を入力してください',
            'new_clock_out.date_format' => '退勤時間は HH:MM:SS 形式で入力してください',
            'new_break_in.*.date_format' => '休憩開始時間は HH:MM:SS 形式で入力してください',
            'new_break_out.*.date_format' => '休憩終了時間は HH:MM:SS 形式で入力してください',
            'comment.required' => '備考を記入してください',
        ];
    }

    /**
     * HH:MM 形式の文字列を HH:MM:SS に補完する。
     */
    private function normalizeTimeString(string $value): string
    {
        return preg_match('/^\d{2}:\d{2}$/', $value) === 1
            ? $value.':00'
            : $value;
    }

    /**
     * H:i:s または H:i 形式の文字列を Carbon に変換する。
     */
    private function parseTime(string $time): ?Carbon
    {
        foreach (['H:i:s', 'H:i'] as $format) {
            try {
                return Carbon::createFromFormat($format, $time);
            } catch (\Throwable) {
                // 次のフォーマットを試行
            }
        }

        return null;
    }
}
