<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\ApiClient;

class AuthenticateApiClient {
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response {
        $key = (string) $request->header('X-Api-Key');
        $client = $key === '' ? null : ApiClient::where('key_hash', hash('sha256', $key))->first();

        if (! $client) {
            return response()->json(['message' => 'Invalid API key'], 401);
        }

        $client->forceFill(['last_used_at' => now()])->save();
        $request->attributes->set('api_client', $client);    // kontroler zna ko zove

        return $next($request);
    }
}
