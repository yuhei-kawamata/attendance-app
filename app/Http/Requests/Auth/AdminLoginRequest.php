<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Validator;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class AdminLoginRequest extends FortifyLoginRequest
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
     * バリデーションルールを定義する。
     *
     * @return array フィールド名をキーとしたバリデーションルール配列
     */
    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required|string',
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
            'email.required' => 'メールアドレスを入力してください',
            'email.email' => 'ログイン情報が登録されていません',
            'password.required' => 'パスワードを入力してください',
            'password.string' => 'ログイン情報が登録されていません',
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
        $validator->after(function ($validator) {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $user = User::where('email', $this->input('email'))->first();

            if (
                ! $user
                || ! Hash::check((string) $this->input('password'), $user->password)
                || ! $user->admin_status
            ) {
                $validator->errors()->add('email', 'ログイン情報が登録されていません');
            }
        });
    }
}
