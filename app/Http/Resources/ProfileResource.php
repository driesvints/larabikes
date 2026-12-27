<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'username' => $this->username,
            'name' => $this->name,
            'description' => $this->description,
            'website' => $this->website,
            'avatar_url' => $this->avatarUrl(),
            'banner_url' => $this->bannerUrl(),
        ];
    }
}
