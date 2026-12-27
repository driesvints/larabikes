@use('App\Actions\ShareImage')
@use('App\Models\Bike')
<x-layout
    :title="$user ? $user->name.' (@'.$user->username.')' : null"
    :description="$user ? ($user->description ?: 'Explore bikes shared by @'.$user->username.' on Larabikes.') : null"
    :share-image="$user ? (new ShareImage($user))->url() : asset('images/larabikes.jpg')"
    :share-type="$user ? 'profile' : 'website'"
>
    @if ($user)
        <section class="profile">
            @if ($user->banner)
                <img class="banner" src="{{ $user->bannerUrl() }}" alt="">
            @endif
            <div class="bar">
                <x-avatar :user="$user"/>
                @if ($user->is(auth()->user()))
                    <a class="button" href="{{ route('settings') }}">Edit profile</a>
                @endif
            </div>
            <h1>{{ $user->name }}</h1>
            <div class="handle">{{ '@'.$user->username }}</div>
            @if ($user->description)<p class="description">{{ $user->description }}</p>@endif
            @if ($user->website)
                <a class="website" rel="me nofollow ugc noreferrer" href="{{ $user->website }}"><i class="icon link"></i>{{ parse_url($user->website, PHP_URL_HOST) }}</a>
            @endif
        </section>
    @else
        <section class="hero" style="--art: url('/images/alps.webp')">
            <h1>Bikes of the<br><span>Laravel</span> community.</h1>
            <p>Discover what developers ride and share your own bike.</p>
        </section>
    @endif

    <form class="filters bar" role="search" action="{{ url()->current() }}" data-seed="{{ $seed }}">
        <div class="categories" role="group" aria-label="Bike category">
            @foreach (['' => 'All bikes'] + Bike::CATEGORIES as $slug => $label)
                <button class="button" name="category" value="{{ $slug }}" aria-pressed="{{ $category === $slug ? 'true' : 'false' }}">
                    <i class="icon {{ $slug ?: 'all' }}"></i>{{ $label }}
                </button>
            @endforeach
        </div>
        <label class="search-box"><i class="icon search"></i><input type="search" name="search" maxlength="100" placeholder="Search bikes…" aria-label="Search bikes by title" value="{{ $search }}"></label>
    </form>
    <section id="gallery" aria-label="Bikes" aria-live="polite">
        @include('bikes.grid')
    </section>
</x-layout>
