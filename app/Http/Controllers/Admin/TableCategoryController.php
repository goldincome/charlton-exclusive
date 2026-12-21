<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\TableCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class TableCategoryController extends Controller
{
    public function index(): View
    {
        return view('admin.table-categories.index', [
            'categories' => TableCategory::query()->withCount('tables')->orderBy('name')->get(),
        ]);
    }

    public function create(): View
    {
        return view('admin.table-categories.form', [
            'category' => new TableCategory(['active' => true, 'member_discount_type' => 'percent']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'standard_price' => ['required', 'numeric', 'min:0'],
            'member_discount_type' => ['required', 'in:percent,fixed'],
            'member_discount_value' => ['required', 'numeric', 'min:0'],
            'active' => ['boolean'],
        ]);

        $data['standard_price'] = (int) round(((float) $data['standard_price']) * 100);
        $data['active'] = $request->boolean('active', true);

        TableCategory::create($data);

        return redirect()->route('admin.table-categories.index')->with('status', 'Table category created successfully.');
    }

    public function edit(TableCategory $tableCategory): View
    {
        return view('admin.table-categories.form', [
            'category' => $tableCategory,
        ]);
    }

    public function update(Request $request, TableCategory $tableCategory): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'standard_price' => ['required', 'numeric', 'min:0'],
            'member_discount_type' => ['required', 'in:percent,fixed'],
            'member_discount_value' => ['required', 'numeric', 'min:0'],
            'active' => ['boolean'],
        ]);

        $data['standard_price'] = (int) round(((float) $data['standard_price']) * 100);
        $data['active'] = $request->boolean('active', true);

        $tableCategory->update($data);

        return redirect()->route('admin.table-categories.index')->with('status', 'Table category updated successfully.');
    }

    public function destroy(TableCategory $tableCategory): RedirectResponse
    {
        $tableCategory->delete();

        return redirect()->route('admin.table-categories.index')->with('status', 'Table category deleted.');
    }
}
