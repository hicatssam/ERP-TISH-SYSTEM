<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * For the checks that every open page repeats in the background. One of them may arrive
 * between a save and the page that follows it; without this it would use up the message
 * of that save, and after a refusal everything that was typed.
 */
class KeepFlashForNextPage
{
    public function handle(Request $request, Closure $next): Response
    {
        $request->session()->reflash();

        return $next($request);
    }
}
