<x-layout title="Authorize an app">
    <section class="panel prose">
        <h1>Connect {{ $client->name }}?</h1>
        <p>Signed in as <strong>{{ $user->username }}</strong>. This app wants permission to:</p>
        <ul>
            @foreach ($scopes as $scope)
                <li>{{ $scope->description }} <code>{{ $scope->id }}</code></li>
            @endforeach
        </ul>
        <p>App names are not verified. Only allow access if you trust this callback address:</p>
        <p><code>{{ $request->query('redirect_uri') ?? $client->redirect_uris[0] }}</code></p>
        <form method="POST" action="{{ route('passport.authorizations.approve') }}">
            @csrf
            <input type="hidden" name="auth_token" value="{{ $authToken }}">
            <button class="button primary" type="submit">Allow access</button>
            <button class="button primary" type="submit" name="_method" value="DELETE">Deny access</button>
        </form>
    </section>
</x-layout>
