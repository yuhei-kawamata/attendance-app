<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ExportAttendanceRequest extends FormRequest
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
     * バリデーション前に空文字の year_month を null に正規化する。
     *
     * @return void 正規化処理を終えたあと復帰する
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('year_month') && trim((string) $this->input('year_month')) === '') {
            $this->merge(['year_month' => null]);
        }
    }

    /**
     * CSV エクスポート用のバリデーションルールを定義する。
     *
     * @return array フィールド名をキーとしたバリデーションルール配列
     */
    public function rules(): array
    {
        return [
            'user_id' => [
                'required',
                'integer',
                'exists:users,id',
            ],

            'year_month' => [
                'nullable',
                'string',
                'regex:/\A\d{4}-(0[1-9]|1[0-2])\z/',
                'date_format:Y-m',
            ],
        ];
    }

    /**
     * バリデーションエラー時のカスタムメッセージを定義する。
     *
     * @return array ルールキーをキーとしたエラーメッセージ配列
     */
    public function messages(): array
    {
        return [
            'user_id.required' => '対象ユーザーを指定してください',
            'user_id.integer' => '対象ユーザーの指定が不正です',
            'user_id.exists' => '指定されたユーザーが存在しません',
            'year_month.regex' => '対象月は YYYY-MM（01〜12）形式で指定してください',
            'year_month.date_format' => '対象月は YYYY-MM（01〜12）形式で指定してください',
        ];
    }
}
