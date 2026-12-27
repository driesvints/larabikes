@props(['user'])
@if ($user->avatarUrl())
    <img class="avatar" src="{{ $user->avatarUrl() }}" alt="">
@else
    <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
@endif
