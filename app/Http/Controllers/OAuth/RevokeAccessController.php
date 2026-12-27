<?php

namespace App\Http\Controllers\OAuth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Passport\AuthCode;
use Laravel\Passport\RefreshToken;

class RevokeAccessController
{
    public function __invoke(Request $request, string $client): RedirectResponse
    {
        $user = $request->user();
        $tokens = $user->tokens()->whereNull('name')->where('client_id', $client);
        abort_unless($tokens->exists(), 404);

        $tokens->getConnection()->transaction(function () use ($tokens, $user, $client): void {
            AuthCode::where('user_id', $user->id)->where('client_id', $client)->update(['revoked' => true]);
            RefreshToken::whereIn('access_token_id', (clone $tokens)->select('id'))->update(['revoked' => true]);
            $tokens->update(['revoked' => true]);
        });

        return to_route('developers')->withFragment('connections')->with('status', 'Access revoked.');
    }
}
