<x-layout :title="$register ? 'Join Larabikes' : 'Log in'">
    <section class="panel auth">
        <h1>{{ $register ? 'Join Larabikes' : 'Welcome back' }}</h1>
        <form method="post" class="stack">
            @csrf
            @if (session('password_reset'))
                <span role="status">Password reset. Log in with your new password.</span>
            @endif
            @if ($register)<x-identity/>@endif
            <label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
            <label>Password<input type="password" name="password" required autocomplete="{{ $register ? 'new-password' : 'current-password' }}" @if ($register) minlength="10" maxlength="72" @endif></label>
            @if ($register)
                <small>Use at least 10 characters.</small>
                <label>Confirm password<input type="password" name="password_confirmation" required autocomplete="new-password"></label>
            @else
                <div class="bar">
                    <label class="check"><input type="checkbox" name="remember" value="1">Remember me</label>
                    <a class="danger" href="{{ route('password.request') }}">Forgot password?</a>
                </div>
            @endif
            <button class="button primary">{{ $register ? 'Create account' : 'Log in' }}</button>
        </form>
        @if ($register)
            <p>Already a member? <a href="{{ route('login') }}">Log in</a></p>
        @else
            <p>New to Larabikes? <a href="{{ route('register') }}">Create an account</a></p>
        @endif
    </section>
</x-layout>
