@extends('layouts.public', ['title' => 'Event Invitation'])

@section('content')
<div class="container" style="max-width: 700px; margin: 60px auto; padding: 0 20px;">
    <div class="card-light" style="padding: 40px; background: #fff; border-radius: 12px; box-shadow: 0 10px 30px rgba(0,0,0,0.08);">
        <header style="text-align: center; margin-bottom: 32px;">
            <p style="text-transform: uppercase; letter-spacing: 2px; font-size: 12px; color: var(--claret-700); margin-bottom: 8px;">Charlton Exclusive Club Invitation</p>
            <h1 style="font-size: 32px; margin: 0 0 8px;">You're Invited!</h1>
            <p style="color: var(--slate-600); font-size: 16px;">Hosted by <strong>{{ $booking->user?->name ?? 'Member' }}</strong> for <strong>{{ $booking->bookingable?->name ?? 'Event / Hall' }}</strong></p>
        </header>

        @if (session('status'))
            <div style="background: #e6f4ea; border: 1px solid #ceead6; padding: 16px; border-radius: 8px; margin-bottom: 24px; color: #137333; text-align: center;">
                {{ session('status') }}
            </div>
        @endif

        @if ($errors->any())
            <div style="background: #fce8e6; border: 1px solid #fad2cf; padding: 16px; border-radius: 8px; margin-bottom: 24px; color: #c5221f;">
                <ul style="margin: 0; padding-left: 20px;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if ($timeExpired)
            <div style="background: #fce8e6; border: 1px solid #fad2cf; padding: 24px; border-radius: 8px; text-align: center; color: #c5221f; margin-bottom: 24px;">
                <h2 style="font-size: 20px; margin-bottom: 8px;">Time has elapsed</h2>
                <p style="margin: 0;">This booking date and time has already passed. Invitations can no longer be accepted.</p>
            </div>
        @else
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px; margin-bottom: 32px; background: #faf8f5; padding: 20px; border-radius: 8px;">
                <div>
                    <p style="font-size: 13px; color: var(--slate-600); margin-bottom: 4px;">Start Time</p>
                    <p style="font-weight: 600; margin: 0;">{{ $booking->start_time->format('D j M Y, H:i') }}</p>
                </div>
                <div>
                    <p style="font-size: 13px; color: var(--slate-600); margin-bottom: 4px;">End Time</p>
                    <p style="font-weight: 600; margin: 0;">{{ $booking->end_time->format('D j M Y, H:i') }}</p>
                </div>
            </div>

            @if ($invitation->status === 'accepted')
                <div style="background: #e6f4ea; border: 1px solid #ceead6; padding: 24px; border-radius: 8px; text-align: center; color: #137333; margin-bottom: 24px;">
                    <h2 style="font-size: 22px; margin-bottom: 8px;">Attendance Confirmed!</h2>
                    <p style="font-size: 16px; margin-bottom: 12px;">Your access code is: <strong style="font-size: 20px; background: #fff; padding: 4px 12px; border: 1px dashed #137333; border-radius: 4px;">{{ $invitation->code }}</strong></p>
                    <p style="font-size: 14px; margin: 0;">Please present this access code or QR code upon arrival at Charlton Exclusive Club.</p>
                </div>
            @elseif ($invitation->status === 'suspended')
                <div style="background: #fef7e0; border: 1px solid #fef1c7; padding: 24px; border-radius: 8px; text-align: center; color: #b06000; margin-bottom: 24px;">
                    <h2 style="font-size: 20px; margin-bottom: 8px;">Invitation Suspended</h2>
                    <p style="margin: 0;">This invitation has been suspended by the host.</p>
                </div>
            @else
                <form method="POST" action="{{ route('public.invitations.accept', $invitation->token) }}">
                    @csrf
                    <h3 style="font-size: 18px; margin-bottom: 16px; border-bottom: 1px solid #E0D5B8; padding-bottom: 8px;">Select Food & Drink (Optional)</h3>
                    <p style="font-size: 14px; color: var(--slate-600); margin-bottom: 20px;">Choose any items you would like to order from our menu for this event:</p>

                    <div style="display: grid; gap: 12px; margin-bottom: 24px;">
                        @foreach ($menuItems as $index => $item)
                            <div style="display: flex; justify-content: space-between; align-items: center; padding: 12px; border: 1px solid #E0D5B8; border-radius: 6px; background: #fff;">
                                <div style="display: flex; gap: 12px; align-items: center;">
                                    @if ($item->image_path)
                                        <img src="{{ route('media.public', $item->image_path) }}" alt="{{ $item->name }}" style="width: 56px; height: 56px; object-fit: cover; border-radius: 4px;">
                                    @endif
                                    <div>
                                        <h4 style="font-size: 16px; margin: 0 0 4px;">{{ $item->name }}</h4>
                                        <p style="font-size: 13px; color: var(--slate-600); margin: 0;">£{{ number_format($item->price / 100, 2) }}</p>
                                    </div>
                                </div>
                                <div style="display: flex; align-items: center; gap: 8px;">
                                    <input type="hidden" name="food_items[{{ $index }}][menu_item_id]" value="{{ $item->id }}">
                                    <label style="font-size: 13px; color: var(--slate-600);">Qty:</label>
                                    <input type="number" name="food_items[{{ $index }}][quantity]" value="0" min="0" max="10" style="width: 70px; padding: 6px; border: 1px solid #E0D5B8; border-radius: 4px; text-align: center;">
                                </div>
                            </div>
                        @endforeach
                    </div>

                    <button type="submit" class="btn btn-gold" style="width: 100%; padding: 14px; font-size: 16px;">Confirm Attendance & Submit Food Choices</button>
                </form>
            @endif
        @endif
    </div>
</div>
@endsection
