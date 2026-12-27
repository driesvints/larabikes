<?php

namespace App\Http\Controllers;

use App\Actions\TwoFactor;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use ParagonIE\ConstantTime\Base32;

class TwoFactorController extends Controller
{
    public function challenge(Request $request): View|RedirectResponse
    {
        if ($request->session()->get('challenge.expires', 0) <= now()->timestamp) {
            return to_route('login')->withErrors(['code' => 'Please log in again. Your challenge expired.']);
        }

        return view('challenge');
    }

    public function verify(Request $request): RedirectResponse
    {
        $challenge = $request->session()->get('challenge');
        if (! $challenge || $challenge['expires'] <= now()->timestamp) {
            return to_route('login')->withErrors(['code' => 'Please log in again. Your challenge expired.']);
        }

        $data = $request->validate(['code' => 'required|string|max:32']);
        $user = DB::transaction(function () use ($challenge, $data): User {
            $user = User::lockForUpdate()->findOrFail($challenge['id']);
            TwoFactor::consume($user, $data['code']);
            $user->save();

            return $user;
        });

        $request->session()->forget('challenge');
        Auth::login($user, $challenge['remember']);

        return redirect()->intended(route($user->needsEmailVerification() ? 'verification.notice' : 'home'));
    }

    public function index(Request $request): Response
    {
        $setup = $request->session()->get('setup');
        $secret = $setup && $setup['id'] === $request->user()->id && $setup['expires'] > now()->timestamp
            ? decrypt($setup['key']) : null;

        return response()->view('security', compact('secret'))->header('Cache-Control', 'no-store, private');
    }

    public function start(Request $request): RedirectResponse
    {
        abort_if($request->user()->two_factor_secret, 409);
        $request->validate(['current_password' => 'bail|required|string|current_password:web']);
        $request->session()->put('setup', [
            'id' => $request->user()->id,
            'key' => encrypt(Base32::encodeUpper(random_bytes(20))),
            'expires' => now()->addMinutes(10)->timestamp,
        ]);

        return to_route('security');
    }

    public function cancel(Request $request): RedirectResponse
    {
        $request->session()->forget('setup');

        return to_route('security');
    }

    public function update(Request $request): Response|RedirectResponse
    {
        $data = $request->validate([
            'action' => 'required|string|in:enable,rotate,disable',
            'code' => 'required|string|max:32',
            'current_password' => 'exclude_if:action,enable|bail|required|string|current_password:web',
        ]);
        $setup = $request->session()->get('setup');
        if ($data['action'] === 'enable' && (! $setup || $setup['id'] !== $request->user()->id || $setup['expires'] <= now()->timestamp)) {
            return to_route('security')->withErrors(['code' => 'Setup expired. Start again to get a new key.']);
        }

        $codes = DB::transaction(function () use ($request, $data, $setup): ?array {
            $user = User::lockForUpdate()->findOrFail($request->user()->id);
            if ($data['action'] === 'enable') {
                abort_if($user->two_factor_secret, 409);
                $user->two_factor_secret = decrypt($setup['key']);
            }
            TwoFactor::consume($user, $data['code']);
            if ($data['action'] === 'disable') {
                $user->two_factor_secret = $user->two_factor_last_step = $user->two_factor_recovery_codes = null;
                $codes = null;
            } else {
                $codes = TwoFactor::replaceRecoveryCodes($user);
            }
            $user->setRememberToken(null);
            $user->save();

            return $codes;
        });

        $request->session()->forget('setup');
        if (! $codes) {
            return to_route('security')->with('status', 'Two-factor authentication disabled.');
        }

        return response()->view('security', compact('codes'))->header('Cache-Control', 'no-store, private');
    }
}
