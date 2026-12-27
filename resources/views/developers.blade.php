<x-layout title="Developers">
    <section class="panel prose">
        <h1>Developers</h1>
        <h2 id="mcp">Connect an MCP client</h2>
        <p>Add <a href="{{ route('mcp') }}"><code>{{ route('mcp') }}</code></a> as a remote Streamable HTTP server. Choose OAuth and grant
            <code>read mcp:use</code>. The read-only tools are <code>list_bikes</code> (optional search, category and page),
            <code>get_bike</code> (id) and <code>get_profile</code> (username, or omit it for your own profile).</p>

        <h2 id="api">Use the JSON API</h2>
        <p>Send <code>Authorization: Bearer &lt;access_token&gt;</code> with each request.</p>
        <ul>
            <li><code>read</code>: <code>GET /api/bikes?category=road&amp;search=steel&amp;page=1</code>,
                <code>GET /api/bikes/{id}</code>, <code>GET /api/profiles/{username}</code> or <code>GET /api/me</code>.</li>
            <li><code>write</code>: <code>POST /api/bikes</code> to create, or <code>PUT</code> and <code>DELETE</code>
                on <code>/api/bikes/{id}</code> for your own bikes.</li>
        </ul>
        <p>Send title, description and category (road, gravel, mountain or time-trial) on create and update.
            Upload one to six JPEG, PNG or WebP files as <code>photos[]</code> in multipart form data.
            To update photos use POST with <code>_method=PUT</code>;
            omit photos to keep the existing ones. Sending files replaces the gallery by default.
            To mix saved and new photos, send <code>photo_order[]</code> in cover-first order, using
            each retained <code>uploads/…</code> path from the bike’s photo URLs and one <code>new</code>
            entry per file in upload order. Omitted photos are removed.</p>

        <h2>OAuth with PKCE</h2>
        <ol>
            <li>Register a public client with <code>POST /oauth/register</code>. Send JSON with <code>client_name</code>,
                <code>redirect_uris</code> (an array of HTTPS or loopback URLs) and a space-separated <code>scope</code>.
                For example, request <code>read write</code> for an editor.</li>
            <li>Open <code>GET /oauth/authorize</code> with the returned <code>client_id</code>, <code>redirect_uri</code>,
                <code>response_type=code</code>, <code>scope</code>, random <code>state</code>, <code>code_challenge</code>
                and <code>code_challenge_method=S256</code>.</li>
            <li>Verify the returned state. Form POST the code, client_id, redirect_uri, code_verifier and
                <code>grant_type=authorization_code</code> to <code>/oauth/token</code>. To renew, send client_id,
                refresh_token and <code>grant_type=refresh_token</code> to the same endpoint.</li>
        </ol>
        <p><a href="{{ route('mcp.oauth.authorization-server') }}">OAuth discovery</a></p>

        <h2 id="connections">Connected apps</h2>
        @auth
            @if (session('status'))
                <p role="status">{{ session('status') }}</p>
            @endif
            @forelse ($connections as $clientId => $tokens)
                <form method="POST" action="{{ route('developers.revoke', $clientId) }}">
                    @csrf
                    @method('DELETE')
                    <strong>{{ $tokens->first()->client->name }}</strong>
                    <code>{{ $tokens->pluck('scopes')->flatten()->unique()->implode(' ') }}</code>
                    <button class="button primary" type="submit">Revoke access</button>
                </form>
            @empty
                <p>You haven’t connected any apps.</p>
            @endforelse
        @else
            <p><a href="{{ route('login') }}">Log in</a> to review your connected apps and revoke access.</p>
        @endauth
    </section>
</x-layout>
