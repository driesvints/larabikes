<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use ParagonIE\ConstantTime\Base32;
use Tests\TestCase;

class TwoFactorTest extends TestCase
{
    use RefreshDatabase;

    public function test_setup_requires_password_and_confirmation_and_codes_cannot_be_replayed(): void
    {
        $this->withoutVite();
        $password = Str::random(24);
        $user = User::factory()->create(['password' => $password]);
        $login = ['email' => $user->email, 'password' => $password, 'remember' => true];
        $confirm = ['current_password' => $password];
        $this->actingAs($user)->post('/settings/security/setup')->assertInvalid('current_password');
        $this->post('/settings/security/setup', $confirm)->assertRedirect('/settings/security');
        $this->assertSame(32, strlen($this->get('/settings/security')->viewData('secret')));
        $this->post('/settings/security', ['action' => 'enable', 'code' => 'wrong'])->assertInvalid('code');
        $this->assertNull($user->fresh()->two_factor_secret);

        // RFC 6238 Appendix B, SHA-1 vectors truncated to six digits.
        $this->travelTo(Carbon::createFromTimestamp(1234567890));
        $secret = Base32::encodeUpper('12345678901234567890');
        $this->withSession(['setup' => ['id' => $user->id, 'key' => encrypt($secret), 'expires' => now()->addMinute()->timestamp]]);
        $response = $this->post('/settings/security', ['action' => 'enable', 'code' => '005924'])->assertOk();
        $codes = $response->viewData('codes');
        $this->assertCount(8, $codes);
        $this->assertTrue($response->headers->hasCacheControlDirective('no-store'));
        $this->assertNotSame($secret, $user->refresh()->getRawOriginal('two_factor_secret'));
        $this->assertNull($user->remember_token);
        $this->assertArrayNotHasKey('two_factor_secret', $user->toArray());
        $this->get('/settings/security')->assertDontSee($secret)->assertDontSee($codes[0]);
        $this->post('/logout');
        $this->get('/settings/tokens')->assertRedirect('/login');
        $this->post('/login', $login)->assertRedirect('/two-factor');
        $this->post('/two-factor', ['code' => '005924'])->assertInvalid('code');
        $this->assertGuest();
        $this->post('/two-factor', ['code' => $codes[0]])->assertRedirect('/settings/tokens');
        $this->assertAuthenticatedAs($user);
        $this->post('/logout');
        $this->travelTo(Carbon::createFromTimestamp(2000000000));
        $this->post('/login', $login)->assertRedirect('/two-factor');
        $this->post('/two-factor', ['code' => $codes[0]])->assertInvalid('code');
        $this->assertGuest();
        $this->post('/two-factor', ['code' => '279037'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);

        $new = $this->post('/settings/security', $confirm + ['action' => 'rotate', 'code' => $codes[1]])->assertOk()->viewData('codes');
        $this->post('/settings/security', $confirm + ['action' => 'disable', 'code' => $codes[2]])->assertInvalid('code');
        $this->post('/settings/security', ['action' => 'disable', 'code' => $new[0]])->assertInvalid('current_password');
        $this->post('/settings/security', $confirm + ['action' => 'disable', 'code' => $new[0]])->assertRedirect('/settings/security');
        $this->assertNull($user->fresh()->two_factor_secret);
    }

    public function test_login_challenges_expire_and_throttle_guesses(): void
    {
        $password = Str::random(24);
        $user = User::factory()->create(['password' => $password, 'two_factor_secret' => Base32::encodeUpper(random_bytes(20))]);
        $this->post('/login', ['email' => $user->email, 'password' => $password])->assertRedirect('/two-factor');
        for ($i = 0; $i < 5; $i++) {
            $this->post('/two-factor', ['code' => 'bad'])->assertInvalid('code');
        }
        $this->post('/two-factor', ['code' => 'bad'])->assertTooManyRequests();
        $this->travel(5)->minutes();
        $this->post('/two-factor', ['code' => 'bad'])->assertRedirect('/login');
        $this->assertGuest();
    }
}
