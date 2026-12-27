<?php

namespace App\Actions;

use App\Models\Bike;
use App\Models\User;
use Throwable;

class SaveBike
{
    public function handle(User $user, array $data, ?Bike $bike = null): Bike
    {
        $bike ??= $user->bikes()->make();
        $old = $bike->photos ?? [];
        $stored = [];
        try {
            foreach ($data['photos'] ?? [] as $file) {
                $stored[] = Photos::store($file);
            }
            $data['photos'] = $stored ?: $old;
            $bike->fill($data)->save();
        } catch (Throwable $error) {
            Photos::remove($stored);
            throw $error;
        }
        Photos::remove(array_diff($old, $bike->photos));

        return $bike;
    }
}
