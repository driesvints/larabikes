<?php

namespace App\Http\Controllers;

use DateInterval;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use Laravel\Passport\Passport;

class ApiTokenController extends Controller
{
    public function index(Request $request): View
    {
        $tokens = $request->user()->tokens()->whereNotNull('name')->where('revoked', false)->latest()->get();

        return view('tokens', compact('tokens'));
    }

    public function store(Request $request): Response
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'access' => ['required', 'string', 'in:read,write'],
            'days' => ['required', 'integer', 'in:7,30,90,365'],
            'current_password' => ['bail', 'required', 'string', 'current_password:web'],
        ]);

        $previous = Passport::personalAccessTokensExpireIn();
        try {
            Passport::personalAccessTokensExpireIn(new DateInterval('P'.$data['days'].'D'));
            $token = $request->user()->createToken($data['name'], $data['access'] === 'write' ? ['read', 'write'] : ['read']);
        } finally {
            Passport::personalAccessTokensExpireIn($previous);
        }

        return response()->view('tokens', ['secret' => $token->accessToken])->header('Cache-Control', 'no-store, private');
    }

    public function destroy(Request $request, string $token): RedirectResponse
    {
        $request->user()->tokens()->whereNotNull('name')->findOrFail($token)->revoke();

        return to_route('tokens.index')->with('status', 'Token revoked.');
    }
}
