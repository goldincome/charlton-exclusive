@extends('layouts.panel', ['title' => 'Add food to table'])

@section('content')
@php
    $table = $booking->bookingable;
    $grouped = $items->groupBy(fn ($item) => $item->category?->name ?? 'Menu');
    $foodIndex = 0;
@endphp

<header style="margin-bottom: 32px;">
    <a href="{{ route('account.bookings.show', $booking) }}" class="link-claret" style="font-size: 14px;">← Back to booking</a>
    <h1 style="font-size: 32px; margin: 12px 0 8px;">Add food to this table</h1>
    <p style="color: var(--slate-600);">
        Table {{ $table?->number ?? $booking->bookingable_id }}
        · {{ $booking->start_time->format('D j M Y, H:i') }}
        · {{ $booking->guests }} {{ Str::plural('guest', $booking->guests) }}
    </p>
</header>

@if ($errors->any())
    <div role="alert" style="background: #FEEBEE; color: #C62828; padding: 14px 18px; border-radius: 4px; margin-bottom: 24px; border-left: 4px solid #E53935;">
        <p style="margin: 0 0 8px;">Please check the highlighted fields and try again.</p>
        <ul style="margin: 0 0 0 18px;">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<form method="POST" action="{{ route('account.bookings.food.store', $booking) }}" style="display: grid; gap: 28px;">
    @csrf

    <div class="card-light">
        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 12px; align-items: baseline; margin-bottom: 16px;">
            <h2 style="font-size: 22px; margin: 0;">Choose items</h2>
            <span style="font-size: 14px; color: var(--slate-600);">You booked {{ $booking->guests }} {{ Str::plural('guest', $booking->guests) }} — choose as much as you like.</span>
        </div>

        @forelse ($grouped as $categoryName => $categoryItems)
            <div style="margin-bottom: 24px;">
                <h3 style="font-size: 14px; text-transform: uppercase; letter-spacing: .06em; color: var(--claret-700); margin: 0 0 10px;">{{ $categoryName }}</h3>
                <div style="display: grid; gap: 10px;">
                    @foreach ($categoryItems as $item)
                        <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 14px; align-items: center; padding: 14px; border: 1px solid #E0D5B8; border-radius: 4px; background: #fff;">
                            <div style="flex: 1 1 260px; display: flex; gap: 14px; align-items: flex-start;">
                                @if ($item->image_path)
                                    <img src="{{ route('media.public', $item->image_path) }}" alt="{{ $item->name }}" width="64" height="64" loading="lazy" style="width: 56px; height: 56px; object-fit: cover; border-radius: 4px; flex: 0 0 auto;">
                                @endif
                                <div>
                                    <strong style="display: block; margin-bottom: 4px;">{{ $item->name }}</strong>
                                    @if ($item->description)
                                        <p style="font-size: 14px; color: var(--slate-600); margin: 0 0 4px;">{{ $item->description }}</p>
                                    @endif
                                    <p style="font-size: 14px; color: var(--claret-700); font-weight: 600; margin: 0;">£{{ number_format($item->price / 100, 2) }}</p>
                                </div>
                            </div>

                            <div style="display: flex; gap: 10px; align-items: center;">
                                <label for="food_{{ $item->id }}" class="sr-only">Quantity for {{ $item->name }}</label>
                                <input class="field-light" id="food_{{ $item->id }}" name="items[{{ $foodIndex }}][qty]" type="number" min="0" max="50" step="1" value="{{ old('items.'.$foodIndex.'.qty', 0) }}" style="width: 80px; text-align: center;">
                                <input type="hidden" name="items[{{ $foodIndex }}][id]" value="{{ $item->id }}">
                            </div>
                        </div>
                        @php $foodIndex++; @endphp
                    @endforeach
                </div>
            </div>
        @empty
            <p style="color: var(--slate-600); margin: 0;">No menu items are available right now.</p>
        @endforelse

        @error('items')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div class="card-light">
        <h2 style="font-size: 22px; margin-bottom: 16px;">Dietary requirements</h2>
        <label class="field-label" for="dietary_notes">Allergies, intolerances or preferences</label>
        <textarea class="field-light" id="dietary_notes" name="dietary_notes" rows="4" placeholder="Let us know about any dietary requirements...">{{ old('dietary_notes') }}</textarea>
        @error('dietary_notes')<p class="error-text">{{ $message }}</p>@enderror
    </div>

    <div style="display: flex; flex-wrap: wrap; gap: 12px;">
        <button type="submit" class="btn btn-navy">Add items to this table</button>
        <a href="{{ route('account.bookings.show', $booking) }}" class="btn btn-line-dark">Cancel</a>
    </div>

    <p style="font-size: 13px; color: var(--slate-600); margin: 0;">Your selections are sent to the club as a request. You will not be charged again online; the club will confirm and invoice any additional items.</p>
</form>
@endsection
