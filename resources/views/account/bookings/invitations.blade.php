@extends('layouts.panel', ['title' => 'Manage Invitations & Food'])

@section('content')
<header style="margin-bottom: 32px; display: flex; justify-content: space-between; align-items: center;">
    <div>
        <a href="{{ route('account.bookings.show', $booking) }}" class="link-claret" style="font-size: 14px;">← Back to booking</a>
        <h1 style="font-size: 32px; margin: 12px 0 8px;">Invitations & Food for {{ $booking->bookingable?->name ?? 'Booking' }}</h1>
        <p style="color: var(--slate-600);">Ref: {{ $booking->reference }} | Capacity: {{ $maxCapacity }} guests | Active Invites: {{ $activeCount }}</p>
    </div>
    <div>
        <a href="{{ route('account.bookings.show', $booking) }}" class="btn btn-line">View booking details</a>
    </div>
</header>

@if (session('status'))
    <div style="background: #e6f4ea; border: 1px solid #ceead6; padding: 16px; border-radius: 8px; margin-bottom: 24px; color: #137333;">
        {{ session('status') }}
    </div>
@endif

@if (session('error'))
    <div style="background: #fce8e6; border: 1px solid #fad2cf; padding: 16px; border-radius: 8px; margin-bottom: 24px; color: #c5221f;">
        {{ session('error') }}
    </div>
@endif

<div style="display: grid; grid-template-columns: 2fr 1fr; gap: 32px; margin-bottom: 32px;">
    <div>
        <div class="card-light" style="margin-bottom: 24px;">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                <h2 style="font-size: 22px; margin: 0;">Invitees</h2>
                <span style="font-size: 14px; color: var(--slate-600);">{{ $activeCount }} / {{ $maxCapacity }} quota used</span>
            </div>

            @if ($booking->invitations->isEmpty())
                <p style="color: var(--slate-600); padding: 20px 0; text-align: center;">No invitations sent yet.</p>
            @else
                <div style="display: grid; gap: 16px;">
                    @foreach ($booking->invitations as $invitation)
                        <div style="border: 1px solid #E0D5B8; border-radius: 8px; padding: 16px; background: #fff;">
                            <div style="display: flex; justify-content: space-between; align-items: flex-start; margin-bottom: 12px;">
                                <div>
                                    <h3 style="font-size: 18px; margin: 0 0 4px;">{{ $invitation->invitee_name }}</h3>
                                    <p style="font-size: 14px; color: var(--slate-600); margin: 0;">
                                        {{ $invitation->invitee_email ?: $invitation->invitee_phone }}
                                        <span class="badge" style="margin-left: 8px; background: #f1f3f4; text-transform: uppercase; font-size: 11px;">{{ $invitation->channel }}</span>
                                    </p>
                                </div>
                                <div style="text-align: right;">
                                    <span class="badge badge-{{ $invitation->status === 'accepted' ? 'green' : ($invitation->status === 'suspended' ? 'gold' : 'blue') }}">
                                        {{ ucfirst($invitation->status) }}
                                    </span>
                                    <p style="font-size: 12px; color: var(--slate-600); margin-top: 4px;">Code: <strong>{{ $invitation->code }}</strong></p>
                                </div>
                            </div>

                            @if ($invitation->foodItems->isNotEmpty())
                                <div style="background: #faf8f5; padding: 12px; border-radius: 6px; margin-top: 12px;">
                                    <h4 style="font-size: 14px; margin: 0 0 8px; font-weight: 600;">Invitee Food Selection:</h4>
                                    <ul style="margin: 0; padding-left: 20px; font-size: 14px; color: var(--slate-700);">
                                        @foreach ($invitation->foodItems as $foodItem)
                                            <li>
                                                {{ $foodItem->menuItem?->name }} (Qty: {{ $foodItem->quantity }}) — £{{ number_format(($foodItem->quantity * $foodItem->unit_price) / 100, 2) }}
                                                @if ($foodItem->invoice_id)
                                                    <span style="font-size: 12px; color: green; margin-left: 6px;">[Billed]</span>
                                                @else
                                                    <span style="font-size: 12px; color: #b00; margin-left: 6px;">[Unbilled]</span>
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <div style="display: flex; gap: 12px; margin-top: 16px; align-items: center; justify-content: flex-end;">
                                <a href="{{ route('public.invitations.show', $invitation->token) }}" target="_blank" class="btn btn-line" style="font-size: 13px; padding: 6px 12px;">View link</a>

                                @if ($invitation->status !== 'suspended')
                                    <form method="POST" action="{{ route('account.bookings.invitations.suspend', [$booking, $invitation]) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-line" style="font-size: 13px; padding: 6px 12px; color: #c5221f; border-color: #c5221f;">Suspend</button>
                                    </form>
                                @endif

                                <form method="POST" action="{{ route('account.bookings.invitations.destroy', [$booking, $invitation]) }}" onsubmit="return confirm('Delete this invitation? This will free up your quota to invite someone else.');">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-line" style="font-size: 13px; padding: 6px 12px; background: #c5221f; color: #fff; border-color: #c5221f;">Delete</button>
                                </form>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    <aside>
        <div class="card-light" style="margin-bottom: 24px;">
            <h2 style="font-size: 20px; margin-bottom: 16px;">Send Invitation</h2>

            @if ($canSend)
                <form method="POST" action="{{ route('account.bookings.invitations.store', $booking) }}">
                    @csrf
                    <div style="margin-bottom: 14px;">
                        <label class="field-label" for="invitee_name">Invitee Name *</label>
                        <input class="field-dark" type="text" id="invitee_name" name="invitee_name" required value="{{ old('invitee_name') }}">
                    </div>
                    <div style="margin-bottom: 14px;">
                        <label class="field-label" for="invitee_email">Email Address</label>
                        <input class="field-dark" type="email" id="invitee_email" name="invitee_email" value="{{ old('invitee_email') }}">
                    </div>
                    <div style="margin-bottom: 14px;">
                        <label class="field-label" for="invitee_phone">Phone Number (WhatsApp / SMS)</label>
                        <input class="field-dark" type="text" id="invitee_phone" name="invitee_phone" value="{{ old('invitee_phone') }}">
                    </div>
                    <div style="margin-bottom: 16px;">
                        <label class="field-label" for="channel">Channel *</label>
                        <select class="field-dark" id="channel" name="channel" required>
                            <option value="email">Email</option>
                            <option value="whatsapp">WhatsApp (+ charge)</option>
                            <option value="sms">SMS (+ charge)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-gold" style="width: 100%;">Send invitation</button>
                </form>
            @else
                <div style="background: #fef7e0; border: 1px solid #fef1c7; padding: 16px; border-radius: 8px; color: #b06000;">
                    <p style="margin: 0; font-size: 14px;">Cannot send more invitations either because the maximum capacity quota has been reached or the booking time has elapsed.</p>
                </div>
            @endif
        </div>

        <div class="card-light" style="background: var(--navy-900); color: var(--ivory-100);">
            <h2 style="font-size: 20px; margin-bottom: 12px;">Invitee Food & Invoicing</h2>
            <p style="color: var(--mist-300); font-size: 14px; margin-bottom: 16px;">
                Cumulative unbilled food & drink chosen by your invitees:
            </p>
            <p style="font-size: 28px; font-family: var(--font-display); color: var(--gold-400); margin: 0 0 16px;">
                £{{ number_format($unbilledFoodTotal / 100, 2) }}
            </p>

            @if ($unbilledFoodTotal > 0)
                <form method="POST" action="{{ route('account.bookings.food-invoice.store', $booking) }}">
                    @csrf
                    <button type="submit" class="btn btn-gold" style="width: 100%;">Pay / Generate Invoice</button>
                </form>
            @else
                <p style="font-size: 13px; color: var(--mist-300); margin: 0;">All invitee food orders are currently invoiced and settled.</p>
            @endif
        </div>
    </aside>
</div>
@endsection
