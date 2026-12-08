<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\DB;

final class RequestTiming
{
    public function handle(Request $request, Closure $next): Response
    {
        $start = microtime(true);                      // PRE kontrolera
        $queries = 0;
        DB::listen(function () use (&$queries) {
            $queries++;
        });

        $response = $next($request);                   // ovde prolaze ostali middleware i kontroler

        $ms = (int) round((microtime(true) - $start) * 1000);   // POSLE kontrolera
        $response->headers->set('X-Response-Time', "{$ms}ms");
        $response->headers->set('X-Query-Count', (string) $queries);

        return $response;
    }
}