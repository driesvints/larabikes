@use('App\Actions\AuthenticatorQrCode')
@php($user = auth()->user())
<x-layout title="Security">
    @if (!isset($codes) && !isset($secret))
        <section class="panel access">
            <div class="eyebrow"><i class="icon shield"></i>Account security</div>
            <h1>Change password</h1>
            @if (session('password_updated'))<p role="status">Password updated.</p>@endif
            <form method="post" action="{{ route('security.password') }}" class="stack">
                @csrf @method('PUT')
                <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
                <div class="password-fields">
                    <label>New password<input type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password"></label>
                    <label>Confirm new password<input type="password" name="password_confirmation" required minlength="10" maxlength="72" autocomplete="new-password"></label>
                </div>
                <small>Use at least 10 characters.</small>
                @if ($user->two_factor_secret)
                    <label>Authenticator or recovery code<input name="code" required autocomplete="one-time-code" autocapitalize="off" spellcheck="false"></label>
                @endif
                <button class="button primary">Update password</button>
            </form>
        </section>
    @endif
    <section class="panel access">
        @if (isset($codes))
            <h1>Save your recovery codes</h1>
            <p>Two-factor authentication is on. Store these codes somewhere safe. Each works once if you lose your phone, and you won’t see them again.</p>
            <div class="endpoint credential">
                <code>{{ implode("\n", $codes) }}</code>
                <button class="button" type="button"><i class="icon copy"></i><span aria-live="polite">Copy codes</span></button>
            </div>
            <a class="button primary" href="{{ route('security') }}">I’ve saved my codes</a>
        @elseif ($user->two_factor_secret)
            <h2>Two-factor authentication</h2>
            <p role="status">Enabled · {{ count($user->two_factor_recovery_codes) }} recovery codes left</p>
            <p>Confirm your password and enter a fresh code to make changes. Generating new recovery codes invalidates all previous ones.</p>
            <form method="post" class="stack">
                @csrf
                <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
                <label>Authenticator or recovery code<input name="code" required autocomplete="one-time-code" autocapitalize="off" spellcheck="false"></label>
                <div class="bar">
                    <button class="button" name="action" value="rotate">New recovery codes</button>
                    <button class="danger" name="action" value="disable">Disable two-factor</button>
                </div>
            </form>
        @elseif ($secret)
            @php($uri = 'otpauth://totp/Larabikes:'.rawurlencode($user->username).'?secret='.$secret.'&issuer=Larabikes')
            <div class="eyebrow"><i class="icon shield"></i>Two-factor authentication</div>
            <h1>Link your authenticator</h1>
            <p>Scan this QR code with your authenticator app or <a href="{{ $uri }}">open your authenticator</a> on this device.</p>
            <img class="setup-qr" width="245" height="245" src="{{ AuthenticatorQrCode::image($uri) }}" alt="QR code for setting up Larabikes in your authenticator app">
            <details class="manual-key">
                <summary>Enter a setup key manually</summary>
                <div class="endpoint credential">
                    <code>{{ $secret }}</code>
                    <button type="button" class="button"><i class="icon copy"></i><span aria-live="polite">Copy key</span></button>
                </div>
            </details>
            <form method="post" action="{{ route('security.cancel') }}" id="cancel">@csrf @method('DELETE')</form>
            <form method="post" class="stack">
                @csrf
                <label>Six-digit code<input name="code" required inputmode="numeric" pattern="[0-9]{6}" autocomplete="one-time-code" placeholder="000000"></label>
                <div class="bar">
                    <button form="cancel">Cancel</button>
                    <button class="button primary" name="action" value="enable">Enable two-factor</button>
                </div>
            </form>
        @else
            <h2>Two-factor authentication</h2>
            @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
            <p>Protect your account with a second step at login. After your password, you’ll enter a six-digit code from your authenticator app.</p>
            <form method="post" action="{{ route('security.start') }}" class="stack">
                @csrf
                <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
                <button class="button primary">Set up two-factor</button>
            </form>
        @endif
    </section>
</x-layout>
