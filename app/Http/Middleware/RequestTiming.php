<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequestTiming
{
    public function handle(Request $request, Closure $next): Response
    {
        $started = hrtime(true);
        $response = $next($request);
        $milliseconds = (hrtime(true) - $started) / 1_000_000;
        $response->headers->set('Server-Timing', 'app;dur='.number_format($milliseconds, 1, '.', ''));

        return $response;
    }
}
