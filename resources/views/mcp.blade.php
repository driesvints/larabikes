<x-layout title="MCP server">
    <div class="mcp">
        <section class="mcp-hero">
            <svg viewBox="0 0 540 340" preserveAspectRatio="xMaxYMax slice" aria-hidden="true">
                <defs>
                    <pattern id="dots" width="14" height="14" patternUnits="userSpaceOnUse"><circle cx="1" cy="1" r="1" fill="#cf9776"/></pattern>
                    <path id="ridge" d="M-30 325 C70 330 140 155 245 207 S405 40 560 82"/>
                </defs>
                <rect width="540" height="340" fill="url(#dots)" opacity=".55"/>
                <circle cx="339" cy="128" r="82" fill="#f24728"/>
                <path d="M0 300 168 164 201 178 258 133 308 157 420 72 470 104 540 41V340H0Z" fill="#fac496"/>
                <path d="M0 340 225 226 298 150 329 175 433 105 469 113 540 95V340Z" fill="#ed916c"/>
                <path d="M0 340 C100 300 149 157 251 218 S448 68 540 114V340Z" fill="#ffe1bb"/>
                <g fill="none" stroke="#db764e" stroke-width="1.25">
                    @for ($i = 0; $i < 21; $i++)
                        <use href="#ridge" transform="translate(0 {{ 42 + $i * 13 }})"/>
                    @endfor
                </g>
                <use href="#ridge" fill="none" stroke="#27211e" stroke-width="3" stroke-dasharray="6 5"/>
                <g fill="#fff8ef" stroke="#27211e" stroke-width="4">
                    <circle cx="116" cy="248" r="8"/><circle cx="245" cy="207" r="8"/><circle cx="448" cy="105" r="8"/>
                </g>
            </svg>
            <div>
                <div class="eyebrow"><i class="icon waypoints"></i>Model Context Protocol</div>
                <h1>Larabikes <span>MCP</span></h1>
                <p>Find bikes, explore builds and look up riders in the Laravel community right from your AI assistant.</p>
                <div class="endpoint">
                    <code>{{ route('mcp') }}</code>
                    <button class="button primary" type="button"><i class="icon copy"></i><span aria-live="polite">Copy URL</span></button>
                </div>
            </div>
        </section>
        <div class="mcp-info">
            <section>
                <h2>How to connect</h2>
                <ol>
                    <li>Add a remote MCP server in your assistant’s settings.</li>
                    <li>Paste the server URL above and select <strong>Streamable HTTP</strong> if asked.</li>
                    <li>Sign in to Larabikes with OAuth and approve <code>read</code> and <code>mcp:use</code>.</li>
                </ol>
                <p>Read-only by default. Add <code>mcp:write</code> to manage your profile, bikes and photos. <a href="{{ route('developers') }}#mcp">See all tools</a> or <a href="{{ route('developers') }}#connections">revoke access</a>.</p>
            </section>
            <section>
                <h2>Try asking</h2>
                <dl>
                    <div><dt>list_bikes</dt><dd>“Show me the newest gravel bikes.”</dd></div>
                    <div><dt>get_bike</dt><dd>“Tell me about the first bike and show me its photos.”</dd></div>
                    <div><dt>get_profile</dt><dd>“Who rides it? Show me their profile.”</dd></div>
                    <div><dt>save_bike · mcp:write</dt><dd>“Make the second photo the cover of my road bike.”</dd></div>
                </dl>
            </section>
        </div>
    </div>
</x-layout>
