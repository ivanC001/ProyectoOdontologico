<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Symfony\Component\HttpFoundation\Response;

/**
 * Applies the "password-reset" rate limiter to Fortify's password reset
 * POST routes (registered by Fortify without an IP-based throttle) and to
 * the invitation acceptance route.
 */
class ThrottlePasswordResets
{
    public function __construct(protected ThrottleRequests $throttle) {}

    public function handle(Request $request, Closure $next): Response
    {
        if ($request->isMethod('post') && $request->routeIs('password.email', 'password.update', 'invitation.store')) {
            return $this->throttle->handle($request, $next, 'password-reset');
        }

        return $next($request);
    }
}
