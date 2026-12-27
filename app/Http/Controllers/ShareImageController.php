<?php

namespace App\Http\Controllers;

use App\Actions\ShareImage;
use App\Models\Bike;
use App\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;

class ShareImageController extends Controller
{
    public function profile(User $user): Response
    {
        return $this->image(new ShareImage($user));
    }

    public function bike(Bike $bike): Response
    {
        return $this->image(new ShareImage($bike->user, $bike));
    }

    private function image(ShareImage $image): Response
    {
        $jpeg = Cache::store('file')->remember('share:'.$image->version(), now()->addDay(), $image->render(...));

        return response($jpeg, 200, ['Content-Type' => 'image/jpeg', 'Cache-Control' => 'public, max-age=86400']);
    }
}
