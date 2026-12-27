<?php

namespace App\Models;

use App\Actions\Photos;
use Database\Factories\BikeFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['title', 'description', 'category', 'photos'])]
class Bike extends Model
{
    /** @use HasFactory<BikeFactory> */
    use HasFactory;

    public const CATEGORIES = [
        'road' => 'Road', 'gravel' => 'Gravel', 'mountain' => 'Mountain', 'time-trial' => 'Time trial',
    ];

    protected static function booted(): void
    {
        static::creating(function (Bike $bike): void {
            $bike->shuffle_key = random_int(1, 2147483646);
        });
        static::deleted(fn (Bike $bike) => Photos::remove($bike->photos));
    }

    protected function casts(): array
    {
        return ['photos' => 'array'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function photoUrls(): array
    {
        return array_map(Photos::url(...), $this->photos);
    }

    #[Scope]
    protected function filter(Builder $query, ?string $category, ?string $search): void
    {
        if (filled($category)) {
            $query->where('category', $category);
        }
        if (filled($search)) {
            $term = strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']);
            $query->whereRaw("title LIKE ? ESCAPE '!'", ["%{$term}%"]);
        }
    }
}
