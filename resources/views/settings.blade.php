@php($user = auth()->user())
<x-layout title="Edit profile">
    <section class="panel">
        <h1>Edit profile</h1>
        <form method="post" enctype="multipart/form-data" class="stack">
            @csrf @method('PUT')
            <x-identity :user="$user"/>
            <label>Bio<textarea name="description" rows="4" maxlength="1000">{{ old('description', $user->description) }}</textarea></label>
            <label>Website<input name="website" type="url" value="{{ old('website', $user->website) }}" placeholder="https://"></label>
            @foreach (['avatar' => 'Profile picture', 'banner' => 'Banner image'] as $field => $label)
                <label>{{ $label }}<input type="file" name="{{ $field }}" accept="image/jpeg,image/png,image/webp"></label>
                @if ($user->$field)
                    <label class="check"><input type="checkbox" name="remove_{{ $field }}" value="1">Remove current {{ strtolower($label) }}</label>
                @endif
            @endforeach
            <small>JPG, PNG or WebP up to 8 MB each. Your profile is public.</small>
            <div class="bar"><a href="{{ route('profile', $user->username) }}">Cancel</a><button class="button primary">Save changes</button></div>
        </form>
    </section>
</x-layout>
