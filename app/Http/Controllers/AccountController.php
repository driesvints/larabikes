<?php

namespace App\Http\Controllers;

use App\Actions\SaveProfile;
use App\Actions\TwoFactor;
use App\Models\User;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class AccountController extends Controller
{
    private const PASSWORD_RULES = ['required', 'string', 'min:10', 'max:72', 'confirmed'];

    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => $request->string('email')->lower()->toString()]);
        $data = $request->validate(SaveProfile::identityRules() + [
            'email' => ['required', 'email', 'max:254', 'unique:users'],
            'password' => self::PASSWORD_RULES,
        ]);
        $user = User::create($data);
        Auth::login($user);
        $request->session()->regenerate();

        if (! $user->needsEmailVerification()) {
            return redirect()->intended(route('profile', $user->username));
        }

        event(new Registered($user));

        return to_route('verification.notice')->with('verification_sent', true);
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

        return redirect()->intended(route($user->needsEmailVerification() ? 'verification.notice' : 'home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    public function sendResetLink(Request $request): RedirectResponse
    {
        $data = $request->validate(['email' => 'required|email|max:254']);
        $email = strtolower($data['email']);
        defer(fn (): string => Password::sendResetLink(['email' => $email]));

        return to_route('password.request')->with('reset_requested', true);
    }

    public function resetPassword(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'token' => 'required|string',
            'email' => 'required|email|max:254',
            'password' => self::PASSWORD_RULES,
        ]);
        $data['email'] = strtolower($data['email']);

        $status = Password::reset($data, function (User $user, string $password): void {
            $user->password = $password;
            $user->setRememberToken(null);
            $user->save();
            event(new PasswordReset($user));
        });

        if ($status !== Password::PasswordReset) {
            return to_route('password.request')->withErrors(['email' => 'This reset link is invalid or expired. Please request a new one.']);
        }

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('login')->with('password_reset', true);
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'current_password' => 'bail|required|string|current_password:web',
            'password' => [...self::PASSWORD_RULES, 'different:current_password'],
            'code' => 'sometimes|string|max:32',
        ]);

        $user = $request->user();
        DB::transaction(function () use ($user, $data): void {
            $locked = User::lockForUpdate()->findOrFail($user->id);
            abort_unless($locked->password === $user->password, 409);
            if ($locked->two_factor_secret) {
                TwoFactor::consume($locked, $data['code'] ?? '');
            }
            $locked->password = $data['password'];
            $locked->setRememberToken(null);
            $locked->save();
            Password::deleteToken($locked);
        });

        $user->refresh();
        $request->session()->forget('setup');
        $request->session()->regenerate(true);

        return to_route('security')->with('password_updated', true);
    }

    public function update(Request $request, SaveProfile $save): RedirectResponse
    {
        $user = $request->user();
        $save->handle($user, $request->all());

        return to_route('profile', $user->username);
    }
}
