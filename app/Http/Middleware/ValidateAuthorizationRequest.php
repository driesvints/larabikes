<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;
use Symfony\Component\HttpFoundation\Response;

class ValidateAuthorizationRequest
{
    public function __construct(private ClientRepository $clients) {}

    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->routeIs('passport.authorizations.authorize')) {
            return $next($request);
        }

        if ($request->query('code_challenge_method') !== 'S256' || ! is_string($request->query('code_challenge'))) {
            return response()->json(['error' => 'invalid_request', 'error_description' => 'Use S256 PKCE.'], 400);
        }

        $clientId = $request->query('client_id');
        $scope = $request->query('scope', Passport::$defaultScope);

        if (! is_string($clientId) || ! is_string($scope)) {
            return response()->json(['error' => 'invalid_request'], 400);
        }

        $client = $this->clients->findActive($clientId);
        if (array_diff(explode(' ', $scope), $client?->scopes ?? Passport::scopeIds())) {
            return response()->json(['error' => 'invalid_scope'], 400);
        }

        return $next($request);
    }
}
