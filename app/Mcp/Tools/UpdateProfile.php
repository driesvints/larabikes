<?php

namespace App\Mcp\Tools;

use App\Actions\SaveProfile;
use App\Http\Resources\ProfileResource;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('update_profile')]
#[Description('Update only your own public profile. Username changes your handle. Send only changed fields. For avatar and banner use raw base64 JPEG, PNG or WebP up to 8 MB.')]
#[IsDestructive]
class UpdateProfile extends WriteTool
{
    public function handle(Request $request, SaveProfile $save): ResponseFactory
    {
        $user = $request->user();
        $input = $request->all() + $user->only('name', 'username');
        foreach (['avatar', 'banner'] as $field) {
            if (is_string($input[$field] ?? null)) {
                $input[$field] = $this->photo($input[$field]);
            }
        }
        $save->handle($user, $input);

        return Response::structured((new ProfileResource($user))->resolve());
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->max(80),
            'username' => $schema->string()->description('New handle: 3–30 lowercase letters, numbers or underscores.'),
            'description' => $schema->string()->max(1000)->nullable(),
            'website' => $schema->string()->max(2048)->nullable(),
            'avatar' => $schema->string(),
            'banner' => $schema->string(),
            'remove_avatar' => $schema->boolean(),
            'remove_banner' => $schema->boolean(),
        ];
    }
}
