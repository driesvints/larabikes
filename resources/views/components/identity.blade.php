@props(['user' => null])
<label>Name<input name="name" value="{{ old('name', $user?->name) }}" required autocomplete="name" maxlength="80"></label>
<label>Username<input name="username" value="{{ old('username', $user?->username) }}" required pattern="[a-z0-9_]{3,30}" autocomplete="username" autocapitalize="none">
    <small>3–30 lowercase letters, numbers or underscores.</small>
</label>
