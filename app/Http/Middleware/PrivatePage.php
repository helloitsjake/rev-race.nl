<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Garage, inloggen en wachtwoord (30-12-2026): nergens bewaren (ook niet voor de terugknop op een gedeelde
 * computer) en niet in een frame van een andere site te laden.
 */
class PrivatePage
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        if (! $request->routeIs('garage.photo')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
