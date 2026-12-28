<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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
            ->assertJsonPath('scopes_supported', ['read', 'mcp:use', 'mcp:write']);
        $this->getJson('/.well-known/oauth-authorization-server')
            ->assertOk()->assertJsonPath('registration_endpoint', url('/oauth/register'))
            ->assertJsonPath('code_challenge_methods_supported', ['S256'])
            ->assertJsonPath('token_endpoint_auth_methods_supported', ['none'])
            ->assertJsonPath('scopes_supported', ['read', 'write', 'mcp:use', 'mcp:write']);
    }

    public function test_registration_and_authorization_reject_unsafe_callbacks_or_unregistered_permissions(): void
    {
        foreach (['http://example.com/path', 'https://user@example.com', 'https://example.com/#fragment', 'javascript:alert(1)'] as $uri) {
            $this->postJson('/oauth/register', ['redirect_uris' => [$uri]])
                ->assertBadRequest()->assertJsonPath('error', 'invalid_redirect_uri');
        }
        $this->postJson('/oauth/register', ['redirect_uris' => [self::CALLBACK], 'scope' => '*'])->assertBadRequest();
        $this->assertDatabaseCount('oauth_clients', 1);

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
        config(['auth.email_verification' => false]);
        $user = User::factory()->unverified()->create();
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

    public function test_unverified_riders_cannot_authorize_apps_or_use_existing_tokens(): void
    {
        config(['auth.email_verification' => true]);
        $user = User::factory()->unverified()->create();
        $url = $this->authorizationUrl(Pkce::generate(), 'read mcp:use');
        $this->actingAs($user)->get($url)->assertRedirect('/email/verify');
        $this->post('/oauth/authorize')->assertRedirect('/email/verify');
        Passport::actingAs($user, ['read', 'write', 'mcp:use', 'mcp:write']);
        $this->get('/api/me')->assertForbidden();
        $this->postJson('/api/bikes')->assertForbidden();
        $this->tool('list_bikes')->assertForbidden();
        $this->tool('update_profile', ['name' => 'Changed'])->assertForbidden();
        $this->assertSame($user->name, $user->fresh()->name);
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

    public function test_api_and_mcp_return_429_for_excessive_reads_and_writes_per_rider(): void
    {
        $this->freezeTime();
        $scopes = ['read', 'write', 'mcp:use', 'mcp:write'];
        Passport::actingAs(User::factory()->create(), $scopes);

        for ($i = 0; $i < 60; $i++) {
            $this->getJson('/api/me')->assertOk();
            $this->tool('get_profile')->assertOk();
        }
        $this->getJson('/api/bikes')->assertTooManyRequests()->assertHeader('Retry-After');
        $this->tool('list_bikes')->assertTooManyRequests()->assertHeader('Retry-After');

        for ($i = 0; $i < 12; $i++) {
            $this->postJson('/api/bikes')->assertUnprocessable();
            $this->tool('save_bike')->assertJsonPath('result.isError', true);
        }
        $this->postJson('/api/bikes')->assertTooManyRequests();
        $this->tool('update_profile', ['name' => 'Changed'])->assertTooManyRequests();

        Passport::actingAs(User::factory()->create(), $scopes);
        $this->getJson('/api/me')->assertOk();
        $this->tool('get_profile')->assertOk();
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

    public function test_api_and_mcp_reject_non_bike_photos_without_replacing_the_gallery(): void
    {
        Storage::fake();
        config(['services.model_gateway.key' => Str::random()]);
        $rejected = ['choices' => [['finish_reason' => 'stop', 'message' => ['content' => 'NO']]]];
        Http::fakeSequence()
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => 'YES']]]])
            ->push($rejected)->push($rejected);
        $bike = Bike::factory()->create();
        Passport::actingAs($bike->user, ['read', 'write', 'mcp:use', 'mcp:write']);
        $photo = UploadedFile::fake()->image('other.jpg', 300, 200);

        $this->put('/api/bikes/'.$bike->id, $bike->only('title', 'category', 'description') + [
            'photos' => [UploadedFile::fake()->image('bike.jpg'), $photo],
        ])->assertUnprocessable()->assertJsonValidationErrors('photos.1');
        $this->tool('save_bike', ['id' => $bike->id, 'photos' => [base64_encode($photo->get())]])
            ->assertJsonPath('result.isError', true)->assertSee('clearly shows a bicycle');
        $this->assertSame($bike->photos, $bike->fresh()->photos);
        $this->assertEmpty(Storage::allFiles());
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

    public function test_personal_tokens_are_api_only_expiring_and_individually_revocable(): void
    {
        $password = Str::random(24);
        $user = User::factory()->create(['password' => $password]);
        $input = ['current_password' => $password, 'name' => 'Tracker', 'days' => 7, 'access' => 'read'];
        $this->get('/settings/tokens')->assertRedirect('/login');
        $this->actingAs($user)->post('/settings/tokens', ['current_password' => 'wrong'] + $input)->assertInvalid('current_password');
        $this->post('/settings/tokens', ['access' => 'mcp:write', 'days' => 999] + $input)->assertInvalid(['access', 'days']);
        $response = $this->post('/settings/tokens', $input)->assertOk();
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $secret = $response->viewData('secret');
        $token = $user->tokens()->sole();
        $this->assertEqualsWithDelta(now()->addDays(7)->timestamp, $token->expires_at->timestamp, 3);
        $this->get('/settings/tokens')->assertSee('Tracker')->assertDontSee($secret);
        $this->get('/developers')->assertDontSee('Larabikes API tokens');
        $this->delete('/developers/connections/'.$token->client_id)->assertNotFound();
        $writer = $this->post('/settings/tokens', ['name' => 'Editor', 'access' => 'write', 'days' => 90] + $input)
            ->assertOk()->viewData('secret');

        $this->flushSession()->actingAs(User::factory()->create())->get('/settings/tokens')->assertOk()->assertDontSee('Tracker');
        $this->delete('/settings/tokens/'.$token->id)->assertNotFound();
        $this->withToken($secret)->getJson('/api/me')->assertOk()->assertJsonPath('data.username', $user->username);
        $this->postJson('/api/bikes')->assertForbidden();
        $this->tool('list_bikes')->assertForbidden();
        $this->flushSession()->withoutToken()->actingAs($user, 'web')->delete('/settings/tokens/'.$token->id)->assertRedirect('/settings/tokens');
        Auth::forgetGuards();
        $this->withToken($secret)->getJson('/api/me')->assertUnauthorized();
        $bike = Bike::factory()->for($user)->create();
        $this->withToken($writer)->deleteJson('/api/bikes/'.$bike->id)->assertNoContent();
    }

    public function test_mcp_writes_need_explicit_consent_and_only_touch_owned_public_data(): void
    {
        Storage::fake();
        $user = User::factory()->create();
        $other = Bike::factory()->create();
        Passport::actingAs($user, ['read', 'write', 'mcp:use']);
        $this->tool('update_profile', ['name' => 'Changed'])->assertJsonPath('error.code', -32602);
        $this->assertSame($user->name, $user->fresh()->name);

        Auth::forgetGuards();
        $pkce = Pkce::generate();
        $url = $this->authorizationUrl($pkce, 'read mcp:use mcp:write');
        parse_str(parse_url($url, PHP_URL_QUERY), $params);
        $this->actingAs($user, 'web')->get($url)->assertOk()->assertSee('Edit your public profile')->assertSee('mcp:write');
        $approval = $this->post('/oauth/authorize', ['auth_token' => session('authToken')])->assertRedirect();
        parse_str(parse_url($approval->headers->get('Location'), PHP_URL_QUERY), $callback);
        $secret = $this->post('/oauth/token', [
            'grant_type' => 'authorization_code', 'client_id' => $params['client_id'],
            'redirect_uri' => self::CALLBACK, 'code' => $callback['code'], 'code_verifier' => $pkce->verifier,
        ])->assertOk()->json('access_token');
        $this->withToken($secret);
        $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => 'tools/list'])
            ->assertOk()->assertJsonCount(6, 'result.tools')->assertJsonFragment(['destructiveHint' => true]);
        $this->tool('save_bike', ['id' => $other->id, 'title' => 'Changed'])->assertJsonPath('result.isError', true);
        $this->tool('delete_bike', ['id' => $other->id])->assertJsonPath('result.isError', true);
        $this->assertSame($other->title, $other->fresh()->title);
        $photo = base64_encode(UploadedFile::fake()->image('one.png')->get());
        $this->tool('update_profile', [
            'id' => $other->user_id, 'name' => 'Ridge', 'avatar' => $photo, 'banner' => $photo,
            'email' => 'private@example.org', 'password' => 'changed', 'two_factor_secret' => 'changed',
        ])->assertJsonPath('result.structuredContent.name', 'Ridge')->assertJsonMissingPath('result.structuredContent.email');
        $updated = $user->fresh();
        $this->assertSame($user->email, $updated->email);
        $this->assertNull($updated->two_factor_secret);
        $this->assertSame($user->password, $updated->password);
        Storage::assertExists([$updated->avatar, $updated->banner]);
        $this->tool('update_profile', ['remove_avatar' => true])->assertJsonPath('result.structuredContent.avatar_url', null);
        Storage::assertMissing($updated->avatar);
        Storage::assertExists($updated->banner);

        $attributes = ['title' => 'Fox', 'category' => 'gravel', 'description' => 'Steel', 'user_id' => $other->user_id];
        $this->tool('save_bike', $attributes + ['photos' => [base64_encode('not an image')]])->assertJsonPath('result.isError', true);
        $this->tool('save_bike', $attributes + ['photos' => [$photo, base64_encode(UploadedFile::fake()->image('two.jpg')->get())]])
            ->assertJsonPath('result.structuredContent.user.username', $user->username);
        $bike = $user->bikes()->sole();
        $this->tool('list_bikes', ['mine' => true])->assertJsonCount(1, 'result.structuredContent.data')
            ->assertJsonPath('result.structuredContent.data.0.id', $bike->id);
        [$first, $second] = $bike->photoUrls();
        $this->tool('save_bike', ['id' => $bike->id, 'photos' => [$other->photoUrls()[0]]])->assertJsonPath('result.isError', true);
        $this->tool('save_bike', ['id' => $bike->id, 'photos' => [$second, $photo, $first]])->assertJsonPath('result.structuredContent.photos.0', $second);
        $this->tool('save_bike', ['id' => $bike->id, 'photos' => [$first], 'title' => 'Wolf'])->assertJsonPath('result.structuredContent.photos', [$first]);
        Storage::assertMissing($bike->photos[1]);
        $this->deleteJson('/api/bikes/'.$bike->id)->assertForbidden();
        $this->tool('delete_bike', ['id' => $bike->id])->assertJsonPath('result.isError', false);
        $this->assertModelMissing($bike);
        Storage::assertMissing($bike->photos[0]);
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
