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
