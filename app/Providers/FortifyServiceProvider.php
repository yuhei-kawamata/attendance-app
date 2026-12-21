<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Http\Requests\Auth\AdminLoginRequest;
use App\Http\Requests\Auth\UserLoginRequest;
use App\Http\Responses\LoginResponse;
use App\Http\Responses\LogoutResponse;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Laravel\Fortify\Fortify;
use Laravel\Fortify\Http\Requests\LoginRequest as FortifyLoginRequest;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(LoginResponseContract::class, LoginResponse::class);
        $this->app->singleton(LogoutResponseContract::class, LogoutResponse::class);
    }

    public function boot(): void
    {
        $this->app->bind(FortifyLoginRequest::class, function ($app) {
            return $this->isAdminRequest($app['request'])
                ? new AdminLoginRequest
                : new UserLoginRequest;
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        Fortify::createUsersUsing(CreateNewUser::class);

        Fortify::registerView(function () {
            return view('user.register');
        });

        Fortify::loginView(function (Request $request) {
            return $this->isAdminRequest($request)
                ? view('admin.admin-login')
                : view('user.user-login');
        });

        Fortify::authenticateUsing(function (Request $request) {
            $isAdmin = $this->isAdminRequest($request);

            $formRequest = $isAdmin
                ? AdminLoginRequest::createFrom($request)
                : UserLoginRequest::createFrom($request);

            $formRequest->setContainer(app())->setRedirector(app('redirect'));

            $validator = Validator::make(
                $formRequest->all(),
                $formRequest->rules(),
                $formRequest->messages(),
            );

            if (method_exists($formRequest, 'withValidator')) {
                $formRequest->withValidator($validator);
            }

            $validator->validate();

            $user = User::where('email', $request->input('email'))->first();

            $isValid = $user
                && Hash::check((string) $request->input('password'), $user->password)
                && (! $isAdmin || $user->admin_status);

            if (! $isValid) {
                throw ValidationException::withMessages([
                    'email' => ['ログイン情報が登録されていません'],
                ]);
            }

            return $user;
        });

        Fortify::verifyEmailView(function () {
            return view('auth.verify-email');
        });
    }

    private function isAdminRequest(Request $request): bool
    {
        return $request->is('admin/login', 'admin/*')
            || $request->input('login_type') === 'admin';
    }
}
