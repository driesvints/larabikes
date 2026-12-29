<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PHPUnit\Framework\Attributes\RunInSeparateProcess;
use Tests\TestCase;

class GalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_scroll_preserves_filters_and_returns_every_matching_bike_once(): void
    {
        $rider = User::factory()->create();
        $matches = Bike::factory(16)->for($rider)->create(['category' => 'road', 'title' => 'Sunday 5%']);
        Bike::factory()->create(['category' => 'gravel', 'title' => 'Sunday 5%']);
        Bike::factory()->create(['category' => 'road', 'title' => 'Sunday 55']);

        $url = '/?category=road&search=5%25';
        $seen = [];
        do {
            $page = $this->get($url)->assertOk()->assertSee($rider->name)->viewData('bikes');
            $seen = [...$seen, ...$page->pluck('id')];
            $this->assertLessThanOrEqual($matches->count(), count($seen));
        } while ($url = $page->nextPageUrl());

        $this->assertEqualsCanonicalizing($matches->modelKeys(), $seen);
    }

    public function test_profile_and_bike_pages_link_to_the_rider_and_exclude_private_data(): void
    {
        $bike = Bike::factory()->create(['title' => 'Blue Lightning']);
        $other = Bike::factory()->create(['title' => 'Red Comet']);
        $profile = '/@'.$bike->user->username;
        $this->get($profile)->assertOk()->assertSee($bike->title)->assertDontSee($other->title)->assertDontSee($bike->user->email);
        $this->get('/bikes/'.$bike->id)->assertOk()->assertSee($bike->user->name)->assertSee($profile)->assertDontSee('Edit bike');
        $this->actingAs($other->user);
        $this->get('/bikes/'.$bike->id.'/edit')->assertForbidden();
        $this->put('/bikes/'.$bike->id, ['title' => 'Changed'])->assertForbidden();
        $this->delete('/bikes/'.$bike->id)->assertForbidden();
        $this->assertSame('Blue Lightning', $bike->fresh()->title);
    }

    public function test_public_pages_publish_share_images_that_follow_profile_and_cover_changes(): void
    {
        Storage::fake();
        $this->get('/')->assertOk()->assertSee('property="og:image" content="'.asset('images/larabikes.jpg').'"', false);
        $this->assertSame([1200, 630, IMAGETYPE_JPEG], array_slice(getimagesize(public_path('images/larabikes.jpg')), 0, 3));

        $rider = User::factory()->create(['name' => 'Alex & Jo']);
        $profile = '/@'.$rider->username;
        $fallback = $this->get($profile)->assertOk()->assertSee('property="og:type" content="profile"', false)
            ->assertDontSee($rider->email)->assertSee('Alex & Jo (@'.$rider->username.')');
        $fallbackImage = Str::betweenFirst($fallback->getContent(), 'property="og:image" content="', '"');
        $this->get($fallbackImage)->assertOk()->assertHeader('Content-Type', 'image/jpeg');

        $rider->update([
            'avatar' => UploadedFile::fake()->image('avatar.png')->store('uploads'),
            'banner' => UploadedFile::fake()->image('banner.jpg')->store('uploads'),
        ]);
        $bike = Bike::factory()->for($rider)->create(['photos' => [UploadedFile::fake()->image('bike.jpg')->store('uploads')]]);
        $previous = $fallbackImage;
        foreach ([$profile, '/bikes/'.$bike->id] as $path) {
            $page = $this->get($path)->assertOk()->assertSee('summary_large_image')->assertDontSee($previous);
            $previous = Str::betweenFirst($page->getContent(), 'property="og:image" content="', '"');
            $this->assertStringStartsWith(url('/share/').'/', $previous);
            $image = $this->get($previous)->assertOk()->assertHeader('Content-Type', 'image/jpeg')->assertHeaderMissing('Set-Cookie');
            $this->assertTrue($image->headers->hasCacheControlDirective('public'));
            $this->assertSame([1200, 630, IMAGETYPE_JPEG], array_slice(getimagesizefromstring($image->getContent()), 0, 3));
        }

        $bike->update(['photos' => [UploadedFile::fake()->image('new.jpg')->store('uploads')]]);
        $this->get('/bikes/'.$bike->id)->assertDontSee($previous);
        $bike->delete();
        $this->get($previous)->assertNotFound();
    }

    #[RunInSeparateProcess]
    public function test_photo_check_rotates_a_large_portrait_within_the_production_memory_limit(): void
    {
        ini_set('memory_limit', '256M');
        $this->actingAs(User::factory()->create());
        $jpeg = UploadedFile::fake()->image('bike.jpg', 5712, 4284)->get();
        $exifRotateClockwise = hex2bin('ffe1002245786966000049492a0008000000010012010300010000000600000000000000');
        $photo = UploadedFile::fake()->createWithContent('bike.jpg', substr_replace($jpeg, $exifRotateClockwise, 2, 0));

        $webp = $this->post('/bikes/check-photo', ['photo' => $photo])->assertOk()->getContent();

        $this->assertSame([1440, 1920, IMAGETYPE_WEBP], array_slice(getimagesizefromstring($webp), 0, 3));
        // External GD allocates outside PHP's memory limit. Linux reports peak resident memory in KiB.
        if (PHP_OS_FAMILY === 'Linux') {
            $this->assertLessThan(256 * 1024, getrusage()['ru_maxrss']);
        }
    }

    public function test_only_the_same_rider_can_reuse_an_approved_photo_without_a_second_scan(): void
    {
        Storage::fake();
        config(['services.model_gateway.key' => Str::random()]);
        Http::fakeSequence()
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => 'YES']]]])
            ->push(['choices' => [['finish_reason' => 'stop', 'message' => ['content' => 'NO']]]])
            ->pushStatus(502);

        $this->postJson('/bikes/check-photo')->assertUnauthorized();
        $this->actingAs(User::factory()->create());
        $photo = $this->post('/bikes/check-photo', ['photo' => UploadedFile::fake()->image('road.jpg', 2100, 1400)])
            ->assertOk()->assertHeader('Content-Type', 'image/webp')->getContent();
        $this->assertSame([1920, 1280, IMAGETYPE_WEBP], array_slice(getimagesizefromstring($photo), 0, 3));
        $this->assertEmpty(Storage::allFiles());

        $data = ['title' => 'Road bike', 'category' => 'road', 'description' => 'Steel frame'];
        $upload = UploadedFile::fake()->createWithContent('bike.webp', $photo);
        $this->post('/bikes', $data + ['photos' => [$upload]])->assertRedirect();
        $this->assertSame($photo, Storage::get(Bike::sole()->photos[0]));
        $this->post('/bikes', $data + ['photos' => [$upload, UploadedFile::fake()->image('other.jpg')]])
            ->assertInvalid('photos.1');

        $this->actingAs(User::factory()->create())->post('/bikes', $data + ['photos' => [$upload]], ['Accept' => 'application/json'])
            ->assertServiceUnavailable();
        $this->assertSame(Bike::sole()->photos, Storage::allFiles());
    }

    public function test_incomplete_or_unavailable_scans_return_503_instead_of_approving_a_photo(): void
    {
        Storage::fake();
        config(['services.model_gateway.key' => Str::random()]);
        Http::fakeSequence()
            ->push(['choices' => [['finish_reason' => 'length', 'message' => ['content' => 'YES']]]])
            ->pushFailedConnection();
        $this->actingAs(User::factory()->create());
        $photo = UploadedFile::fake()->image('bike.png');
        for ($i = 0; $i < 2; $i++) {
            $this->post('/bikes/check-photo', ['photo' => $photo], ['Accept' => 'application/json'])
                ->assertServiceUnavailable()->assertJsonValidationErrors('photos');
        }
        $this->assertEmpty(Storage::allFiles());
    }

    public function test_riders_can_mix_new_and_saved_photos_then_change_the_cover_without_reuploading(): void
    {
        Storage::fake();
        $this->actingAs(User::factory()->create());
        $data = ['title' => 'Ridge', 'category' => 'gravel', 'description' => 'Steel frame'];
        $this->post('/bikes', $data + [
            'photos' => [UploadedFile::fake()->image('side.jpg'), UploadedFile::fake()->image('front.jpg')],
        ])->assertRedirect();
        $bike = Bike::sole();
        [$side, $front] = $bike->photos;
        $url = '/bikes/'.$bike->id;

        $this->put($url, $data + [
            'photo_order' => [$front, 'new', $side],
            'photos' => [UploadedFile::fake()->image('bars.png')],
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('url', url($url));
        $bars = $bike->refresh()->photos[1];
        $this->assertSame([$front, $bars, $side], $bike->photos);
        Storage::assertExists($bike->photos);

        $this->put($url, $data + ['photo_order' => [$bars, $front]])->assertRedirect($url);
        $this->assertSame([$bars, $front], $bike->refresh()->photos);
        Storage::assertMissing($side);
        Storage::assertExists([$front, $bars]);
        $this->get('/')->assertSee($bike->photoUrls()[0])->assertDontSee($bike->photoUrls()[1]);
    }

    public function test_photo_edits_reject_unowned_duplicate_missing_and_excess_photos(): void
    {
        Storage::fake();
        $paths = array_map(fn (int $i): string => "uploads/$i.webp", range(1, 6));
        $bike = Bike::factory()->create(['photos' => $paths]);
        $foreign = Bike::factory()->create()->photos[0];
        $this->actingAs($bike->user);
        $data = $bike->only('title', 'description', 'category');
        $url = '/bikes/'.$bike->id;
        foreach ([[], [$foreign], [$paths[0], $paths[0]], ['new']] as $order) {
            $this->putJson($url, $data + ['photo_order' => $order])->assertUnprocessable();
        }
        $this->put($url, $data + [
            'photo_order' => [...$paths, 'new'], 'photos' => [UploadedFile::fake()->image('extra.jpg')],
        ])->assertInvalid('photo_order');
        $this->assertSame($paths, $bike->fresh()->photos);
    }

    public function test_riders_can_register_and_sign_in_without_verification_when_disabled(): void
    {
        config(['auth.email_verification' => false]);
        Notification::fake();
        $login = ['email' => 'jo@example.test', 'password' => Str::random(20)];
        $this->post('/register', $login + [
            'name' => 'Jo Rider', 'username' => 'jorider', 'password_confirmation' => $login['password'],
        ])->assertRedirect('/@jorider');

        $this->get('/@jorider')->assertOk()->assertSee('Add bike')->assertSee('Edit profile');
        $this->get('/email/verify')->assertNotFound();
        $this->post('/email/verification-notification')->assertNotFound();
        $this->post('/logout')->assertRedirect('/');
        $this->post('/login', $login)->assertRedirect('/');
        $this->get('/bikes/create')->assertOk();
        $this->assertFalse(User::sole()->hasVerifiedEmail());
        Notification::assertNothingSent();
    }

    public function test_new_riders_must_follow_their_own_signed_link_before_managing_bikes(): void
    {
        config(['auth.email_verification' => true]);
        Notification::fake();
        $identity = ['name' => 'Jo Rider', 'username' => 'jorider'];
        $login = ['email' => 'jo@example.test', 'password' => Str::random(20)];
        $this->get('/bikes/create')->assertRedirect('/login');
        $this->post('/register', $identity + $login + ['password_confirmation' => $login['password']])->assertRedirect('/email/verify');
        $rider = User::sole();
        $this->get('/email/verify')->assertOk()->assertSee('Verification link sent.')->assertSee($rider->email);
        $this->post('/bikes')->assertRedirect('/email/verify');
        $this->put('/settings', $identity)->assertRedirect('/email/verify');
        $this->post('/settings/tokens')->assertRedirect('/email/verify');
        $link = Notification::sent($rider, VerifyEmail::class)->sole()->toMail($rider)->actionUrl;
        $this->get($link.'&extra=1')->assertForbidden();
        $this->assertFalse($rider->fresh()->hasVerifiedEmail());
        $this->get($link)->assertRedirect('/bikes/create');
        $this->assertTrue($rider->fresh()->hasVerifiedEmail());
        $this->get('/bikes/create')->assertOk();
        $this->post('/email/verification-notification')->assertRedirect('/');
        Notification::assertSentToTimes($rider, VerifyEmail::class, 1);

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->post('/login', $login)->assertRedirect('/');
        $this->assertAuthenticatedAs($rider);
    }

    public function test_existing_riders_can_request_a_new_link_but_cannot_use_an_expired_or_another_riders_link(): void
    {
        config(['auth.email_verification' => true]);
        Notification::fake();
        $password = Str::random(20);
        $rider = User::factory()->unverified()->create(['password' => $password]);
        $this->post('/login', ['email' => $rider->email, 'password' => $password])->assertRedirect('/email/verify');
        $this->get('/email/verify')->assertSee('Send verification link');
        $this->post('/email/verification-notification')->assertRedirect('/email/verify');
        $link = Notification::sent($rider, VerifyEmail::class)->sole()->toMail($rider)->actionUrl;
        $other = User::factory()->unverified()->create();
        $this->get((new VerifyEmail)->toMail($other)->actionUrl)->assertForbidden();
        $this->travel(61)->minutes();
        $this->get($link)->assertForbidden();
        $this->assertFalse($rider->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
        $this->post('/email/verification-notification')->assertRedirect('/email/verify');
        $freshLink = Notification::sent($rider, VerifyEmail::class)->last()->toMail($rider)->actionUrl;
        $this->post('/logout')->assertRedirect('/');
        $this->get('/')->assertOk();
        $this->get($freshLink)->assertRedirect('/login');
        $this->post('/login', ['email' => $rider->email, 'password' => $password])->assertRedirect($freshLink);
        $this->get($freshLink)->assertRedirect('/@'.$rider->username);
        $this->assertTrue($rider->fresh()->hasVerifiedEmail());
    }

    public function test_a_verified_rider_can_update_their_profile_and_publish_replace_and_remove_photos(): void
    {
        Storage::fake();
        $identity = ['name' => 'Jo Rider', 'username' => 'jorider'];
        $this->actingAs(User::factory()->create($identity));
        $this->put('/settings', $identity + ['website' => 'javascript:alert(1)'])->assertInvalid('website');
        $this->put('/settings', $identity + [
            'website' => 'https://example.org', 'description' => 'A trail rider.',
            'avatar' => UploadedFile::fake()->image('avatar.jpg'), 'banner' => UploadedFile::fake()->image('banner.png'),
        ])->assertRedirect('/@jorider');
        $rider = User::sole();
        Storage::assertExists([$rider->avatar, $rider->banner]);
        $this->get('/@jorider')->assertOk()->assertSee('A trail rider.')->assertSee('https://example.org')->assertSee($rider->avatarUrl());

        $data = ['title' => 'Trail bike', 'category' => 'mountain', 'description' => 'Hardtail'];
        $this->post('/bikes', $data + ['photos' => [UploadedFile::fake()->image('first.png'), UploadedFile::fake()->image('second.jpg')]])->assertRedirect();
        $bike = $rider->bikes()->sole();
        $this->assertCount(2, $bike->photos);
        Storage::assertExists($bike->photos);
        $this->put('/bikes/'.$bike->id, $data + ['photos' => [UploadedFile::fake()->image('new.jpg')]])->assertRedirect();
        Storage::assertMissing($bike->photos);
        $bike->refresh();
        Storage::assertExists($bike->photos);
        $this->delete('/bikes/'.$bike->id)->assertRedirect('/@jorider');
        Storage::assertMissing($bike->photos);
    }
}
