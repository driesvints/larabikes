@use('App\Actions\ShareImage')
@use('App\Models\Bike')
<x-layout
    :title="$bike->title.' by @'.$bike->user->username"
    :description="$bike->description"
    :share-image="(new ShareImage($bike->user, $bike))->url()"
>
    <a class="back" href="{{ route('home') }}"><i class="icon left"></i>All bikes</a>
    <article class="detail">
        <div class="photos">
            <img id="featured" src="{{ $bike->photoUrls()[0] }}" alt="{{ $bike->title }}">
            @if (count($bike->photos) > 1)
                <div class="thumbs">
                    @foreach ($bike->photoUrls() as $photo)
                        <a href="{{ $photo }}" aria-current="{{ $loop->first ? 'true' : 'false' }}"><img src="{{ $photo }}" alt="View photo {{ $loop->iteration }}"></a>
                    @endforeach
                </div>
            @endif
        </div>
        <div class="story">
            <a class="tag" href="{{ route('home', ['category' => $bike->category]) }}"><i class="icon {{ $bike->category }}"></i>{{ Bike::CATEGORIES[$bike->category] }}</a>
            <h1>{{ $bike->title }}</h1>
            <a class="owner" href="{{ route('profile', $bike->user->username) }}">
                <x-avatar :user="$bike->user"/><div><strong>{{ $bike->user->name }}</strong><br>{{ '@'.$bike->user->username }}</div>
            </a>
            <p class="description">{{ $bike->description }}</p>
            @can('update', $bike)
                <a class="button primary" href="{{ route('bikes.edit', $bike) }}">Edit bike</a>
            @endcan
        </div>
    </article>
</x-layout>
