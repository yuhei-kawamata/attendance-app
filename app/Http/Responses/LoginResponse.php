<?php

namespace App\Http\Responses;

use Illuminate\Http\JsonResponse;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): Response
    {
        $user = $request->user();

        if ($user?->admin_status) {
            $home = '/admin/attendance/list';
        } elseif ($user && $user->hasVerifiedEmail()) {
            $home = route('verification.notice');
        } else {
            $home = '/attendance';
        }

        return $request->wantsJson()
            ? new JsonResponse('', 204)
            : redirect()->intended($home);
    }
}
