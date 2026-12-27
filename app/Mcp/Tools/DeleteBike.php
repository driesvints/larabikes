<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('delete_bike')]
#[Description('Permanently delete one of your bikes and all its photos. Confirm with the rider first.')]
#[IsDestructive]
class DeleteBike extends WriteTool
{
    public function handle(Request $request): Response
    {
        $data = $request->validate(['id' => 'required|integer|min:1']);
        $bike = $request->user()->bikes()->find($data['id']);
        if (! $bike) {
            return Response::error('Bike not found in your collection.');
        }
        $bike->delete();

        return Response::text('Bike and photos deleted.');
    }

    public function schema(JsonSchema $schema): array
    {
        return ['id' => $schema->integer()->min(1)->required()];
    }
}
