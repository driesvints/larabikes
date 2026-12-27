<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RequireVerifiedEmail
{
    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->routeIs('verification.*')) {
            abort_unless(config('auth.email_verification'), 404);
        } elseif ($request->user()?->needsEmailVerification() && ! $request->routeIs('logout')) {
            abort_if(! $request->hasSession() || $request->expectsJson(), 403, 'Verify your email address on Larabikes first.');

            if ($request->isMethod('GET')) {
                return redirect()->guest(route('verification.notice'));
            }

            return to_route('verification.notice');
        }

        return $next($request);
    }
}
