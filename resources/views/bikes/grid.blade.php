@use('App\Models\Bike')
@forelse ($bikes as $bike)
    <article class="card">
        <a href="{{ route('bikes.show', $bike) }}">
            <div class="cover">
                <img src="{{ $bike->photoUrls()[0] }}" loading="{{ $loop->index < 3 ? 'eager' : 'lazy' }}" alt="">
                @if (count($bike->photos) > 1)
                    <span class="count"><i class="icon images"></i>{{ count($bike->photos) }}</span>
                @endif
            </div>
            <div class="bar"><h2>{{ $bike->title }}</h2><span class="tag">{{ Bike::CATEGORIES[$bike->category] }}</span></div>
        </a>
        <a class="owner" href="{{ route('profile', $bike->user->username) }}"><x-avatar :user="$bike->user"/>{{ $bike->user->name }}</a>
    </article>
@empty
    <div class="empty">
        @if ($category || filled($search))
            <h2>No matching bikes</h2><a href="{{ url()->current() }}">Clear filters</a>
        @else
            <h2>No bikes yet</h2>
            @if (! $user || $user->is(auth()->user()))<a href="{{ route('bikes.create') }}">Add your first bike</a>@endif
        @endif
    </div>
@endforelse
@if ($bikes->hasMorePages())
    <a class="button next" href="{{ $bikes->nextPageUrl() }}">Load more bikes</a>
@endif
