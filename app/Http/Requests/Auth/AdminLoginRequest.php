<?php

namespace App\Http\Requests\Auth;

use App\Models\User;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class AdminLoginRequest extends FortifyLoginRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'email' => 'required|email',
            'password' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'メールアドレスを入力してください',
            'email.email' => 'ログイン情報が登録されていません',
            'password.required' => 'パスワードを入力してください',
            'password.string' => 'ログイン情報が登録されていません',
        ];
    }

    public function withValidator($validator): void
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
