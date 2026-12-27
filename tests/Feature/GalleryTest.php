<?php

namespace Tests\Feature;

use App\Models\Bike;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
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

    public function test_a_new_rider_can_update_their_profile_and_publish_replace_and_remove_photos(): void
    {
        Storage::fake();
        $identity = ['name' => 'Jo Rider', 'username' => 'jorider'];
        $login = ['email' => 'jo@example.test', 'password' => Str::random(20)];
        $this->get('/bikes/create')->assertRedirect('/login');
        $this->post('/register', $identity + $login + ['password_confirmation' => $login['password']])->assertRedirect('/bikes/create');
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

        $this->post('/logout')->assertRedirect('/');
        $this->assertGuest();
        $this->post('/login', $login)->assertRedirect('/');
        $this->assertAuthenticatedAs($rider);
    }
}
