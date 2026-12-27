<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $studio = User::firstOrCreate(['username' => 'larabikes'], [
            'name' => 'Larabikes Studio',
            'email' => 'studio@larabikes.invalid',
            'password' => Str::random(64),
            'avatar' => 'images/studio.svg',
            'banner' => 'images/alps.webp',
            'description' => 'The Larabikes launch collection. These fictional builds and AI-generated images show what you can share here. Add your own bike to join the gallery.',
        ]);
        if (! $studio->wasRecentlyCreated) {
            return;
        }

        $collection = [
            ['Rouge Aero SL', 'road', 'A fast road build in candy red, with deep carbon rims, tan sidewalls and an integrated cockpit. Made for the sprint to the town sign.'],
            ['Alpine Explorer', 'gravel', 'A sage green gravel build for long days around the lake. Wide tyres and a low gear for the climbs, with a slim frame bag for a rain shell.'],
            ['Ember Trail 29', 'mountain', 'A full suspension 29er for steep forest trails. The burnt orange frame picks up the colours of the pine needles on the ground.'],
            ['Monochrome TT', 'time-trial', 'A stripped-back race setup in ivory and black. A solid disc at the back, a deep rim up front and narrow extensions for racing the clock.'],
            ['Riviera Blue', 'road', 'A cobalt blue aero build for the coast road. Compact gearing for the hairpins above the harbour and deep rims for the ride home.'],
            ['Golden Hour', 'gravel', 'Steel tubes, leather tape and a set of canvas bags. An overnight setup with room for a stove, a bivvy and breakfast.'],
            ['Mint Sprint', 'road', 'A lightweight road bike with a mint finish, black contact points and fast rolling tyres. Built for short climbs and Sunday café rides.'],
            ['Granite Peak', 'mountain', 'A matte black trail bike with a bright blue fork. A dropper post and plenty of travel keep the rider centred on rough descents.'],
        ];

        foreach ($collection as $index => [$title, $category, $description]) {
            $photos = ["images/bike-{$index}.webp"];
            if ($index < 4) {
                $photos[] = "images/detail-{$index}.webp";
            }
            $studio->bikes()->create(compact('title', 'category', 'description', 'photos'));
        }
    }
}
