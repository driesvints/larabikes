<?php

namespace App\Http\Controllers;

use App\Actions\Photos;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AccountController extends Controller
{
    public function register(Request $request): RedirectResponse
    {
        $request->merge(['email' => $request->string('email')->lower()->toString()]);
        $data = $request->validate($this->identityRules() + [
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
        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        $request->session()->regenerate();

        return redirect()->intended(route('home'));
    }

    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return to_route('home');
    }

    public function update(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate($this->identityRules($user) + [
            'description' => 'nullable|string|max:1000',
            'website' => 'nullable|url:http,https|max:2048',
            'avatar' => ['sometimes', ...Photos::RULES],
            'banner' => ['sometimes', ...Photos::RULES],
        ]);
        $stored = $old = [];
        try {
            foreach (['avatar' => 384, 'banner' => 1920] as $field => $size) {
                if (isset($data[$field])) {
                    $old[] = $user->$field;
                    $stored[] = $data[$field] = Photos::store($data[$field], $size);
                } elseif ($request->boolean('remove_'.$field)) {
                    $old[] = $user->$field;
                    $data[$field] = null;
                }
            }
            $user->update($data);
        } catch (Throwable $error) {
            Photos::remove($stored);
            throw $error;
        }
        Photos::remove($old);

        return to_route('profile', $user->username);
    }

    private function identityRules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9_]{3,30}$/', Rule::unique('users')->ignore($user)],
        ];
    }
}
