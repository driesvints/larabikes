<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use ParagonIE\ConstantTime\Base32;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_requests_do_not_disclose_accounts_or_send_duplicate_links(): void
    {
        $this->withoutVite();
        Notification::fake();
        $user = User::factory()->create(['email' => 'rider@example.test']);

        $this->get('/login')->assertOk()->assertSee(route('password.request'));
        foreach (['unknown@example.test', 'Rider@example.test', $user->email] as $email) {
            $this->post('/forgot-password', ['email' => $email])->assertRedirect('/forgot-password');
            $this->get('/forgot-password')->assertOk()->assertSee('If an account exists');
        }
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        $this->assertDatabaseCount('password_reset_tokens', 1);
    }

    public function test_a_reset_link_is_single_use_and_does_not_bypass_two_factor_login(): void
    {
        $this->withoutVite();
        Notification::fake();
        $user = User::factory()->create(['two_factor_secret' => Base32::encodeUpper(random_bytes(20))]);
        $this->post('https://other.example.test/forgot-password', ['email' => $user->email]);
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $link = $notification->toMail($user)->actionUrl;
        $this->assertStringStartsWith(config('app.url').'/reset-password/', $link);
        $this->get($link)->assertOk()->assertHeader('Referrer-Policy', 'no-referrer')
            ->assertSee($notification->token)->assertSee($user->email);

        $password = Str::random(24);
        $data = ['email' => $user->email, 'token' => $notification->token, 'password' => $password, 'password_confirmation' => $password];
        $this->post('/reset-password', ['password_confirmation' => 'mismatch'] + $data)->assertInvalid('password');
        $this->post('/reset-password', ['email' => User::factory()->create()->email] + $data)->assertRedirect('/forgot-password');
        $this->post('/reset-password', $data)->assertRedirect('/login');
        $this->assertGuest();
        $this->assertNull($user->fresh()->remember_token);
        $this->post('/reset-password', $data)->assertRedirect('/forgot-password');
        $this->post('/login', ['email' => $user->email, 'password' => $password])->assertRedirect('/two-factor');
    }

    public function test_an_expired_link_cannot_change_the_password(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/forgot-password', ['email' => $user->email]);
        $token = Notification::sent($user, ResetPassword::class)->sole()->token;
        $this->travel(61)->minutes();

        $password = Str::random(24);
        $this->post('/reset-password', [
            'email' => $user->email, 'token' => $token, 'password' => $password, 'password_confirmation' => $password,
        ])->assertRedirect('/forgot-password')->assertInvalid('email');
        $this->assertSame($user->password, $user->fresh()->password);
    }
}
