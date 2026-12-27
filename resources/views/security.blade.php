@php($user = auth()->user())
<x-layout title="Security">
    <section class="panel access">
        <div class="eyebrow"><i class="icon shield"></i>Account security</div>
        @if (isset($codes))
            <h1>Save your recovery codes</h1>
            <p>Two-factor authentication is on. Store these codes somewhere safe. Each works once if you lose your phone, and you won’t see them again.</p>
            <div class="endpoint credential">
                <code>{{ implode("\n", $codes) }}</code>
                <button class="button" type="button"><i class="icon copy"></i><span aria-live="polite">Copy codes</span></button>
            </div>
            <a class="button primary" href="{{ route('security') }}">I’ve saved my codes</a>
        @elseif ($user->two_factor_secret)
            <h1>Two-factor authentication</h1>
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
            <h1>Link your authenticator</h1>
            <p>Add Larabikes as a time-based account in your authenticator app. Enter this setup key or <a href="otpauth://totp/Larabikes:{{ rawurlencode($user->username) }}?secret={{ $secret }}&amp;issuer=Larabikes">open your authenticator</a> on this device.</p>
            <div class="endpoint credential">
                <code>{{ $secret }}</code>
                <button type="button" class="button"><i class="icon copy"></i><span aria-live="polite">Copy key</span></button>
            </div>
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
            <h1>Two-factor authentication</h1>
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
