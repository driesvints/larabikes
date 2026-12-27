<x-layout title="API tokens">
    <section class="panel access">
        <div class="eyebrow"><i class="icon key"></i>Developer settings</div>
        @isset($secret)
            <h1>Save your API token</h1>
            <p>Copy this token to a secure place now. You won’t be able to see it again.</p>
            <div class="endpoint credential">
                <code class="bearer">{{ $secret }}</code>
                <button class="button" type="button"><i class="icon copy"></i><span aria-live="polite">Copy token</span></button>
            </div>
            <a class="button primary" href="{{ route('tokens.index') }}">Done</a>
        @else
            <h1>API tokens</h1>
            <p>Give a personal script access to the <a href="{{ route('developers') }}#api">JSON API</a>. For MCP or third-party apps, use OAuth instead.</p>
            @if (session('status'))<p role="status">{{ session('status') }}</p>@endif
            @foreach ($tokens as $token)
                <form class="bar token-row" method="post" action="{{ route('tokens.destroy', $token) }}">
                    @csrf @method('DELETE')
                    <div><strong>{{ $token->name }}</strong>
                        <small>{{ $token->can('write') ? 'Read and write' : 'Read only' }} · {{ $token->expires_at->isPast() ? 'Expired' : 'Expires' }} {{ $token->expires_at->format('M j, Y') }}</small>
                    </div>
                    <button class="button">Revoke</button>
                </form>
            @endforeach
            <form class="stack" method="post" action="{{ route('tokens.store') }}">
                @csrf
                <h2>New token</h2>
                <label>Token name<input name="name" required maxlength="80" value="{{ old('name') }}" placeholder="Weekend ride tracker"></label>
                <div class="token-options">
                    <label>Permissions<select name="access">
                        <option value="read">Read only</option>
                        <option value="write" @selected(old('access') === 'write')>Read and write</option>
                    </select></label>
                    <label>Expires in<select name="days">
                        @foreach ([7, 30, 90, 365] as $days)
                            <option value="{{ $days }}" @selected(old('days', 30) == $days)>{{ $days }} days</option>
                        @endforeach
                    </select></label>
                </div>
                <small>Write access lets this script create, edit and delete your bikes and photos.</small>
                <label>Current password<input type="password" name="current_password" required autocomplete="current-password"></label>
                <button class="button primary"><i class="icon plus"></i>Create token</button>
            </form>
        @endisset
    </section>
</x-layout>
