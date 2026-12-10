<?php

namespace App\Http\Middleware;

use App\Support\Beheer;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Alleen ingelogde beheerders op /beheer (8-12-2026). Nooit cachen, nooit indexeren. */
class EnsureBeheer
{
    public function handle(Request $request, Closure $next): Response
    {
        $email = Beheer::check($request->cookie(Beheer::COOKIE));
        if (! $email) {
            return redirect()->guest(route('beheer.login'));
        }
        $request->attributes->set('beheer', $email);
        view()->share('beheerUser', Beheer::find($email) + ['email' => $email]);

        return self::headers($next($request));
    }

    public static function headers(Response $response): Response
    {
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'same-origin');

        return $response;
    }
}
