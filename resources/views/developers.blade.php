<x-layout title="Developers">
    <section class="panel prose">
        <h1>Developers</h1>
        <h2 id="mcp">Connect an MCP client</h2>
        <p>Add <a href="{{ route('mcp') }}"><code>{{ route('mcp') }}</code></a> as a remote Streamable HTTP server. Choose OAuth and grant
            <code>read mcp:use</code>. The default tools are <code>list_bikes</code> (search, category, page or <code>mine: true</code> for your own bikes),
            <code>get_bike</code> (id) and <code>get_profile</code> (username, or omit it for your own profile).</p>
        <p>To edit your own collection, request <code>read mcp:use mcp:write</code> when registering and authorizing the client.
            Reconnect existing clients with these permissions. API write access is separate.</p>
        <ul>
            <li><code>save_bike</code>: send title, category, description and photos to create, or an id and just the fields to change.
                Send <code>photos</code> as the full gallery in cover-first order, mixing current URLs from <code>get_bike</code> with new base64 images. Omit the field to keep all photos.</li>
            <li><code>delete_bike</code>: permanently remove a bike and its photos by id.</li>
            <li><code>update_profile</code>: change name, username, description, website, avatar or banner. Use <code>remove_avatar</code> or <code>remove_banner</code> to clear an image.</li>
        </ul>
        <p>For new images, send raw base64 JPEG, PNG or WebP, up to 8 MB per image before encoding. We never download external URLs. If your client limits upload size, add the photos on the website.</p>

        <h2 id="api">Use the JSON API</h2>
        <p><a href="{{ route('tokens.index') }}">Create a personal API token</a> for your own scripts or use OAuth for an app.
            Send <code>Authorization: Bearer &lt;access_token&gt;</code> with each request.</p>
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
