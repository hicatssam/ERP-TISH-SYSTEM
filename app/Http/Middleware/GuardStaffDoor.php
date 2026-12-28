<?php

namespace App\Http\Middleware;

use App\Support\StaffDoor;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Runs before the sign-in check, so a stranger is never even sent to the sign-in page. */
final class GuardStaffDoor
{
    public function handle(Request $request, Closure $next): Response
    {
        $signedIn = $request->user() !== null;

        // Pages for customers are let through before the setting is even read.
        if (! $signedIn && ($request->routeIs('home') || $this->isForStaff($request))
            && StaffDoor::isOn() && ! StaffDoor::knows($request)) {
            return $request->routeIs('home')
                ? redirect()->route('customer-menu.index')
                : response()->view('errors.closed-door', [], 404)->header('Cache-Control', 'no-store, private');
        }

        $response = $next($request);

        // Whoever is signed in keeps this device, so switching the protection on locks nobody out.
        if (($signedIn || $request->user() !== null) && StaffDoor::isOn() && ! StaffDoor::knows($request)) {
            $response->headers->setCookie(StaffDoor::cookie());
        }

        return $response;
    }

    private function isForStaff(Request $request): bool
    {
        if ($request->routeIs('login', 'login.post')) {
            return true;
        }

        foreach ($request->route()?->gatherMiddleware() ?? [] as $middleware) {
            if (is_string($middleware) && ($middleware === 'auth' || str_starts_with($middleware, 'auth:'))) {
                return true;
            }
        }

        return false;
    }
}
