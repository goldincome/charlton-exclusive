@extends('layouts.public', [
    'title' => 'Menu | Charlton Exclusive Club',
    'description' => 'Browse the Charlton Exclusive Club menu by category. Select a dish or drink to choose a table, date and time and add it to your cart.',
])

@php
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'Menu',
        'name' => 'Charlton Exclusive Club Menu',
        'url' => route('menu.index'),
        'hasMenu' => collect($categories)->map(fn ($category) => [
            '@type' => 'MenuSection',
            'name' => $category->name,
            'hasMenuItem' => $category->items->map(fn ($item) => [
                '@type' => 'MenuItem',
                'name' => $item->name,
                'description' => $item->description,
                'url' => route('menu.item.show', $item),
            ])->values()->all(),
        ])->values()->all(),
    ];
@endphp

@section('content')
<section style="padding-block: clamp(24px, 4vw, 48px);">
    <div class="container-x">
        <nav aria-label="Breadcrumb" style="font-size: 14px; color: var(--mist-300); margin-bottom: 20px;">
            <a href="{{ route('home') }}">Home</a> <span aria-hidden="true">/</span>
            <a href="{{ route('dining') }}">Dining</a> <span aria-hidden="true">/</span>
            <span aria-current="page" style="color: var(--ivory-100);">Menu</span>
        </nav>

        <p class="eyebrow" style="color: var(--gold-500);">Our menu</p>
        <h1 style="font-size: clamp(38px, 5vw, 60px); margin: 18px 0 22px; max-width: 760px;" class="text-balance">
            Choose a dish, <em style="color: var(--champagne-200);">pick your table</em>.
        </h1>
        <p style="font-size: 19px; color: var(--mist-300); max-width: 640px; margin-bottom: 12px;">
            Select any item to choose a quantity, date, time and dining table, then add it to your cart. Times that are already booked for a table are blocked automatically.
        </p>
        <p style="font-size: 15px; color: var(--mist-300); margin-bottom: 40px;">
            Prices include VAT at 20%. <a href="{{ route('dining') }}" class="link-gold">Browse dining tables</a>
        </p>

        @forelse ($categories as $category)
            <div style="margin-bottom: 56px;">
                <h2 id="{{ \Illuminate\Support\Str::slug($category->name) }}" style="font-size: 32px; margin-bottom: 24px; padding-bottom: 16px; border-bottom: 2px solid var(--claret-700); color: var(--ivory-100);">
                    {{ $category->name }}
                </h2>

                <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px;">
                    @foreach ($category->items as $item)
                        <a href="{{ route('menu.item.show', $item) }}" class="card-dark" style="display: flex; flex-direction: column; justify-content: space-between; text-decoration: none; color: inherit;">
                            <div>
                                @if ($item->image_path)
                                    <img src="{{ route('media.public', $item->image_path) }}" alt="{{ $item->name }}" width="640" height="360" loading="lazy" style="width: 100%; height: 170px; object-fit: cover; border-radius: 4px; margin-bottom: 18px;">
                                @endif
                                <h3 style="font-size: 20px; color: var(--champagne-200); margin-bottom: 8px;">{{ $item->name }}</h3>
                                @if ($item->description)
                                    <p style="font-size: 14px; color: var(--mist-300); margin-bottom: 10px;">{{ $item->description }}</p>
                                @endif
                                @if ($item->allergenFlags->isNotEmpty())
                                    <p style="font-size: 13px; color: var(--mist-300);">
                                        Contains: {{ $item->allergenFlags->pluck('allergen')->map(fn ($a) => ucfirst(str_replace('_', ' ', $a)))->join(', ') }}
                                    </p>
                                @endif
                            </div>
                            <div style="display: flex; justify-content: space-between; align-items: center; gap: 12px; margin-top: 16px;">
                                <span style="font-size: 22px; font-weight: 600; color: var(--champagne-200);">£{{ number_format($item->price / 100, 2) }}</span>
                                <span class="btn btn-gold btn-sm">View &amp; add to cart</span>
                            </div>
                        </a>
                    @endforeach
                </div>
            </div>
        @empty
            <div class="card-light">
                <p>Our menu is being prepared for publication. <a href="{{ route('contact') }}" class="link-claret">Ask about current offerings.</a></p>
            </div>
        @endforelse

        @if ($allergens)
            <div style="margin-top: 48px; padding-top: 32px; border-top: 1px solid rgba(201,169,97,.3);">
                <h3 style="font-size: 18px; margin-bottom: 12px; color: var(--ivory-100);">Allergen information</h3>
                <p style="font-size: 14px; color: var(--mist-300); margin-bottom: 12px;">
                    We identify the 14 major allergens recognised in UK food law. If you have a food allergy or intolerance, please speak to a member of staff before ordering.
                </p>
                <ul style="display: flex; flex-wrap: wrap; gap: 8px 16px; font-size: 13px; color: var(--mist-300); margin: 0; padding: 0; list-style: none;">
                    @foreach ($allergens as $allergen)
                        <li>· {{ ucfirst(str_replace('_', ' ', $allergen)) }}</li>
                    @endforeach
                </ul>
            </div>
        @endif
    </div>
</section>
@endsection
