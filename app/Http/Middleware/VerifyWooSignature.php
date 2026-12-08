<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use App\Models\Shop;

final class VerifyWooSignature
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
   public function handle(Request $request, Closure $next): Response
    {
        // pri aktiviranju webhook-a Woo šalje ping bez potpisa (telo: webhook_id=...)
        if (! $request->hasHeader('X-WC-Webhook-Signature') && $request->has('webhook_id')) {
            return response('', 200);
        }

        $host = parse_url((string) $request->header('X-WC-Webhook-Source'), PHP_URL_HOST);
        $shop = Shop::where('platform', 'woocommerce')->where('domain', $host)->first();

        $expected = base64_encode(hash_hmac('sha256', $request->getContent(), (string) $shop?->webhook_secret, true));

        if (! $shop || ! hash_equals($expected, (string) $request->header('X-WC-Webhook-Signature'))) {
            abort(401);
        }

        return $next($request);
    }
}
