<?php

namespace App\Mcp\Tools;

use App\Actions\SaveBike as SaveBikeAction;
use App\Http\Resources\BikeResource;
use App\Models\Bike;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsDestructive;

#[Name('save_bike')]
#[Description('Create a bike with title, category, description and photos, or pass an owned bike ID and only the fields to change. Ask before removing photos.')]
#[IsDestructive]
class SaveBike extends WriteTool
{
    public function handle(Request $request, SaveBikeAction $save): Response|ResponseFactory
    {
        $data = $request->validate([
            'id' => 'sometimes|required|integer|min:1',
            'photos' => 'sometimes|required|array|list|min:1|max:6',
            'photos.*' => 'required|string|distinct:strict',
        ]);
        $user = $request->user();
        $bike = null;
        if (isset($data['id'])) {
            $bike = $user->bikes()->find($data['id']);
            if (! $bike) {
                return Response::error('Bike not found in your collection.');
            }
        }

        $fields = ['title', 'description', 'category'];
        $input = $request->all($fields) + ($bike?->only($fields) ?? []);
        $order = [];
        $saved = $bike ? array_combine($bike->photoUrls(), $bike->photos) : [];
        foreach ($data['photos'] ?? [] as $photo) {
            if (isset($saved[$photo])) {
                $order[] = $saved[$photo];
            } else {
                $order[] = 'new';
                $input['photos'][] = $this->photo($photo);
            }
        }

        $attributes = Validator::validate($input, SaveBikeAction::rules($bike));
        if ($order) {
            $attributes['photo_order'] = $order;
        }
        $bike = $save->handle($user, $attributes, $bike);

        return Response::structured((new BikeResource($bike))->resolve());
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'id' => $schema->integer()->min(1),
            'title' => $schema->string()->max(100),
            'description' => $schema->string()->max(5000),
            'category' => $schema->string()->enum(array_keys(Bike::CATEGORIES)),
            'photos' => $schema->array()->items($schema->string())->min(1)->max(6)->unique()
                ->description('Full gallery, cover first. Use current get_bike photo URLs or raw base64 JPEG, PNG or WebP (8 MB each). Missing photos are deleted. Omit the field to keep all.'),
        ];
    }
}
