<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Symfony\Component\HttpFoundation\Response;

class ThrottleMessengerWebhook
{
    // Ограничение на 60 HTTP-запросов за минуту с одного IP
    private const int MAX_ATTEMPTS = 60;

    private const int DECAY_SECONDS = 60;

    public function handle(Request $request, Closure $next): Response
    {
        $key = 'messenger:webhook:' . $request->ip();

        if (RateLimiter::tooManyAttempts($key, self::MAX_ATTEMPTS)) {
            return response()->json([
                'message' => 'Too Many Requests',
            ], 429);
        }

        RateLimiter::hit($key, self::DECAY_SECONDS);

        return $next($request);
    }
}
