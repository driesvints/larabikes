<?php

namespace App\Mcp\Tools;

use App\Actions\ListBikes as ListBikesAction;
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

#[Name('list_bikes')]
#[Description('List the newest bikes, optionally filtering by category or search text. Returns 20 bikes per page.')]
#[IsReadOnly]
class ListBikes extends Tool
{
    public function handle(Request $request, ListBikesAction $listBikes): ResponseFactory
    {
        $request->validate(['mine' => 'sometimes|boolean']);
        $bikes = $listBikes->handle($request->all(), $request->boolean('mine') ? $request->user() : null);

        return Response::structured([
            'data' => BikeResource::collection($bikes)->resolve(),
            'current_page' => $bikes->currentPage(),
            'last_page' => $bikes->lastPage(),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'mine' => $schema->boolean()->description('Only list my own bikes. Use this to find IDs before editing.'),
            'search' => $schema->string()->max(100),
            'category' => $schema->string()->enum(array_keys(Bike::CATEGORIES)),
            'page' => $schema->integer()->min(1)->max(1000000),
        ];
    }
}
