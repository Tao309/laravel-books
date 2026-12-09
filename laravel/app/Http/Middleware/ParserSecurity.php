<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class ParserSecurity
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $isParserEnabled = config('parser.enabled') ?? false;

        if (! $isParserEnabled) {
            throw new AccessDeniedHttpException('Parser is disabled.');
        }

        return $next($request);
    }
}
