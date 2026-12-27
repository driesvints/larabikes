<x-layout title="Forgot password">
    <section class="panel auth access">
        <div class="eyebrow"><i class="icon key"></i>Account recovery</div>
        @if (session('reset_requested'))
            <h1>Check your email</h1>
            <p role="status">If an account exists for that address, you’ll receive a password reset link.</p>
            <p>The link expires in one hour. If it hasn’t arrived after a minute, check your spam folder or <a href="{{ route('password.request') }}">try again</a>.</p>
        @else
            <h1>Forgot your password?</h1>
            <p>Enter the email you use for Larabikes and we’ll send you a link to reset your password.</p>
            <form method="post" action="{{ route('password.email') }}" class="stack">
                @csrf
                <label>Email<input type="email" name="email" value="{{ old('email') }}" required autocomplete="email"></label>
                <button class="button primary">Send reset link</button>
            </form>
        @endif
        <p><a href="{{ route('login') }}">Back to login</a></p>
    </section>
</x-layout>
