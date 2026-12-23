<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class TishMenuContextNoCache
{
    // TISH-QR-NO-CACHE-V5074
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        // Only dynamic menu reads. Keep assets, manifest, writes and
        // payment/stock processing unchanged.
        if (in_array($request->method(), ['GET', 'HEAD'], true)
            && ! $request->routeIs('customer-menu.manifest', 'customer-menu.push.public-key')) {
            $response->headers->set('Cache-Control', 'private, no-store, no-cache, max-age=0, must-revalidate');
            $response->headers->set('Pragma', 'no-cache');
            $response->headers->set('Expires', 'Thu, 01 Jan 1970 00:00:00 GMT');
            $response->headers->set('CDN-Cache-Control', 'no-store');
            $response->headers->set('Surrogate-Control', 'no-store');
            $response->headers->set('X-Tish-Menu-Context', 'v5074');
        }

        return $response;
    }
}
