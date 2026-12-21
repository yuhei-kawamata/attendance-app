<?php

namespace App\Http\Requests\Admin;

use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class UpdateAttendanceRequest extends FormRequest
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
     * バリデーション前に休憩入力の前後空白除去と空行除外を行う。
     *
     * @return void 入力値を正規化したあと復帰する
     */
    protected function prepareForValidation(): void
    {
        $breakIns = $this->input('new_break_in', []);
        $breakOuts = $this->input('new_break_out', []);

        if (! is_array($breakIns) && ! is_array($breakOuts)) {
            return;
        }

        $insCollection = collect((array) $breakIns);
        $outsCollection = collect((array) $breakOuts);

        $entries = $insCollection->keys()
            ->merge($outsCollection->keys())
            ->unique()
            ->map(function ($key) use ($insCollection, $outsCollection): array {
                $in = trim((string) $insCollection->get($key, ''));
                $out = trim((string) $outsCollection->get($key, ''));

                return [
                    'key' => $key,
                    'in' => $in !== '' ? $in : null,
                    'out' => $out !== '' ? $out : null,
                ];
            })
            ->filter(fn (array $row): bool => $row['in'] !== null || $row['out'] !== null);

        $this->merge([
            'new_break_in' => $entries->pluck('in', 'key')->all(),
            'new_break_out' => $entries->pluck('out', 'key')->all(),
        ]);
    }

    /**
     * バリデーションルールを定義する。
     *
     * @return array フィールド名をキーとしたバリデーションルール配列
     */
    public function rules(): array
    {
        return [
            'new_clock_in' => 'required|date_format:H:i',
            'new_clock_out' => 'required|date_format:H:i',
            'new_break_in' => 'nullable|array',
            'new_break_in.*' => 'nullable|date_format:H:i',
            'new_break_out' => 'nullable|array',
            'new_break_out.*' => 'nullable|date_format:H:i',
            'comment' => 'required|string|max:255',
        ];
    }

    /**
     * 時刻の前後関係・勤務時間内かどうかなどの追加検証を行う。
     *
     * @param  Validator  $validator  検証対象のバリデータインスタンス
     * @return void 追加検証を登録したあと復帰する
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $clockInRaw = $this->input('new_clock_in');
            $clockOutRaw = $this->input('new_clock_out');

            $hasClockInError = $validator->errors()->has('new_clock_in');
            $hasClockOutError = $validator->errors()->has('new_clock_out');

            $clockIn = (! $hasClockInError && is_string($clockInRaw))
                ? Carbon::createFromFormat('H:i', $clockInRaw)
                : null;
            $clockOut = (! $hasClockOutError && is_string($clockOutRaw))
                ? Carbon::createFromFormat('H:i', $clockOutRaw)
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
                        ? Carbon::createFromFormat('H:i', (string) $inRaw)
                        : null;
                    $out = (! $hasBreakOutError && $outRaw !== null)
                        ? Carbon::createFromFormat('H:i', (string) $outRaw)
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
     * @return array ルールキーをキーとしたエラーメッセージ配列
     */
    public function messages(): array
    {
        return [
            'new_clock_in.required' => '出勤時間を入力してください',
            'new_clock_in.date_format' => '出勤時間は HH:MM 形式で入力してください',
            'new_clock_out.required' => '退勤時間を入力してください',
            'new_clock_out.date_format' => '退勤時間は HH:MM 形式で入力してください',
            'new_break_in.*.date_format' => '休憩開始時間は HH:MM 形式で入力してください',
            'new_break_out.*.date_format' => '休憩終了時間は HH:MM 形式で入力してください',
            'comment.required' => '備考を記入してください',
        ];
    }
}
