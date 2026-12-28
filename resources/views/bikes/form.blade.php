@use('App\Models\Bike')
@php($title = $bike->exists ? 'Edit bike' : 'Add a bike')
<x-layout :title="$title">
    <section class="panel bike-editor">
        <h1>{{ $title }}</h1>
        <form class="bike-form" method="post" enctype="multipart/form-data" action="{{ $bike->exists ? route('bikes.update', $bike) : route('bikes.store') }}">
            @csrf
            @if ($bike->exists) @method('PUT') @endif
            <section class="photo-editor" aria-label="Bike photos" data-check-url="{{ route('bikes.check-photo') }}">
                <div class="bar">Photos <small role="status"></small></div>
                <div class="photo-grid">
                    @if ($bike->exists)
                        @foreach ($bike->photoUrls() as $photo)
                            <img src="{{ $photo }}" data-path="{{ $bike->photos[$loop->index] }}" alt="Photo {{ $loop->iteration }}">
                        @endforeach
                    @endif
                </div>
                <template>
                    <div class="photo-tile">
                        <div class="photo-preview">
                            <img alt="">
                            <span class="checking" hidden>Checking…</span>
                            <button type="button" data-action="retry" hidden>Retry check</button>
                        </div>
                        <button type="button" data-action="remove" title="Remove"><i class="icon remove"></i></button>
                        <div class="photo-actions">
                            <button type="button" data-action="cover"><i class="icon star"></i><span>Set cover</span></button>
                            <button type="button" data-action="earlier" title="Move earlier"><i class="icon earlier"></i></button>
                            <button type="button" data-action="later" title="Move later"><i class="icon later"></i></button>
                        </div>
                    </div>
                </template>
                <label class="drop-zone">
                    <input name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp" aria-label="Add photos" @required(! $bike->exists)>
                    <i class="icon image-plus"></i><span>Add photos</span><small>or drop them here</small>
                </label>
                <small>Up to 6 photos · JPG, PNG or WebP · 8 MB each</small>
                @if (config('services.model_gateway.key'))
                    <small>AI checks each photo for a bicycle or bike part as you add it.</small>
                @endif
                <p role="alert"></p>
                @if ($bike->exists)<noscript>Choosing files replaces your current photos.</noscript>@endif
            </section>
            <div class="stack">
                <label>Title<input name="title" value="{{ old('title', $bike->title) }}" maxlength="100" required></label>
                <label>Category<select name="category" required>
                    <option value="">Choose a category</option>
                    @foreach (Bike::CATEGORIES as $slug => $category)
                        <option value="{{ $slug }}" @selected(old('category', $bike->category) === $slug)>{{ $category }}</option>
                    @endforeach
                </select></label>
                <label>Description<textarea name="description" maxlength="5000" rows="5" placeholder="What makes this bike yours?" required>{{ old('description', $bike->description) }}</textarea></label>
                <div class="bar"><a href="{{ $bike->exists ? route('bikes.show', $bike) : route('profile', auth()->user()->username) }}">Cancel</a><button class="button primary">{{ $bike->exists ? 'Save changes' : 'Publish bike' }}</button></div>
            </div>
        </form>
        @if ($bike->exists)
            <form method="post" action="{{ route('bikes.destroy', $bike) }}" class="delete">
                @csrf @method('DELETE')
                <button>Delete bike</button>
            </form>
        @endif
    </section>
</x-layout>
