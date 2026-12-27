@use('App\Models\Bike')
@php($title = $bike->exists ? 'Edit bike' : 'Add a bike')
<x-layout :title="$title">
    <section class="panel">
        <h1>{{ $title }}</h1>
        <form class="stack" method="post" enctype="multipart/form-data" action="{{ $bike->exists ? route('bikes.update', $bike) : route('bikes.store') }}">
            @csrf
            @if ($bike->exists) @method('PUT') @endif
            <label>Title<input name="title" value="{{ old('title', $bike->title) }}" maxlength="100" required></label>
            <label>Category<select name="category" required>
                <option value="">Choose a category</option>
                @foreach (Bike::CATEGORIES as $slug => $category)
                    <option value="{{ $slug }}" @selected(old('category', $bike->category) === $slug)>{{ $category }}</option>
                @endforeach
            </select></label>
            <label>Description<textarea name="description" maxlength="5000" rows="5" placeholder="What makes this bike yours?" required>{{ old('description', $bike->description) }}</textarea></label>
            <label>{{ $bike->exists ? 'Replace photos' : 'Photos' }}
                <input name="photos[]" type="file" multiple accept="image/jpeg,image/png,image/webp" @required(! $bike->exists)>
                <small>Choose up to six JPG, PNG or WebP images, 8 MB each. The first is your cover. {{ $bike->exists ? 'Leave blank to keep all current photos.' : '' }}</small>
            </label>
            <div class="thumbs preview">@if ($bike->exists) @foreach ($bike->photoUrls() as $photo)<img src="{{ $photo }}" alt="">@endforeach @endif</div>
            <div class="bar"><a href="{{ $bike->exists ? route('bikes.show', $bike) : route('profile', auth()->user()->username) }}">Cancel</a><button class="button primary">{{ $bike->exists ? 'Save changes' : 'Publish bike' }}</button></div>
        </form>
        @if ($bike->exists)
            <form method="post" action="{{ route('bikes.destroy', $bike) }}" class="delete">
                @csrf @method('DELETE')
                <button>Delete bike</button>
            </form>
        @endif
    </section>
</x-layout>
