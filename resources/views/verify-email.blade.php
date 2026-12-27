<x-layout title="Verify your email">
    <section class="panel auth access">
        <div class="eyebrow"><i class="icon shield"></i>Account security</div>
        <h1>Verify your email</h1>
        @if (session('verification_sent'))
            <p role="status">Verification link sent.</p>
            <p>Open the link we sent to <strong class="verification-email">{{ auth()->user()->email }}</strong> to continue. It expires in one hour.</p>
            <p>If you can’t find the email, check your spam folder or request a new link.</p>
        @else
            <p>Confirm that <strong class="verification-email">{{ auth()->user()->email }}</strong> belongs to you before continuing to Larabikes.</p>
            <p>We’ll send you a link that expires in one hour.</p>
        @endif
        <form class="stack" method="post" action="{{ route('verification.send') }}">
            @csrf
            <button class="button primary">{{ session('verification_sent') ? 'Resend verification link' : 'Send verification link' }}</button>
        </form>
    </section>
</x-layout>
