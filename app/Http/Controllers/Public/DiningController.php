<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\MenuCategory;
use App\Models\MenuItem;
use Illuminate\Contracts\View\View;

class DiningController extends Controller
{
    public function __invoke(): View
    {
        return view('public.dining', [
            'categories' => MenuCategory::query()->where('active', true)
                ->whereHas('items', fn ($q) => $q->where('active', true))
                ->with(['items' => fn ($q) => $q->where('active', true)->with('allergenFlags')])
                ->orderBy('order')
                ->get(),
            'allergens' => MenuItem::ALLERGENS,
            'tables' => DiningTable::query()
                ->where('active', true)
                ->whereHas('hall', fn ($q) => $q->where('allows_table_bookings', true))
                ->with(['category', 'hall', 'images'])
                ->get(),
        ]);
    }
}
