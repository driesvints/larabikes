<?php

namespace App\Http\Controllers;

use App\Models\Bike;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class GalleryController extends Controller
{
    public function __invoke(Request $request, ?User $user = null): View
    {
        $filters = $request->validate([
            'category' => ['nullable', 'string', Rule::in(array_keys(Bike::CATEGORIES))],
            'search' => ['nullable', 'string', 'max:100'],
            'seed' => ['sometimes', 'integer', 'between:1,2147483646'],
        ]);
        $category = $filters['category'] ?? '';
        $search = $filters['search'] ?? '';
        $seed = (int) ($filters['seed'] ?? random_int(1, 2147483646));

        // Give each visit its own stable ordering across MySQL and SQLite cursor pages.
        $bikes = Bike::query()->with('user')
            ->when($user, fn ($query) => $query->whereBelongsTo($user))
            ->filter($category, $search)
            ->select('bikes.*')
            ->selectRaw("(shuffle_key * {$seed} % 2147483647) as position_key")
            ->orderBy('position_key')->orderBy('id')
            ->cursorPaginate(6)->appends(compact('category', 'search', 'seed'));

        return view($request->ajax() ? 'bikes.grid' : 'gallery', compact('user', 'bikes', 'category', 'search', 'seed'));
    }
}
