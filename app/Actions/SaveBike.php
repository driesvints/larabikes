<?php

namespace App\Actions;

use App\Models\Bike;
use App\Models\User;
use Illuminate\Validation\Rule;
use Throwable;

class SaveBike
{
    public function __construct(private CheckBikePhotos $checkPhotos) {}

    public static function rules(?Bike $bike): array
    {
        return [
            'title' => ['required', 'string', 'max:100'],
            'category' => ['required', 'string', Rule::in(array_keys(Bike::CATEGORIES))],
            'description' => ['required', 'string', 'max:5000'],
            'photos' => [$bike ? 'sometimes' : 'required', 'array', 'list', 'min:1', 'max:6'],
            'photos.*' => ['bail', ...Photos::RULES],
        ];
    }

    public function handle(User $user, array $data, ?Bike $bike = null): Bike
    {
        $bike ??= $user->bikes()->make();
        $old = $bike->photos ?? [];
        $stored = [];
        try {
            foreach ($this->checkPhotos->handle($user, $data['photos'] ?? []) as $webp) {
                $stored[] = Photos::store($webp);
            }
            if (isset($data['photo_order'])) {
                $data['photos'] = [];
                $next = 0;
                foreach ($data['photo_order'] as $photo) {
                    $data['photos'][] = $photo === 'new' ? $stored[$next++] : $photo;
                }
                unset($data['photo_order']);
            } else {
                $data['photos'] = $stored ?: $old;
            }
            $bike->fill($data)->save();
        } catch (Throwable $error) {
            Photos::remove($stored);
            throw $error;
        }
        Photos::remove(array_diff($old, $bike->photos));

        return $bike;
    }
}
