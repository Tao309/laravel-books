<?php

namespace App\Http\Middleware;

use App\Auth\CustomUserProvider;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

readonly class UserSecurity
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        Auth::attempt([CustomUserProvider::TOKEN => $request->bearerToken()], true);

        if (! Auth::check()) {
            throw new AccessDeniedHttpException('Access denied, please authenticate first');
        }

        return $next($request);
    }
}
