<?php

namespace App\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

class SaveProfile
{
    public static function identityRules(?User $user = null): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9_]{3,30}$/', Rule::unique('users')->ignore($user)],
        ];
    }

    public function handle(User $user, array $input): void
    {
        $data = Validator::validate($input, self::identityRules($user) + [
            'description' => 'nullable|string|max:1000',
            'website' => 'nullable|url:http,https|max:2048',
            'avatar' => ['sometimes', ...Photos::RULES],
            'banner' => ['sometimes', ...Photos::RULES],
            'remove_avatar' => 'sometimes|boolean',
            'remove_banner' => 'sometimes|boolean',
        ]);
        $stored = $old = [];
        try {
            foreach (['avatar' => 384, 'banner' => 1920] as $field => $size) {
                if (isset($data[$field])) {
                    $old[] = $user->$field;
                    $image = Photos::prepare($data[$field], $size)->toWebp(85);
                    $stored[] = $data[$field] = Photos::store((string) $image);
                } elseif ($data['remove_'.$field] ?? false) {
                    $old[] = $user->$field;
                    $data[$field] = null;
                }
                unset($data['remove_'.$field]);
            }
            $user->update($data);
        } catch (Throwable $error) {
            Photos::remove($stored);
            throw $error;
        }
        Photos::remove($old);
    }
}
