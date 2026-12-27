<?php

namespace App\Mcp\Tools;

use App\Http\Resources\BikeResource;
use App\Models\Bike;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tool;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_bike')]
#[Description('Get one bike by ID, including its photos and rider.')]
#[IsReadOnly]
class GetBike extends Tool
{
    public function handle(Request $request): Response|ResponseFactory
    {
        $data = $request->validate(['id' => ['required', 'integer', 'min:1']]);
        $bike = Bike::find($data['id']);

        return $bike ? Response::structured((new BikeResource($bike))->resolve()) : Response::error('Bike not found.');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer()->min(1)->required()];
    }
}
