<x-layout title="Reset password">
    <section class="panel auth access">
        <div class="eyebrow"><i class="icon key"></i>Account recovery</div>
        <h1>Reset your password</h1>
        <form method="post" action="{{ route('password.update') }}" class="stack">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">
            <label>Email<input type="email" name="email" value="{{ old('email', request()->string('email')) }}" required autocomplete="email"></label>
            <label>New password<input type="password" name="password" required minlength="10" maxlength="72" autocomplete="new-password"></label>
            <small>Use at least 10 characters.</small>
            <label>Confirm new password<input type="password" name="password_confirmation" required minlength="10" maxlength="72" autocomplete="new-password"></label>
            <button class="button primary">Reset password</button>
        </form>
        <p><a href="{{ route('login') }}">Back to login</a></p>
    </section>
</x-layout>
