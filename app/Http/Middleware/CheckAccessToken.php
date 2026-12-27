<?php

namespace App\Http\Middleware;

use Illuminate\Auth\AuthenticationException;
use Laravel\Passport\AccessToken;
use Laravel\Passport\Contracts\ScopeAuthorizable;
use Laravel\Passport\Http\Middleware\CheckToken;

class CheckAccessToken extends CheckToken
{
    protected function validate(ScopeAuthorizable $token, string ...$params): void
    {
        // Passport's first-party cookie provides a transient token with every scope.
        if (! $token instanceof AccessToken) {
            throw new AuthenticationException;
        }

        parent::validate($token, ...$params);
    }
}
