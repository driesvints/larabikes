@props(['title' => null, 'description' => null, 'shareImage' => null, 'shareType' => 'website'])
@php
    $pageTitle = $title ? $title.' · Larabikes' : 'Larabikes · Bikes of the Laravel community';
    $description = $description ? Str::limit(Str::squish($description), 180) : 'Discover the road, gravel, mountain and time trial bikes of the Laravel community. Share your own ride on Larabikes.';
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $description }}">
    @if ($shareImage)
        <x-social :title="$pageTitle" :description="$description" :image="$shareImage" :type="$shareType"/>
    @endif
    <link rel="icon" href="/images/mark.svg" type="image/svg+xml">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body id="top">
    <header class="wrap bar">
        <a href="{{ route('home') }}" class="brand"><img src="/images/mark.svg" alt="" width="43" height="29">Larabikes</a>
        <nav aria-label="Account">
            @guest
                <a href="{{ route('login') }}">Log in</a>
                <a href="{{ route('register') }}" class="button primary">Join Larabikes <i class="icon forward"></i></a>
            @elseif (auth()->user()->needsEmailVerification())
                <form method="post" action="{{ route('logout') }}">@csrf<button>Log out</button></form>
            @else
                <a class="button primary" href="{{ route('bikes.create') }}"><i class="icon plus"></i>Add bike</a>
                <details class="account">
                    <summary aria-label="Account menu"><x-avatar :user="auth()->user()"/><i class="icon down"></i></summary>
                    <div>
                        <a href="{{ route('profile', auth()->user()->username) }}">My bikes</a>
                        <a href="{{ route('settings') }}">Edit profile</a>
                        <a href="{{ route('security') }}">Security</a>
                        <a href="{{ route('tokens.index') }}">API tokens</a>
                        <a href="{{ route('developers') }}#connections">Connected apps</a>
                        <form method="post" action="{{ route('logout') }}">@csrf<button>Log out</button></form>
                    </div>
                </details>
            @endguest
        </nav>
    </header>
    <main class="wrap">
        @if ($errors->any())
            <div class="alert" role="alert">@foreach ($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>
        @endif
        {{ $slot }}
    </main>
    <footer>
        <div class="wrap bar">
            <div class="credits">
                <span>Made for the <a href="https://laravel.com">Laravel</a> community</span>
                <span>Hosted on <a href="https://laravel.com/cloud">Laravel Cloud</a></span>
                <span>Open-sourced at <a href="https://github.com/driesvints/larabikes">GitHub</a></span>
            </div>
            <nav aria-label="More">
                <a href="{{ route('developers') }}#api">API</a>
                <a href="{{ route('mcp') }}">MCP</a>
                <a href="#top" aria-label="Back to top"><span>Back to top</span> <i class="icon up"></i></a>
            </nav>
        </div>
    </footer>
</body>
</html>
