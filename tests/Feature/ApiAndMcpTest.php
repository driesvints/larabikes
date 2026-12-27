<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Laravel\Mcp\Client\OAuth\Pkce;
use Laravel\Passport\ApiTokenCookieFactory;
use Laravel\Passport\Passport;
use Tests\TestCase;

class ApiAndMcpTest extends TestCase
{
    use RefreshDatabase;

    private const CALLBACK = 'https://client.example/callback';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        $key = openssl_pkey_new(['private_key_bits' => 2048]);
        openssl_pkey_export($key, $private);
        config(['passport.private_key' => $private, 'passport.public_key' => openssl_pkey_get_details($key)['key']]);
    }

    public function test_mcp_discovery_advertises_the_required_scopes_and_pkce_registration(): void
    {
        $this->get('/api/bikes')->assertUnauthorized();
        $this->get('/mcp', ['Accept' => 'text/html'])->assertOk()->assertSee(url('/mcp'))->assertSee('list_bikes');
        $this->get('/mcp', ['Accept' => 'text/event-stream'])->assertStatus(405)->assertHeader('Allow', 'POST');
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer realm="mcp", resource_metadata="'.url('/.well-known/oauth-protected-resource/mcp').'"');

        $this->getJson('/.well-known/oauth-protected-resource/mcp')
            ->assertOk()->assertJsonPath('resource', url('/mcp'))
            ->assertJsonPath('authorization_servers', [url('/')])
            ->assertJsonPath('scopes_supported', ['read', 'mcp:use']);
        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()->assertJsonPath('registration_endpoint', url('/oauth/register'))
            ->assertJsonPath('code_challenge_methods_supported', ['S256'])
            ->assertJsonPath('token_endpoint_auth_methods_supported', ['none'])
            ->assertJsonPath('scopes_supported', ['read', 'write', 'mcp:use']);
    }

    public function test_registration_and_authorization_reject_unsafe_callbacks_or_unregistered_permissions(): void
    {
        foreach (['http://example.com/path', 'https://user@example.com', 'https://example.com/#fragment', 'javascript:alert(1)'] as $uri) {
            $this->postJson('/oauth/register', ['redirect_uris' => [$uri]])
                ->assertBadRequest()->assertJsonPath('error', 'invalid_redirect_uri');
        }
        $this->postJson('/oauth/register', ['redirect_uris' => [self::CALLBACK], 'scope' => '*'])->assertBadRequest();
        $this->assertDatabaseCount('oauth_clients', 0);

        $client = $this->postJson('/oauth/register', ['redirect_uris' => ['http://127.0.0.1:4567/callback']])
            ->assertCreated()->assertJsonPath('scope', 'read mcp:use')->json('client_id');
        $params = ['client_id' => $client, 'response_type' => 'code', 'code_challenge' => Pkce::generate()->challenge];
        $this->get('/oauth/authorize?'.http_build_query($params + ['code_challenge_method' => 'plain']))
            ->assertBadRequest()->assertJsonPath('error', 'invalid_request');
        $this->get('/oauth/authorize?'.http_build_query($params + ['code_challenge_method' => 'S256', 'scope' => 'write']))
            ->assertBadRequest()->assertJsonPath('error', 'invalid_scope');
    }

    public function test_denied_consent_returns_the_state_but_no_authorization_code(): void
    {
        $url = $this->authorizationUrl(Pkce::generate(), 'read write');
        $this->get($url)->assertRedirect(route('login'));
        $this->actingAs(User::factory()->create())->get($url)->assertOk()
            ->assertSee('Create, edit and delete your bikes.')->assertSee('Deny access');

        $response = $this->post('/oauth/authorize', [
            'auth_token' => session('authToken'), '_method' => 'DELETE',
        ])->assertRedirect();
        parse_str(parse_url($response->headers->get('Location'), PHP_URL_QUERY), $params);
        $this->assertSame('access_denied', $params['error']);
        $this->assertSame('test-state', $params['state']);
        $this->assertArrayNotHasKey('code', $params);
        $this->assertDatabaseCount('oauth_auth_codes', 0);
    }

    public function test_a_real_pkce_token_works_only_as_authorized_and_can_be_revoked_by_its_owner(): void
    {
        $user = User::factory()->create();
        $pkce = Pkce::generate();
        $url = $this->authorizationUrl($pkce, 'read mcp:use');
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $client = $params['client_id'];

        $this->actingAs($user)->get($url)->assertOk()->assertSee('Test app')
            ->assertSee(self::CALLBACK)->assertSee('mcp:use')->assertDontSee('Create, edit and delete your bikes.');
        $approval = $this->post('/oauth/authorize', ['auth_token' => session('authToken')])->assertRedirect();
        parse_str(parse_url($approval->headers->get('Location'), PHP_URL_QUERY), $callback);
        $this->assertSame('test-state', $callback['state']);

        $grant = [
            'grant_type' => 'authorization_code', 'client_id' => $client,
            'redirect_uri' => self::CALLBACK, 'code' => $callback['code'],
        ];
        $this->post('/oauth/token', $grant + ['code_verifier' => Pkce::generate()->verifier])
            ->assertBadRequest()->assertJsonPath('error', 'invalid_grant');
        $tokens = $this->post('/oauth/token', $grant + ['code_verifier' => $pkce->verifier])
            ->assertOk()->assertJsonStructure(['access_token', 'refresh_token'])->json();

        $this->withToken($tokens['access_token'])->getJson('/api/me')->assertOk()->assertJsonPath('data.username', $user->username);
        $this->postJson('/api/bikes')->assertForbidden();
        $refresh = ['grant_type' => 'refresh_token', 'client_id' => $client, 'refresh_token' => $tokens['refresh_token']];
        $this->withoutToken()->post('/oauth/token', $refresh + ['scope' => 'write'])
            ->assertBadRequest()->assertJsonPath('error', 'invalid_scope');
        $tokens = $this->post('/oauth/token', $refresh)->assertOk()->json();
        Auth::forgetGuards();
        $this->withToken($tokens['access_token']);
        $this->tool('get_profile')->assertOk()->assertJsonPath('result.structuredContent.username', $user->username);

        $this->withoutToken()->actingAs(User::factory()->create(), 'web');
        $this->get('/developers')->assertOk()->assertDontSee('Test app');
        $this->delete("/developers/connections/$client")->assertNotFound();

        $this->actingAs($user, 'web')->get('/developers')->assertOk()->assertSee('Test app')->assertSee('Revoke access');
        $this->delete("/developers/connections/$client")->assertRedirect('/developers#connections');
        $this->get('/developers')->assertSee('Access revoked.')->assertDontSee('Test app');

        Auth::forgetGuards();
        $this->withToken($tokens['access_token'])->getJson('/api/me')->assertUnauthorized();
        $this->tool('get_profile')->assertUnauthorized();
        $this->withoutToken()->post('/oauth/token', [
            'grant_type' => 'refresh_token', 'client_id' => $client, 'refresh_token' => $tokens['refresh_token'],
        ])->assertBadRequest()->assertJsonPath('error', 'invalid_grant');
    }

    public function test_web_login_and_passport_cookie_cannot_replace_scoped_bearer_tokens(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/me')->assertUnauthorized();

        $cookie = app(ApiTokenCookieFactory::class)->make($user->id, 'csrf-token');
        $this->withCredentials()->withCookie($cookie->getName(), $cookie->getValue())->withHeader('X-CSRF-TOKEN', 'csrf-token');
        $this->postJson('/api/bikes')->assertUnauthorized();
        $this->tool('get_profile')->assertUnauthorized();
    }

    public function test_api_and_mcp_enforce_each_scope_before_looking_up_data(): void
    {
        $user = User::factory()->create();
        Passport::actingAs($user, ['write']);
        $this->getJson('/api/bikes/123')->assertForbidden();
        $this->getJson('/api/me')->assertForbidden();
        Passport::actingAs($user, ['read']);
        $this->putJson('/api/bikes/123')->assertForbidden();
        $this->deleteJson('/api/bikes/123')->assertForbidden();
        $this->tool('list_bikes')->assertForbidden();
        Passport::actingAs($user, ['mcp:use']);
        $this->tool('list_bikes')->assertForbidden();
        $this->getJson('/api/bikes')->assertForbidden();
    }

    public function test_api_and_read_only_mcp_tools_return_matching_public_bikes_and_profiles(): void
    {
        $rider = User::factory()->create();
        $bike = Bike::factory()->for($rider)->create(['title' => 'Steel racer', 'category' => 'road']);
        Bike::factory()->create(['title' => 'Steel adventure', 'category' => 'gravel']);
        Bike::factory()->create(['title' => 'Carbon racer', 'category' => 'road', 'description' => 'Fast']);
        Passport::actingAs(User::factory()->create(), ['read', 'mcp:use']);

        $this->getJson('/api/bikes?category=road&search=Steel')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $bike->id)->assertJsonPath('data.0.photos', $bike->photoUrls());
        $detail = $this->getJson("/api/bikes/$bike->id")->assertOk()->assertJsonMissingPath('data.user.email')->json('data');
        $profile = $this->getJson("/api/profiles/$rider->username")->assertOk()
            ->assertJsonPath('data.username', $rider->username)->assertJsonMissingPath('data.email')->json('data');
        $this->getJson('/api/bikes?category=unknown')->assertUnprocessable();

        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
            ->assertOk()->assertJsonCount(3, 'result.tools')->assertJsonPath('result.tools.0.annotations.readOnlyHint', true);
        $this->tool('list_bikes', ['search' => 'Steel', 'category' => 'road'])->assertOk()
            ->assertJsonPath('result.structuredContent.data', [$detail]);
        $this->tool('get_bike', ['id' => $bike->id])->assertJsonPath('result.structuredContent', $detail);
        $this->tool('get_profile', ['username' => $rider->username])->assertJsonPath('result.structuredContent', $profile);
        $this->tool('get_bike', ['id' => 999])->assertJsonPath('result.isError', true);
        $this->tool('list_bikes', ['category' => 'unknown'])->assertJsonPath('result.isError', true);
    }

    public function test_write_access_is_limited_to_owned_bikes_and_validated_uploads(): void
    {
        Storage::fake();
        $owner = User::factory()->create();
        $other = User::factory()->create();
        Passport::actingAs($owner, ['write']);
        $data = ['title' => 'My bike', 'category' => 'road', 'description' => 'A light bike for summer.'];
        $this->postJson('/api/bikes', $data)->assertUnprocessable()->assertJsonValidationErrors('photos');
        $id = $this->post('/api/bikes', $data + [
            'photos' => [UploadedFile::fake()->image('bike.jpg', 800, 600)], 'user_id' => $other->id,
        ])->assertCreated()->assertJsonPath('data.user.username', $owner->username)->json('data.id');
        $this->putJson("/api/bikes/$id", ['title' => 'New title'] + $data)->assertOk()
            ->assertJsonPath('data.title', 'New title')->assertJsonCount(1, 'data.photos');

        Passport::actingAs($other, ['write']);
        $this->putJson("/api/bikes/$id", $data)->assertForbidden();
        $this->deleteJson("/api/bikes/$id")->assertForbidden();
        $this->assertDatabaseHas('bikes', ['id' => $id, 'user_id' => $owner->id, 'title' => 'New title']);
        Passport::actingAs($owner, ['write']);
        $this->deleteJson("/api/bikes/$id")->assertNoContent();
        $this->assertDatabaseMissing('bikes', ['id' => $id]);
    }

    private function authorizationUrl(Pkce $pkce, string $scope): string
    {
        $client = $this->postJson('/oauth/register', [
            'client_name' => 'Test app', 'redirect_uris' => [self::CALLBACK],
            'grant_types' => ['authorization_code', 'refresh_token'], 'scope' => $scope,
        ])->assertCreated()->assertJsonPath('token_endpoint_auth_method', 'none')
            ->assertJsonMissingPath('client_secret')->json('client_id');

        return '/oauth/authorize?'.http_build_query([
            'client_id' => $client, 'redirect_uri' => self::CALLBACK, 'scope' => $scope,
            'response_type' => 'code', 'state' => 'test-state',
            'code_challenge' => $pkce->challenge, 'code_challenge_method' => 'S256',
        ]);
    }

    private function tool(string $name, array $arguments = []): TestResponse
    {
        return $this->postJson('/mcp', [
            'jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/call',
            'params' => ['name' => $name, 'arguments' => $arguments],
        ]);
    }
}
