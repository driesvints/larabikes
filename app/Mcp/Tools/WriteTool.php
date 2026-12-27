<?php

namespace App\Mcp\Tools;

use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Server\Tool;

abstract class WriteTool extends Tool
{
    /** @var list<resource> Keep temporary files open until the tool finishes. */
    private array $files = [];

    public function shouldRegister(): bool
    {
        return auth()->user()?->tokenCan('mcp:write') ?? false;
    }

    protected function photo(string $encoded): UploadedFile
    {
        $bytes = strlen($encoded) <= 11184812 ? base64_decode($encoded, true) : false;
        if (! $bytes || strlen($bytes) > 8 * 1024 * 1024) {
            throw ValidationException::withMessages(['photos' => 'Send a base64 image up to 8 MB or a current photo URL from this bike.']);
        }

        $this->files[] = $file = tmpfile();
        fwrite($file, $bytes);

        return new UploadedFile(stream_get_meta_data($file)['uri'], 'photo', test: true);
    }
}
