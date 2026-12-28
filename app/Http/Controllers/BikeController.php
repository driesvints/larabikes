<?php

namespace App\Http\Controllers;

use App\Actions\CheckBikePhotos;
use App\Actions\Photos;
use App\Actions\SaveBike;
use App\Http\Requests\BikeRequest;
use App\Models\Bike;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class BikeController extends Controller
{
    public function show(Bike $bike): View
    {
        return view('bikes.show', ['bike' => $bike]);
    }

    public function create(): View
    {
        return view('bikes.form', ['bike' => new Bike]);
    }

    public function edit(Bike $bike): View
    {
        Gate::authorize('update', $bike);

        return view('bikes.form', ['bike' => $bike]);
    }

    public function checkPhoto(Request $request, CheckBikePhotos $check): Response
    {
        $data = $request->validate(['photo' => ['bail', 'required', ...Photos::RULES]]);
        [$webp] = $check->handle($request->user(), [$data['photo']]);

        return response($webp, 200, ['Content-Type' => 'image/webp', 'Cache-Control' => 'private, no-store']);
    }

    public function save(BikeRequest $request, SaveBike $action, ?Bike $bike = null): RedirectResponse|JsonResponse
    {
        $bike = $action->handle($request->user(), $request->validated(), $bike);

        return $request->expectsJson()
            ? response()->json(['url' => route('bikes.show', $bike)])
            : to_route('bikes.show', $bike);
    }

    public function destroy(Bike $bike): RedirectResponse
    {
        Gate::authorize('delete', $bike);
        $bike->delete();

        return to_route('profile', auth()->user()->username);
    }
}
