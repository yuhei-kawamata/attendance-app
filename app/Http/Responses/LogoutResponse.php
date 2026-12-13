<?php

namespace App\Http\Responses;

use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LogoutResponse as LogoutResponseContract;
use Symfony\Component\HttpFoundation\Response;

class LogoutResponse implements LogoutResponseContract
{
    public function toResponse($request): Response
    {
        /** @var Request $request */
        if ($request->is('admin/*') || $request->input('logout_type') === 'admin') {
            return redirect('/admin/login');
        }

        return redirect('/login');
    }
}
