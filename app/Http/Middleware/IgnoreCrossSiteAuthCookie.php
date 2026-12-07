<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Ignore Cross Site Auth Cookie
 *
 * The JWT cookie is SameSite=Lax, so browsers still send it when another site
 * navigates to Liman with a GET request (a link, a redirect). Requests the
 * browser marks as cross-site must not be authenticated by that cookie;
 * API clients that send an Authorization header are not affected.
 */
class IgnoreCrossSiteAuthCookie
{
    public function handle(Request $request, Closure $next)
    {
        if (strtolower((string) $request->headers->get('Sec-Fetch-Site')) === 'cross-site') {
            $request->cookies->remove('token');
        }

        return $next($request);
    }
}
