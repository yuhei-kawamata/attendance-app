<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class IndexAttendanceRecordRequest extends FormRequest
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
     * 勤怠一覧表示API用のバリデーションルールを定義する。
     *
     * @return array フィールド名をキーとしたバリデーションルール配列
     */
    public function rules(): array
    {
        return [
            'user_id' => 'nullable|integer|exists:users,id',
            'date' => 'nullable|date|date_format:Y-m-d',
            'month' => 'nullable|string|date_format:Y-m',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:100',
        ];
    }
}
