<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Browser-side protections added to every response */
class SecurityHeaders
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $h        = $response->headers;

        $defaults = [
            'X-Content-Type-Options'  => 'nosniff',
            'X-Frame-Options'         => 'SAMEORIGIN',
            'Referrer-Policy'         => 'strict-origin-when-cross-origin',
            'Permissions-Policy'      => 'camera=(), microphone=(), geolocation=(), payment=()',
            // not a full script policy (the pages use inline Alpine handlers): it stops framing, base-tag and form hijacking
            'Content-Security-Policy' => "base-uri 'self'; form-action 'self'; frame-ancestors 'self'; object-src 'none'",
        ];

        // HTTPS only: tell the browser never to come back over plain HTTP
        if ($request->isSecure()) {
            $defaults['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }

        foreach ($defaults as $name => $value) {
            if (! $h->has($name)) {
                $h->set($name, $value);
            }
        }

        // Pages for signed-in people are not kept by the browser, so "Back" after signing out shows nothing private
        if ($request->user() && str_contains((string) $h->get('Content-Type'), 'text/html')) {
            $h->set('Cache-Control', 'no-store, private');
        }

        // Same URL can answer with a page or JSON (the notification bell); never let Back show the wrong one
        if ($request->user()) {
            $h->set('Vary', trim($h->get('Vary', '') . ', Accept', ', '));
            if (str_contains((string) $h->get('Content-Type'), 'json')) {
                $h->set('Cache-Control', 'no-store, private');
            }
        }

        return $response;
    }
}
