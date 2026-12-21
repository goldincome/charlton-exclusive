@extends('layouts.panel', ['title' => 'Menu Management'])

@section('content')
<header style="margin-bottom: 32px; display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
    <div>
        <h1 style="font-size: 32px; margin: 0 0 8px;">Dining & Bar Menu</h1>
        <p style="color: var(--slate-600); margin: 0;">Manage menu categories and items. Active items with prices appear on the public dining page.</p>
    </div>
    <div style="display: flex; gap: 10px; flex-wrap: wrap;">
        <a href="{{ route('dining') }}" class="btn btn-line-dark" target="_blank" rel="noopener">View public menu</a>
        <a href="{{ route('admin.menu.categories.create') }}" class="btn btn-line-dark">Add category</a>
        <a href="{{ route('admin.menu.items.create') }}" class="btn btn-navy">Add menu item</a>
    </div>
</header>

@if ($categories->isEmpty())
    <div class="card-light" style="text-align: center; padding: 40px 24px;">
        <p style="color: var(--slate-600); margin: 0 0 18px;">No menu categories yet. Create a category first, then add items to it.</p>
        <a href="{{ route('admin.menu.categories.create') }}" class="btn btn-navy">Create your first category</a>
    </div>
@else
    @foreach ($categories as $category)
        <section class="card-light" style="margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; border-bottom: 1px solid #E0D5B8; padding-bottom: 16px; margin-bottom: 16px;">
                <div>
                    <h2 style="font-size: 22px; margin: 0 0 6px;">{{ $category->name }}</h2>
                    <p style="margin: 0; font-size: 13px; color: var(--slate-600);">
                        Order: {{ $category->order }} &middot; {{ $category->items->count() }} {{ \Illuminate\Support\Str::plural('item', $category->items->count()) }}
                    </p>
                </div>
                <div style="display: flex; gap: 14px; align-items: center; flex-wrap: wrap;">
                    <span class="badge badge-{{ $category->active ? 'green' : 'gold' }}">{{ $category->active ? 'Active' : 'Inactive' }}</span>
                    <a href="{{ route('admin.menu.items.create', ['menu_category_id' => $category->id]) }}" class="link-claret">Add item</a>
                    <a href="{{ route('admin.menu.categories.edit', $category) }}" class="link-claret">Edit</a>
                    <form method="POST" action="{{ route('admin.menu.categories.destroy', $category) }}" onsubmit="return confirm('Delete this category? Items must be removed first.');" style="display: inline;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" style="background: none; border: none; cursor: pointer; font: inherit; color: #c5221f; padding: 0;">Delete</button>
                    </form>
                </div>
            </div>

            @if ($category->items->isEmpty())
                <p style="color: var(--slate-600); margin: 0;">No items in this category yet.</p>
            @else
                <div style="overflow-x: auto;">
                    <table style="width: 100%; border-collapse: collapse; text-align: left; font-size: 14px;">
                        <thead>
                            <tr style="border-bottom: 2px solid #E0D5B8; color: var(--slate-600);">
                                <th style="padding: 12px 10px;">Item</th>
                                <th style="padding: 12px 10px;">Price</th>
                                <th style="padding: 12px 10px;">Allergens</th>
                                <th style="padding: 12px 10px;">Status</th>
                                <th style="padding: 12px 10px; text-align: right;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($category->items as $item)
                                <tr style="border-bottom: 1px solid #E0D5B8;">
                                    <td style="padding: 14px 10px;">
                                        <div style="display: flex; gap: 12px; align-items: flex-start;">
                                            @if ($item->image_path)
                                                <img src="{{ route('media.public', $item->image_path) }}" alt="{{ $item->name }}" style="width: 64px; height: 48px; object-fit: cover; border-radius: 4px; flex: 0 0 auto;">
                                            @endif
                                            <div>
                                                <p style="margin: 0 0 4px; font-weight: 600;">{{ $item->name }}</p>
                                                @if ($item->description)
                                                    <p style="margin: 0; font-size: 13px; color: var(--slate-600); max-width: 420px;">{{ $item->description }}</p>
                                                @endif
                                            </div>
                                        </div>
                                    </td>
                                    <td style="padding: 14px 10px; white-space: nowrap; font-weight: 600;">&pound;{{ number_format($item->price / 100, 2) }}</td>
                                    <td style="padding: 14px 10px; font-size: 13px; color: var(--slate-600); max-width: 240px;">
                                        @if ($item->allergenFlags->isEmpty())
                                            <span style="color: var(--slate-500);">None listed</span>
                                        @else
                                            {{ $item->allergenFlags->pluck('allergen')->map(fn ($allergen) => ucfirst(str_replace('_', ' ', $allergen)))->join(', ') }}
                                        @endif
                                    </td>
                                    <td style="padding: 14px 10px; white-space: nowrap;">
                                        <span class="badge badge-{{ $item->active ? 'green' : 'gold' }}">{{ $item->active ? 'Active' : 'Inactive' }}</span>
                                        @if ($item->discount_exempt)
                                            <span class="badge badge-neutral" style="margin-left: 4px;">No discount</span>
                                        @endif
                                    </td>
                                    <td style="padding: 14px 10px; text-align: right; white-space: nowrap;">
                                        <a href="{{ route('admin.menu.items.edit', $item) }}" class="link-claret" style="margin-right: 12px;">Edit</a>
                                        <form method="POST" action="{{ route('admin.menu.items.destroy', $item) }}" onsubmit="return confirm('Delete this menu item?');" style="display: inline;">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" style="background: none; border: none; cursor: pointer; font: inherit; color: #c5221f; padding: 0;">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endforeach
@endif
@endsection
