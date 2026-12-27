<?php

namespace App\Http\Controllers\OAuth;

use Laravel\Passport\Passport;

class MetadataController
{
    public function resource(string $path = 'mcp'): array
    {
        return [
            'resource' => url('/'.$path),
            'authorization_servers' => [url('/')],
            'scopes_supported' => $path === 'api' ? ['read', 'write'] : ['read', 'mcp:use', 'mcp:write'],
        ];
    }

    public function server(): array
    {
        return [
            'issuer' => url('/'),
            'authorization_endpoint' => route('passport.authorizations.authorize'),
            'token_endpoint' => route('passport.token'),
            'registration_endpoint' => route('mcp.oauth.register'),
            'response_types_supported' => ['code'],
            'code_challenge_methods_supported' => ['S256'],
            'grant_types_supported' => ['authorization_code', 'refresh_token'],
            'token_endpoint_auth_methods_supported' => ['none'],
            'scopes_supported' => Passport::scopeIds(),
        ];
    }
}
