<?php

namespace App\Http\Middleware;

use App\Http\Controllers\AdminApplicationController;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class DispatchCorrectionRequestList
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->admin_status) {
            $result = app()->call([app(AdminApplicationController::class), 'index']);

            return $result instanceof Response
                ? $result
                : response($result);
        }

        return $next($request);
    }
}
