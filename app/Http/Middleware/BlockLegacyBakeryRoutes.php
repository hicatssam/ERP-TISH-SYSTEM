<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

final class BlockLegacyBakeryRoutes
{
    public function handle(Request $request, Closure $next): Response
    {
        $name = (string) $request->route()?->getName();

        foreach ([
            'cake-orders',
            'showroom-cake-requests',
            'showroom-cake-daily-reports',
            'showroom-sweets-requests',
            'showroom-daily-reports',
            'reports.showroom-sweets-requests',
            'reports.tomorrow-preparation',
        ] as $prefix) {
            if (
                $name === $prefix ||
                str_starts_with($name, $prefix . '.')
            ) {
                abort(404);
            }
        }

        return $next($request);
    }
}
