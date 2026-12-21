@extends('layouts.panel', ['title' => ($item->exists ? 'Edit' : 'Create').' Menu Item'])

@section('content')
<header style="margin-bottom: 32px;">
    <a href="{{ route('admin.menu.index') }}" class="link-claret" style="font-size: 14px;">&larr; Back to menu</a>
    <h1 style="font-size: 32px; margin: 12px 0 8px;">{{ $item->exists ? 'Edit item: '.$item->name : 'Create new menu item' }}</h1>
    <p style="color: var(--slate-600);">Set the item's category, description and price. Active items show on the public dining page.</p>
</header>

@if ($errors->any())
    <div role="alert" style="background: #FEEBEE; color: #C62828; padding: 14px 18px; border-radius: 4px; margin-bottom: 24px; border-left: 4px solid #E53935;">
        <ul style="margin: 0 0 0 18px;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

@if ($categories->isEmpty())
    <div class="card-light" style="max-width: 600px;">
        <p style="color: var(--slate-600); margin: 0 0 18px;">You need a menu category before adding items.</p>
        <a href="{{ route('admin.menu.categories.create') }}" class="btn btn-navy">Create a category</a>
    </div>
@else
    <div class="card-light" style="max-width: 640px;">
        <form method="POST" action="{{ $item->exists ? route('admin.menu.items.update', $item) : route('admin.menu.items.store') }}" enctype="multipart/form-data" style="display: grid; gap: 20px;">
            @csrf
            @if ($item->exists) @method('PUT') @endif

            <div>
                <label class="field-label" for="menu_category_id">Category *</label>
                <select class="field-light" id="menu_category_id" name="menu_category_id" required>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}" @selected(old('menu_category_id', $item->menu_category_id) == $category->id)>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div>
                <label class="field-label" for="name">Item Name *</label>
                <input class="field-light" id="name" name="name" value="{{ old('name', $item->name) }}" required placeholder="e.g. Chargrilled Sirloin">
            </div>

            <div>
                <label class="field-label" for="slug">Slug</label>
                <input class="field-light" id="slug" name="slug" value="{{ old('slug', $item->slug) }}" placeholder="e.g. chargrilled-sirloin">
                <p style="font-size: 13px; color: var(--slate-600); margin-top: 6px;">Used in the public URL (/menu/…). Leave blank to generate from the item name.</p>
                @if ($item->exists)
                    <p style="font-size: 13px; color: var(--slate-600); margin-top: 6px;">Public page: <a href="{{ route('menu.item.show', $item) }}" class="link-claret" target="_blank" rel="noopener">View item page</a></p>
                @endif
            </div>

            <div>
                <label class="field-label" for="description">Description</label>
                <textarea class="field-light" id="description" name="description" rows="3" placeholder="e.g. 28-day aged beef, hand-cut chips, peppercorn sauce">{{ old('description', $item->description) }}</textarea>
            </div>

            <div>
                <label class="field-label" for="price">Price (£) *</label>
                <input class="field-light" id="price" name="price" type="number" step="0.01" min="0" value="{{ old('price', $item->exists ? number_format($item->price / 100, 2, '.', '') : '') }}" required placeholder="e.g. 24.50">
            </div>

            <div>
                <label class="field-label" for="image">Item Image <span style="font-weight: 400; color: var(--slate-600);">(JPG/PNG, max 10MB)</span></label>
                <input class="field-light" id="image" name="image" type="file" accept="image/*">
                <p style="font-size: 13px; color: var(--slate-600); margin-top: 6px;">Shown next to this item on the public dining page and food order forms.</p>

                @if ($item->image_path)
                    <div style="display: flex; gap: 14px; align-items: center; margin-top: 10px; background: #fff; padding: 8px; border: 1px solid #E0D5B8; border-radius: 4px;">
                        <img src="{{ route('media.public', $item->image_path) }}" alt="{{ $item->name }}" style="width: 96px; height: 72px; object-fit: cover; border-radius: 4px;">
                        <div>
                            <p style="margin: 0 0 6px; font-size: 13px; color: var(--slate-600);">Current image</p>
                            <input type="hidden" name="remove_image" value="0">
                            <label style="display: flex; gap: 8px; align-items: center; cursor: pointer; font-size: 13px; color: #C62828;">
                                <input type="checkbox" name="remove_image" value="1" @checked(old('remove_image')) style="width: 16px; height: 16px;">
                                <span>Remove this image</span>
                            </label>
                        </div>
                    </div>
                @endif
            </div>

            <fieldset style="border: 1px solid #E0D5B8; border-radius: 4px; padding: 16px;">
                <legend class="field-label" style="padding: 0 6px;">Allergens</legend>
                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 8px 16px;">
                    @foreach ($allergens as $allergen)
                        <label style="display: flex; gap: 8px; align-items: center; cursor: pointer; font-size: 14px;">
                            <input type="checkbox" name="allergens[]" value="{{ $allergen }}" @checked(in_array($allergen, old('allergens', $item->allergenFlags->pluck('allergen')->all()), true)) style="width: 16px; height: 16px;">
                            <span>{{ ucfirst(str_replace('_', ' ', $allergen)) }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            <div style="display: grid; gap: 10px;">
                <div>
                    <input type="hidden" name="discount_exempt" value="0">
                    <label style="display: flex; gap: 10px; align-items: center; cursor: pointer;">
                        <input type="checkbox" name="discount_exempt" value="1" @checked(old('discount_exempt', $item->discount_exempt)) style="width: 18px; height: 18px;">
                        <span>Discount exempt (member and hall food discounts do not apply)</span>
                    </label>
                </div>
                <div>
                    <input type="hidden" name="active" value="0">
                    <label style="display: flex; gap: 10px; align-items: center; cursor: pointer;">
                        <input type="checkbox" name="active" value="1" @checked(old('active', $item->exists ? $item->active : true)) style="width: 18px; height: 18px;">
                        <span>Active item (visible on the public dining page)</span>
                    </label>
                </div>
            </div>

            <div style="display: flex; gap: 12px; margin-top: 10px;">
                <button type="submit" class="btn btn-navy">{{ $item->exists ? 'Update item' : 'Create item' }}</button>
                <a href="{{ route('admin.menu.index') }}" class="btn btn-line-dark">Cancel</a>
            </div>
        </form>
    </div>
@endif
@endsection
