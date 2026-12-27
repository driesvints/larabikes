<?php

namespace App\Actions;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Intervention\Image\Exceptions\DecoderException;
use Intervention\Image\ImageManager;
use RuntimeException;

class Photos
{
    public const RULES = ['file', 'image', 'mimes:jpeg,png,webp', 'max:8192', 'dimensions:max_width=6000,max_height=6000'];

    public static function url(string $path): string
    {
        return str_starts_with($path, 'images/') ? asset($path) : url(Storage::url($path));
    }

    public static function store(UploadedFile $file, int $size = 1920): string
    {
        $path = 'uploads/'.Str::uuid().'.webp';
        try {
            $image = ImageManager::gd(decodeAnimation: false, strip: true)->read($file)
                ->scaleDown(width: $size, height: $size)->toWebp(85);
        } catch (DecoderException) {
            throw ValidationException::withMessages(['photos' => 'One of the images could not be read.']);
        }
        if (! Storage::put($path, (string) $image)) {
            throw new RuntimeException('Could not store image.');
        }

        return $path;
    }

    public static function remove(array $paths): void
    {
        foreach ($paths as $path) {
            if ($path && str_starts_with($path, 'uploads/')) {
                Storage::delete($path);
            }
        }
    }
}
