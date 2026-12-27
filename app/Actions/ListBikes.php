<?php

namespace App\Actions;

use App\Models\Bike;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

class ListBikes
{
    public function handle(array $input, ?User $owner = null): LengthAwarePaginator
    {
        $filters = Validator::make($input, [
            'category' => ['nullable', 'string', Rule::in(array_keys(Bike::CATEGORIES))],
            'search' => ['nullable', 'string', 'max:100'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
        ])->validate();

        return Bike::query()
            ->when($owner, fn (Builder $query, User $owner): Builder => $query->whereBelongsTo($owner))
            ->filter($filters['category'] ?? null, $filters['search'] ?? null)
            ->with('user')
            ->latest('id')
            ->paginate(20, page: $filters['page'] ?? 1);
    }
}
