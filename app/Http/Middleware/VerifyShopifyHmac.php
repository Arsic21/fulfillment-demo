<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class VerifyShopifyHmac
{
    public function handle(Request $request, Closure $next): Response
    {
        $expected = base64_encode(hash_hmac(
            'sha256',
            $request->getContent(),                                // SIROVO telo zahteva
            (string) config('fulfillment.shopify.client_secret'),
            true                                                   // binarni izlaz, pa base64
        ));

        if (! hash_equals($expected, (string) $request->header('X-Shopify-Hmac-Sha256'))) {
            abort(401);
        }

        return $next($request);
    }
}