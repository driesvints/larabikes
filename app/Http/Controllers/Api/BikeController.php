<?php

namespace App\Http\Controllers\Api;

use App\Actions\ListBikes;
use App\Actions\SaveBike;
use App\Http\Requests\BikeRequest;
use App\Http\Resources\BikeResource;
use App\Models\Bike;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;

class BikeController
{
    public function index(Request $request, ListBikes $listBikes): AnonymousResourceCollection
    {
        return BikeResource::collection($listBikes->handle($request->query()))->preserveQuery();
    }

    public function show(Bike $bike): BikeResource
    {
        return new BikeResource($bike);
    }

    public function store(BikeRequest $request, SaveBike $saveBike): BikeResource
    {
        return new BikeResource($saveBike->handle($request->user(), $request->validated()));
    }

    public function update(BikeRequest $request, Bike $bike, SaveBike $saveBike): BikeResource
    {
        return new BikeResource($saveBike->handle($request->user(), $request->validated(), $bike));
    }

    public function destroy(Bike $bike): Response
    {
        Gate::authorize('delete', $bike);
        $bike->delete();

        return response()->noContent();
    }
}
