<x-layout title="Verify login">
    <section class="panel auth access">
        <div class="eyebrow"><i class="icon shield"></i>Two-factor authentication</div>
        <h1>Verify your login</h1>
        <p>Enter the six-digit code from your authenticator app or one of your saved recovery codes.</p>
        <form method="post" class="stack">
            @csrf
            <label>Authenticator or recovery code<input name="code" required autofocus autocomplete="one-time-code" autocapitalize="off" spellcheck="false"></label>
            <button class="button primary">Verify and log in</button>
        </form>
        <p><a href="{{ route('login') }}">Back to login</a></p>
    </section>
</x-layout>
