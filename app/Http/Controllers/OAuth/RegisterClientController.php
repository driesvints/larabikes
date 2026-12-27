<?php

namespace App\Http\Controllers\OAuth;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Laravel\Passport\ClientRepository;
use Laravel\Passport\Passport;

class RegisterClientController
{
    public function __invoke(Request $request, ClientRepository $clients): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'client_name' => ['sometimes', 'required', 'string', 'max:255'],
            'token_endpoint_auth_method' => ['sometimes', 'in:none,client_secret_post,client_secret_basic'],
            'grant_types' => ['sometimes', 'array', 'list', 'contains:authorization_code'],
            'grant_types.*' => ['in:authorization_code,refresh_token'],
            'response_types' => ['sometimes', 'array', 'list', 'size:1'],
            'response_types.*' => ['in:code'],
            'scope' => ['sometimes', 'required', 'string', 'max:255'],
            'redirect_uris' => ['required', 'array', 'list', 'max:10'],
            'redirect_uris.*' => ['bail', 'required', 'string', 'max:1024', 'url:http,https', function (string $key, string $uri, Closure $fail): void {
                $parts = parse_url($uri);
                $loopback = in_array($parts['host'] ?? '', ['localhost', '127.0.0.1', '[::1]'], true);

                if (! isset($parts['host']) || isset($parts['user']) || str_contains($uri, '#') || (! $loopback && $parts['scheme'] !== 'https')) {
                    $fail('Use HTTPS or a loopback address, without credentials or a fragment.');
                }
            }],
        ]);

        if ($validator->fails()) {
            $errors = $validator->errors();

            return response()->json([
                'error' => $errors->first('redirect_uris*') ? 'invalid_redirect_uri' : 'invalid_client_metadata',
                'error_description' => $errors->first(),
            ], 400);
        }

        $data = $validator->validated();
        $scopes = explode(' ', $data['scope'] ?? Passport::$defaultScope);

        if (array_diff($scopes, Passport::scopeIds())) {
            return response()->json(['error' => 'invalid_client_metadata', 'error_description' => 'Unknown scope.'], 400);
        }

        // Some clients prefer a secret at registration. We only issue public PKCE clients.
        $client = $clients->createAuthorizationCodeGrantClient(
            name: $data['client_name'] ?? parse_url($data['redirect_uris'][0], PHP_URL_HOST),
            redirectUris: $data['redirect_uris'],
            confidential: false,
        );
        $client->forceFill(['scopes' => $scopes])->save();

        return response()->json([
            'client_id' => $client->id,
            'client_name' => $client->name,
            'redirect_uris' => $client->redirect_uris,
            'grant_types' => $client->grant_types,
            'response_types' => ['code'],
            'token_endpoint_auth_method' => 'none',
            'scope' => implode(' ', $scopes),
        ], 201);
    }
}
