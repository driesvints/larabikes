<?php

namespace App\Actions;

use App\Models\Bike;
use App\Models\User;
use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;
use Intervention\Image\Interfaces\ImageInterface;

class ShareImage
{
    public function __construct(private User $rider, private ?Bike $bike = null) {}

    public function url(): string
    {
        return $this->bike
            ? route('share.bike', ['bike' => $this->bike, 'v' => $this->version()])
            : route('share.profile', ['user' => $this->rider->username, 'v' => $this->version()]);
    }

    public function version(): string
    {
        return substr(hash('sha256', json_encode([
            $this->rider->name, $this->rider->username, $this->rider->avatar,
            $this->bike?->title, $this->bike?->category, $this->bike?->photos[0] ?? $this->rider->banner,
        ], JSON_THROW_ON_ERROR)), 0, 16);
    }

    public function render(): string
    {
        $cover = $this->photo($this->bike?->photos[0] ?? $this->rider->banner);
        $image = $cover ? $cover->cover(1200, 630)
            : ImageManager::gd()->read(public_path('images/alps.webp'))->cover(1200, 630, 'right');
        $image->place(resource_path('images/share-overlay.png'));

        $canvas = $image->core()->native();
        $avatar = $this->photo($this->rider->avatar);
        $x = 50;
        if ($avatar) {
            $portrait = $avatar->cover(112, 112)->core()->native();
            imagefilledellipse($canvas, 110, 520, 120, 120, 0xFFFFFF);
            for ($y = -56; $y < 56; $y++) {
                $half = (int) round(sqrt(56 ** 2 - ($y + 0.5) ** 2));
                imagecopy($canvas, $portrait, 110 - $half, 520 + $y, 56 - $half, 56 + $y, 2 * $half, 1);
            }
            $x = 198;
        }

        $this->line($canvas, $this->bike?->title ?? $this->rider->name, $x, 518, 48);
        $handle = '@'.$this->rider->username;
        $this->line($canvas, $this->bike ? $handle.'   /   '.Bike::CATEGORIES[$this->bike->category] : $handle, $x, 570, 25);

        return (string) $image->toJpeg(90);
    }

    private function photo(?string $path): ?ImageInterface
    {
        if (! $path || ! ($bytes = Storage::get($path))) {
            return null;
        }

        try {
            return ImageManager::gd()->read($bytes);
        } catch (DecoderException) {
            return null;
        }
    }

    private function line(GdImage $canvas, string $text, int $x, int $baseline, int $size): void
    {
        $font = resource_path('images/Manrope-ExtraBold.ttf');
        $text = Str::squish($text);
        $width = 1150 - $x;
        while (imagettfbbox($size, 0, $font, $text)[2] > $width) {
            if ($size > 32) {
                $size -= 2;
            } else {
                $text = mb_substr($text, 0, -2).'…';
            }
        }
        imagettftext($canvas, $size, 0, $x, $baseline, 0xFFFFFF, $font, $text);
    }
}
