<?php

namespace App\Mcp\Tools;

use App\Http\Resources\ProfileResource;
use App\Models\User;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_profile')]
#[Description('Look up a public rider profile by username. Omit the username for your own profile.')]
#[IsReadOnly]
class GetProfile extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate(['username' => ['sometimes', 'required', 'string', 'max:255']]);
        $user = isset($data['username']) ? User::where('username', $data['username'])->first() : $request->user();

        return $user ? Response::structured((new ProfileResource($user))->resolve()) : Response::error('Rider not found.');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['username' => $schema->string()->max(255)];
    }
}
