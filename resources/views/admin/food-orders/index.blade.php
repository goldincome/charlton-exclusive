@extends('layouts.panel', ['title' => 'Food Orders'])

@section('content')
<header style="margin-bottom: 32px;">
    <div style="display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 16px;">
        <div>
            <h1 style="font-size: 32px; margin: 0 0 8px;">Food Orders</h1>
            <p style="color: var(--slate-600); margin: 0;">Review and manage food orders placed for dining tables, halls and events.</p>
        </div>
        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
            <a href="{{ route('admin.food-orders.index') }}" class="btn {{ !request('status') && !request('booking_id') ? 'btn-navy' : 'btn-line-dark' }} btn-sm">All</a>
            @foreach ($statuses as $st)
                <a href="{{ route('admin.food-orders.index', array_filter(['status' => $st, 'booking_id' => request('booking_id')])) }}" class="btn {{ request('status') === $st ? 'btn-navy' : 'btn-line-dark' }} btn-sm">
                    {{ ucfirst($st) }} ({{ $counts[$st] ?? 0 }})
                </a>
            @endforeach
        </div>
    </div>

    @if ($linkedBooking)
        <div style="margin-top: 16px; background: #E8F5E9; color: #1B5E20; padding: 14px 18px; border-radius: 4px; border-left: 4px solid #43A047;">
            Showing food orders linked to booking
            <a href="{{ route('admin.bookings.show', $linkedBooking) }}" class="link-claret" style="font-weight: 600;">{{ $linkedBooking->reference }}</a>
            · {{ $linkedBooking->start_time->format('D j M Y, H:i') }}
            <a href="{{ route('admin.food-orders.index') }}" class="link-claret" style="margin-left: 12px;">Show all food orders</a>
        </div>
    @endif
</header>

<div style="display: grid; gap: 16px;">
    @forelse ($orders as $order)
        <div class="card-light">
            <div style="display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; align-items: flex-start;">
                <div style="flex: 1; min-width: 260px;">
                    <p class="eyebrow" style="font-size: 12px; color: var(--claret-700);">
                        {{ $order->requested_for->format('D j M Y, H:i') }} — Ref: {{ $order->reference }}
                    </p>
                    <h3 style="font-size: 22px; margin: 6px 0 4px;">
                        <a href="{{ route('admin.food-orders.show', $order) }}" style="text-decoration: none; color: inherit;">
                            {{ ucfirst($order->type) }} food order
                        </a>
                    </h3>
                    <p style="color: var(--slate-600); font-size: 15px; margin: 0 0 6px;">
                        Member: <strong>{{ $order->user?->name }}</strong> ({{ $order->user?->email }})
                        @if ($order->location)
                            · {{ $order->location }}
                        @endif
                        · {{ $order->items->count() }} {{ Str::plural('item', $order->items->count()) }}
                        @if ($order->price_locked)
                            · £{{ number_format($order->price_locked / 100, 2) }}
                        @endif
                    </p>

                    @if ($order->booking)
                        @php $bookingable = $order->booking->bookingable; @endphp
                        <p style="font-size: 14px; margin: 0;">
                            Linked booking:
                            <a href="{{ route('admin.bookings.show', $order->booking) }}" class="link-claret" style="font-weight: 600;">
                                {{ $order->booking->reference }}
                                @if ($bookingable instanceof \App\Models\DiningTable)
                                    · Table {{ $bookingable->number }}
                                @elseif ($bookingable?->name)
                                    · {{ $bookingable->name }}
                                @endif
                            </a>
                            <span style="color: var(--slate-600);">({{ $order->booking->start_time->format('D j M Y, H:i') }})</span>
                        </p>
                    @else
                        <p style="font-size: 14px; color: var(--slate-600); margin: 0;">No linked booking</p>
                    @endif

                    @if ($order->items->isNotEmpty())
                        <p style="font-size: 13px; color: var(--slate-600); margin: 8px 0 0;">
                            {{ $order->items->map(fn ($item) => $item->quantity.' × '.($item->menuItem?->name ?? 'Menu item'))->join(', ') }}
                        </p>
                    @endif
                </div>
                <div style="text-align: right;">
                    <span class="badge badge-{{ in_array($order->status, ['confirmed', 'fulfilled'], true) ? 'green' : ($order->status === 'requested' ? 'gold' : ($order->status === 'approved' ? 'gold' : 'neutral')) }}">
                        {{ ucfirst($order->status) }}
                    </span>
                </div>
            </div>

            <div style="display: flex; flex-wrap: wrap; gap: 10px; margin-top: 16px; padding-top: 16px; border-top: 1px solid #E0D5B8; align-items: center;">
                <a href="{{ route('admin.food-orders.show', $order) }}" class="btn btn-navy btn-sm">View &amp; manage</a>
                @if ($order->booking)
                    <a href="{{ route('admin.bookings.show', $order->booking) }}" class="btn btn-line-dark btn-sm">View booking</a>
                @endif
            </div>
        </div>
    @empty
        <div class="card-light">
            <p style="margin: 0; color: var(--slate-600);">No food orders found.</p>
        </div>
    @endforelse
</div>

@if ($orders->hasPages())
    <div style="margin-top: 32px;">{{ $orders->links() }}</div>
@endif
@endsection
