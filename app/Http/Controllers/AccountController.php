<?php

namespace App\Http\Controllers;

use App\Actions\SaveProfile;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => $request->string('email')->lower()->toString()]);
        $data = $request->validate(SaveProfile::identityRules() + [
            'email' => ['required', 'email', 'max:254', 'unique:users'],
            'password' => ['required', 'string', 'min:10', 'max:72', 'confirmed'],
        ]);
        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('profile', $user->username));
    }

    public function login(Request $request): RedirectResponse
    {
        $credentials = $request->validate(['email' => 'required|email', 'password' => 'required|string']);
        $credentials['email'] = strtolower($credentials['email']);
        $request->session()->forget('challenge');
        if (! Auth::validate($credentials)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        $user = Auth::getLastAttempted();
        if ($user->two_factor_secret) {
            $request->session()->regenerate(true);
            $request->session()->put('challenge', [
                'id' => $user->id,
                'remember' => $request->boolean('remember'),
                'expires' => now()->addMinutes(5)->timestamp,
            ]);

            return to_route('challenge');
        }

        Auth::getProvider()->rehashPasswordIfRequired($user, $credentials);
        Auth::login($user, $request->boolean('remember'));

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    public function update(Request $request, SaveProfile $save): RedirectResponse
    {
        $user = $request->user();
        $save->handle($user, $request->all());

        return to_route('profile', $user->username);
    }
}
