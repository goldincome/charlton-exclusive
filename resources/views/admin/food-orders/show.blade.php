@extends('layouts.panel', ['title' => 'Food Order '.$order->reference])

@section('content')
@php
    $bookingable = $order->booking?->bookingable;
    $bookingLabel = $bookingable instanceof \App\Models\DiningTable
        ? 'Table '.$bookingable->number
        : ($bookingable?->name ?? 'Booking');
    $statusBadge = in_array($order->status, ['confirmed', 'fulfilled'], true) ? 'green' : ($order->status === 'requested' || $order->status === 'approved' ? 'gold' : 'neutral');
    $itemsSummary = $order->items->map(fn ($item) => $item->quantity.' × '.($item->menuItem?->name ?? 'Menu item'))->join(', ');
@endphp

<header style="margin-bottom: 32px;">
    <a href="{{ route('admin.food-orders.index') }}" class="link-claret" style="font-size: 14px;">← Back to food orders</a>
    @if ($order->booking)
        <span style="color: var(--slate-600); font-size: 14px;"> · </span>
        <a href="{{ route('admin.bookings.show', $order->booking) }}" class="link-claret" style="font-size: 14px;">View linked {{ $bookingable instanceof \App\Models\DiningTable ? 'table' : 'hall' }} booking →</a>
    @endif
    <h1 style="font-size: 32px; margin: 12px 0 8px;">{{ $itemsSummary !== '' ? Str::limit($itemsSummary, 120) : ucfirst($order->type).' food order' }}</h1>
    <p style="color: var(--slate-600);">Ref: {{ $order->reference }} · Member: <strong>{{ $order->user?->name }}</strong> ({{ $order->user?->email }})</p>
</header>

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 32px;">
    <div>
        <div class="card-light" style="margin-bottom: 24px;">
            <h2 style="font-size: 22px; margin-bottom: 16px;">Order items</h2>
            <div style="display: grid; gap: 12px;">
                @forelse ($order->items as $item)
                    <div style="display: flex; justify-content: space-between; gap: 16px; padding-bottom: 12px; border-bottom: 1px solid #E0D5B8;">
                        <div style="display: flex; gap: 12px; align-items: flex-start;">
                            @if ($item->menuItem?->image_path)
                                <img src="{{ route('media.public', $item->menuItem->image_path) }}" alt="{{ $item->menuItem->name }}" width="96" height="96" loading="lazy" style="width: 56px; height: 56px; object-fit: cover; border-radius: 4px; flex: 0 0 auto;">
                            @endif
                            <div>
                                <p style="font-weight: 600; margin: 0 0 4px;">
                                    {{ $item->quantity }} × {{ $item->menuItem?->name ?? 'Menu item' }}
                                    @if ($item->menuItem?->slug)
                                        <a href="{{ route('menu.item.show', $item->menuItem) }}" class="link-claret" style="font-size: 13px; font-weight: 400;" target="_blank" rel="noopener">View item page</a>
                                    @endif
                                </p>
                                <p style="font-size: 14px; color: var(--slate-600); margin: 0;">£{{ number_format($item->unit_price / 100, 2) }} each</p>
                            </div>
                        </div>
                        <p style="font-weight: 600; margin: 0;">£{{ number_format(($item->unit_price * $item->quantity) / 100, 2) }}</p>
                    </div>
                @empty
                    <p style="color: var(--slate-600); margin: 0;">No items on this order.</p>
                @endforelse
            </div>

            @if ($order->price_locked)
                <div style="margin-top: 20px; padding-top: 20px; border-top: 2px solid var(--claret-700);">
                    <div style="display: flex; justify-content: space-between; font-size: 20px;">
                        <strong>Total</strong>
                        <strong style="color: var(--claret-700);">£{{ number_format($order->price_locked / 100, 2) }}</strong>
                    </div>
                </div>
            @endif
        </div>

        @if ($order->dietary_notes)
            <div class="card-light" style="margin-bottom: 24px;">
                <h3 style="font-size: 18px; margin-bottom: 8px;">Dietary notes</h3>
                <p style="color: var(--slate-600); margin: 0;">{{ $order->dietary_notes }}</p>
            </div>
        @endif

        @if ($order->booking)
            <div class="card-light">
                <h2 style="font-size: 22px; margin-bottom: 16px;">Linked {{ $bookingable instanceof \App\Models\DiningTable ? 'table' : 'hall' }} booking</h2>
                <div style="display: grid; gap: 8px; font-size: 15px;">
                    <div style="display: flex; justify-content: space-between; gap: 12px;">
                        <span style="color: var(--slate-600);">Booking</span>
                        <a href="{{ route('admin.bookings.show', $order->booking) }}" class="link-claret" style="font-weight: 600;">{{ $bookingLabel }} · {{ $order->booking->reference }}</a>
                    </div>
                    <div style="display: flex; justify-content: space-between; gap: 12px;">
                        <span style="color: var(--slate-600);">When</span>
                        <span style="font-weight: 600;">{{ $order->booking->start_time->format('D j M Y, H:i') }} – {{ $order->booking->end_time->format('H:i') }}</span>
                    </div>
                    @if ($bookingable instanceof \App\Models\DiningTable && $bookingable->description)
                        <p style="color: var(--slate-600); margin: 6px 0 0;">{{ $bookingable->description }}</p>
                    @endif
                </div>
                <p style="margin: 16px 0 0;">
                    <a href="{{ route('admin.food-orders.index', ['booking_id' => $order->booking->id]) }}" class="btn btn-line-dark btn-sm">See all food orders for this booking</a>
                </p>
            </div>
        @endif
    </div>

    <aside>
        <div class="card-light">
            <h2 style="font-size: 22px; margin-bottom: 16px;">Details</h2>
            <dl style="display: grid; gap: 12px;">
                <div>
                    <dt style="font-size: 13px; color: var(--slate-600); margin-bottom: 4px;">Status</dt>
                    <dd style="margin: 0;"><span class="badge badge-{{ $statusBadge }}">{{ ucfirst($order->status) }}</span></dd>
                </div>
                <div>
                    <dt style="font-size: 13px; color: var(--slate-600); margin-bottom: 4px;">Requested for</dt>
                    <dd style="margin: 0; font-weight: 600;">{{ $order->requested_for->format('D j M Y, H:i') }}</dd>
                </div>
                <div>
                    <dt style="font-size: 13px; color: var(--slate-600); margin-bottom: 4px;">Order type</dt>
                    <dd style="margin: 0;">{{ ucfirst($order->type) }}</dd>
                </div>
                @if ($order->location)
                    <div>
                        <dt style="font-size: 13px; color: var(--slate-600); margin-bottom: 4px;">Location</dt>
                        <dd style="margin: 0;">{{ $order->location }}</dd>
                    </div>
                @endif
                @if ($order->contact_phone)
                    <div>
                        <dt style="font-size: 13px; color: var(--slate-600); margin-bottom: 4px;">Contact phone</dt>
                        <dd style="margin: 0;">{{ $order->contact_phone }}</dd>
                    </div>
                @endif
                @if ($order->user)
                    <div>
                        <dt style="font-size: 13px; color: var(--slate-600); margin-bottom: 4px;">Member</dt>
                        <dd style="margin: 0;">
                            <strong>{{ $order->user->name }}</strong><br>
                            <span style="font-size: 14px; color: var(--slate-600);">{{ $order->user->email }}</span><br>
                            <a href="{{ route('admin.members.show', $order->user) }}" class="link-claret" style="font-size: 14px;">View member profile →</a>
                        </dd>
                    </div>
                @endif
                @if ($order->approved_at)
                    <div>
                        <dt style="font-size: 13px; color: var(--slate-600); margin-bottom: 4px;">Approved at</dt>
                        <dd style="margin: 0;">{{ $order->approved_at->format('D j M Y, H:i') }}</dd>
                    </div>
                @endif
            </dl>
        </div>

        <div class="card-light" style="background: var(--navy-900); color: var(--ivory-100); margin-top: 20px;">
            <h2 style="font-size: 22px; margin-bottom: 16px;">Manage order</h2>

            @php
                $actions = match ($order->status) {
                    'requested' => ['approved', 'confirmed', 'rejected'],
                    'approved' => ['confirmed', 'rejected'],
                    'confirmed' => ['fulfilled', 'cancelled'],
                    default => [],
                };
                $actionLabels = [
                    'approved' => 'Approve order',
                    'confirmed' => 'Confirm order',
                    'fulfilled' => 'Mark as fulfilled',
                    'rejected' => 'Reject order',
                    'cancelled' => 'Cancel order',
                ];
            @endphp

            @forelse ($actions as $action)
                <form method="POST" action="{{ route('admin.food-orders.status', $order) }}" style="margin-bottom: 10px;" @if (in_array($action, ['rejected', 'cancelled'], true)) onsubmit="return confirm('{{ $actionLabels[$action] }}?');" @endif>
                    @csrf
                    <input type="hidden" name="status" value="{{ $action }}">
                    <button type="submit" class="btn {{ $action === 'approved' || $action === 'fulfilled' ? 'btn-gold' : 'btn-line' }}" style="width: 100%;">{{ $actionLabels[$action] }}</button>
                </form>
            @empty
                <p style="color: var(--mist-300); margin: 0;">No further actions are available for an order with status “{{ ucfirst($order->status) }}”.</p>
            @endforelse
        </div>
    </aside>
</div>
@endsection
