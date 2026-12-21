<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DiningTable;
use App\Models\Hall;
use App\Models\TableCategory;
use App\Models\TableImage;
use App\Services\StorageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class DiningTableController extends Controller
{
    public function __construct(private StorageService $storage) {}

    public function index(): View
    {
        return view('admin.dining-tables.index', [
            'tables' => DiningTable::query()->with(['hall', 'category', 'images'])->latest()->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.dining-tables.form', [
            'diningTable' => new DiningTable,
            'halls' => Hall::query()->active()->get(),
            'categories' => TableCategory::query()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:255', 'unique:dining_tables,number'],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('dining_tables', 'slug')],
            'hall_id' => ['nullable', 'exists:halls,id'],
            'table_category_id' => ['required', 'exists:table_categories,id'],
            'capacity' => ['required', 'integer', 'min:1'],
            'section' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'active' => ['boolean'],
            'image' => ['nullable', 'image', 'max:10240'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:10240'],
        ]);

        $data['slug'] = filled($data['slug'] ?? null) ? Str::slug($data['slug']) : null;

        $diningTable = DB::transaction(function () use ($request, $data): DiningTable {
            $diningTable = DiningTable::query()->create([
                'number' => $data['number'],
                'slug' => $data['slug'],
                'hall_id' => $data['hall_id'] ?? null,
                'table_category_id' => $data['table_category_id'],
                'capacity' => $data['capacity'],
                'section' => $data['section'] ?? null,
                'description' => $data['description'] ?? null,
                'active' => $request->boolean('active', true),
            ]);

            $this->syncImages($request, $diningTable);

            return $diningTable;
        });

        return redirect()->route('admin.dining-tables.edit', $diningTable)->with('status', 'Dining table created successfully.');
    }

    public function edit(DiningTable $diningTable): View
    {
        return view('admin.dining-tables.form', [
            'diningTable' => $diningTable->load('images'),
            'halls' => Hall::query()->active()->get(),
            'categories' => TableCategory::query()->get(),
        ]);
    }

    public function update(Request $request, DiningTable $diningTable): RedirectResponse
    {
        $data = $request->validate([
            'number' => ['required', 'string', 'max:255', 'unique:dining_tables,number,'.$diningTable->id],
            'slug' => ['nullable', 'string', 'max:255', Rule::unique('dining_tables', 'slug')->ignore($diningTable->id)],
            'hall_id' => ['nullable', 'exists:halls,id'],
            'table_category_id' => ['required', 'exists:table_categories,id'],
            'capacity' => ['required', 'integer', 'min:1'],
            'section' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'active' => ['boolean'],
            'image' => ['nullable', 'image', 'max:10240'],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'max:10240'],
        ]);

        $attributes = [
            'number' => $data['number'],
            'hall_id' => $data['hall_id'] ?? null,
            'table_category_id' => $data['table_category_id'],
            'capacity' => $data['capacity'],
            'section' => $data['section'] ?? null,
            'description' => $data['description'] ?? null,
            'active' => $request->boolean('active', true),
        ];

        if (filled($data['slug'] ?? null)) {
            $attributes['slug'] = Str::slug($data['slug']);
        }

        DB::transaction(function () use ($request, $diningTable, $attributes): void {
            $diningTable->update($attributes);
            $this->syncImages($request, $diningTable);
        });

        return redirect()->route('admin.dining-tables.edit', $diningTable)->with('status', 'Dining table updated successfully.');
    }

    public function destroy(DiningTable $diningTable): RedirectResponse
    {
        foreach ($diningTable->images as $image) {
            $this->storage->delete($image->path);
        }

        $diningTable->delete();

        return redirect()->route('admin.dining-tables.index')->with('status', 'Dining table deleted.');
    }

    public function destroyImage(TableImage $image): RedirectResponse
    {
        $this->storage->delete($image->path);
        $image->delete();

        return back()->with('status', 'Table image deleted.');
    }

    private function syncImages(Request $request, DiningTable $diningTable): void
    {
        if ($request->hasFile('image')) {
            $stored = $this->storage->storeImage($request->file('image'), 'public/tables');

            $diningTable->images()->create([
                'path' => $stored['path'],
                'alt_text' => 'Table '.$diningTable->number,
                'order' => ((int) $diningTable->images()->min('order')) - 1,
            ]);
        }

        $order = (int) $diningTable->images()->max('order');

        foreach ($request->file('images', []) as $file) {
            $stored = $this->storage->storeImage($file, 'public/tables');

            $diningTable->images()->create([
                'path' => $stored['path'],
                'alt_text' => 'Table '.$diningTable->number,
                'order' => ++$order,
            ]);
        }
    }
}
