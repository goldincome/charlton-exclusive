@extends('layouts.public')

@section('content')
<section style="padding-block: clamp(48px, 6vw, 80px);">
    <div class="container-x">
        <nav aria-label="Breadcrumb" style="font-size: 14px; color: var(--mist-300); margin-bottom: 20px;">
            <a href="{{ route('home') }}">Home</a> <span aria-hidden="true">/</span>
            <a href="{{ route('dining') }}">Dining</a> <span aria-hidden="true">/</span>
            <span aria-current="page" style="color: var(--ivory-100);">Book a table</span>
        </nav>

        <div style="display: flex; flex-wrap: wrap; gap: 48px; align-items: flex-start;">
            <div style="flex: 1 1 460px;">
                @if ($table->heroImage())
                    <img src="{{ route('media.public', $table->heroImage()->path) }}" alt="{{ $table->heroImage()->alt_text ?: 'Table '.$table->number }}" width="960" height="540" style="width: 100%; height: clamp(200px, 30vw, 300px); object-fit: cover; border-radius: 4px; margin-bottom: 24px;">
                @endif

                <p class="eyebrow" style="color: var(--gold-500);">Table booking</p>
                <h1 style="font-size: clamp(34px, 4.4vw, 52px); margin: 14px 0 20px;">Table {{ $table->number }}</h1>
                @if ($table->description)
                    <p style="font-size: 17px; color: var(--mist-300); margin-bottom: 14px;">{{ $table->description }}</p>
                @endif
                <p style="font-size: 17px; color: var(--mist-300); margin-bottom: 28px;">
                    Choose your date and time, then add food and drink if you like. Add as many tables as you need to your cart.
                </p>

                <div class="card-dark" style="margin-bottom: 28px;">
                    <dl style="display: grid; gap: 10px; font-size: 15px; margin: 0;">
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(201,169,97,.25); padding-bottom: 8px;">
                            <dt style="color: var(--mist-300);">Capacity</dt>
                            <dd style="margin: 0;">{{ $table->capacity }} guests</dd>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(201,169,97,.25); padding-bottom: 8px;">
                            <dt style="color: var(--mist-300);">Category</dt>
                            <dd style="margin: 0;">{{ $table->category->name ?? 'Standard' }}</dd>
                        </div>
                        <div style="display: flex; justify-content: space-between; border-bottom: 1px solid rgba(201,169,97,.25); padding-bottom: 8px;">
                            <dt style="color: var(--mist-300);">Table price</dt>
                            <dd style="margin: 0;">£{{ number_format($tablePrice / 100, 2) }}</dd>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <dt style="color: var(--mist-300);">Location</dt>
                            <dd style="margin: 0;">{{ $table->section ?: 'Main dining room' }}</dd>
                        </div>
                    </dl>
                </div>

                <p style="font-size: 15px; color: var(--mist-300);">
                    Member discounts are applied at checkout. Food orders are sent to the kitchen and confirmed by the club.
                </p>
            </div>

            <aside style="flex: 1 1 460px;">
                <div class="card-dark">
                    <h2 style="font-size: 26px; margin-bottom: 20px;">Book this table</h2>

                    @if ($errors->any())
                        <div role="alert" style="border: 1px solid #F0A7B2; background: rgba(158,43,60,.16); color: #F0A7B2; padding: 14px 16px; border-radius: 4px; margin-bottom: 20px;">
                            <p style="margin: 0 0 8px;">Please check the highlighted fields and try again.</p>
                            <ul style="margin: 0 0 0 18px; font-size: 14px;">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @guest
                        <div role="alert" style="border: 1px solid #C9A961; background: rgba(201,169,97,.12); color: var(--champagne-200); padding: 14px 16px; border-radius: 4px; margin-bottom: 20px;">
                            <p style="margin: 0 0 8px;"><strong>Booking as a guest</strong></p>
                            <p style="margin: 0;">Add the table and food to your cart now. You will be asked to sign in or register when you go to checkout.</p>
                        </div>
                    @endguest

                    <form method="POST" action="{{ route('cart.add.table', $table) }}" style="display: grid; gap: 18px;" id="table-booking-form">
                        @csrf

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                            <div>
                                <label class="field-label" for="date">Date</label>
                                <input class="field-dark" id="date" name="date" type="date" value="{{ old('date') }}" required>
                                @error('date')<p class="error-text">{{ $message }}</p>@enderror
                            </div>

                            <div>
                                <label class="field-label" for="time">Time</label>
                                <select class="field-dark" id="time" name="time" required>
                                    <option value="">Select a time</option>
                                    @if (old('time'))
                                        <option value="{{ old('time') }}" selected>{{ \Illuminate\Support\Carbon::createFromFormat('H:i', old('time'))->format('g:i A') }}</option>
                                    @endif
                                </select>
                                <p id="time-status" role="status" style="display: none; font-size: 13px; color: var(--mist-300); margin-top: 6px;"></p>
                                @error('time')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                        </div>

                        <div>
                            <label class="field-label" for="guests">Number of guests</label>
                            <input class="field-dark" id="guests" name="guests" type="number" min="1" max="{{ $table->capacity }}" value="{{ old('guests', 1) }}" required>
                            <p style="font-size: 13px; color: var(--mist-300); margin-top: 6px;">This table seats up to {{ $table->capacity }} guests.</p>
                            @error('guests')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        @if ($menuCategories->isNotEmpty())
                            <div>
                                <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 12px; margin-bottom: 10px;">
                                    <span class="field-label" style="margin: 0;">Food &amp; drink <span style="font-weight: 400; color: var(--mist-300);">(optional)</span></span>
                                    <span style="font-size: 13px; color: var(--mist-300);">One food dish, and as many drinks as you like.</span>
                                </div>

                                <div style="max-height: 340px; overflow-y: auto; display: grid; gap: 18px; padding-right: 6px;">
                                    @foreach ($menuCategories as $category)
                                        <div>
                                            <h4 style="font-size: 14px; text-transform: uppercase; letter-spacing: .06em; color: var(--gold-500); margin: 0 0 8px;">
                                                {{ $category->name }}
                                                @if ($category->isFood())
                                                    <span style="font-weight: 400; text-transform: none; letter-spacing: 0; color: var(--mist-300);">(optional — choose one dish)</span>
                                                @elseif ($category->isDrinks())
                                                    <span style="font-weight: 400; text-transform: none; letter-spacing: 0; color: var(--mist-300);">(add as many as you like)</span>
                                                @endif
                                            </h4>
                                            @if ($category->isFood())
                                                <div style="display: grid; gap: 8px;">
                                                    @foreach ($category->items as $item)
                                                        <div style="display: flex; gap: 10px; align-items: center; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid rgba(201,169,97,.18);">
                                                            <div style="display: flex; gap: 10px; align-items: center; min-width: 0;">
                                                                @if ($item->image_path)
                                                                    <img src="{{ route('media.public', $item->image_path) }}" alt="{{ $item->name }}" width="48" height="48" loading="lazy" style="width: 44px; height: 44px; object-fit: cover; border-radius: 4px; flex: 0 0 auto;">
                                                                @endif
                                                                <div style="min-width: 0;">
                                                                    <p style="margin: 0; font-size: 14px; font-weight: 600; color: var(--ivory-100);">{{ $item->name }}</p>
                                                                    <p style="margin: 0; font-size: 13px; color: var(--mist-300);">£{{ number_format($item->price / 100, 2) }}</p>
                                                                </div>
                                                            </div>
                                                            <span style="display: flex; gap: 6px; align-items: center;">
                                                                <input class="food-choice" id="food_item_{{ $item->id }}" name="food_item_id" type="radio" value="{{ $item->id }}" data-price="{{ (int) $item->price }}" @checked(old('food_item_id') == $item->id) style="width: 18px; height: 18px; accent-color: var(--gold-500);">
                                                                <label for="food_item_{{ $item->id }}" class="sr-only">Choose {{ $item->name }} as your one food item</label>
                                                                <span style="font-size: 13px; color: var(--mist-300);">× 1</span>
                                                            </span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @else
                                                <div style="display: grid; gap: 8px;">
                                                    @foreach ($category->items as $item)
                                                        <div style="display: flex; gap: 10px; align-items: center; justify-content: space-between; padding: 8px 0; border-bottom: 1px solid rgba(201,169,97,.18);">
                                                            <div style="display: flex; gap: 10px; align-items: center; min-width: 0;">
                                                                @if ($item->image_path)
                                                                    <img src="{{ route('media.public', $item->image_path) }}" alt="{{ $item->name }}" width="48" height="48" loading="lazy" style="width: 44px; height: 44px; object-fit: cover; border-radius: 4px; flex: 0 0 auto;">
                                                                @endif
                                                                <div style="min-width: 0;">
                                                                    <p style="margin: 0; font-size: 14px; font-weight: 600; color: var(--ivory-100);">{{ $item->name }}</p>
                                                                    <p style="margin: 0; font-size: 13px; color: var(--mist-300);">£{{ number_format($item->price / 100, 2) }}</p>
                                                                </div>
                                                            </div>
                                                            <label for="menu_{{ $item->id }}" class="sr-only">Quantity for {{ $item->name }}</label>
                                                            <input class="field-dark drink-quantity" id="menu_{{ $item->id }}" name="menu[{{ $item->id }}]" type="number" min="0" max="50" step="1" value="{{ old('menu.'.$item->id, 0) }}" data-price="{{ (int) $item->price }}" style="width: 74px; text-align: center;">
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                                @error('food_item_id')<p class="error-text">{{ $message }}</p>@enderror
                                @error('menu')<p class="error-text">{{ $message }}</p>@enderror
                            </div>
                        @endif

                        <div>
                            <label class="field-label" for="notes">Notes <span style="font-weight: 400; color: var(--mist-300);">(optional)</span></label>
                            <textarea class="field-dark" id="notes" name="notes" rows="2" placeholder="Allergies, accessibility or special requests...">{{ old('notes') }}</textarea>
                            @error('notes')<p class="error-text">{{ $message }}</p>@enderror
                        </div>

                        <div style="border-top: 1px solid rgba(201,169,97,.3); padding-top: 14px; display: flex; justify-content: space-between; align-items: baseline; gap: 12px;">
                            <span style="font-size: 14px; color: var(--mist-300);">Estimated total</span>
                            <strong id="cart-estimate" style="font-size: 22px; color: var(--champagne-200);">£{{ number_format($tablePrice / 100, 2) }}</strong>
                        </div>

                        <button type="submit" class="btn btn-gold" style="width: 100%;">Add to cart &amp; pay online</button>

                        <p style="font-size: 13px; color: var(--mist-300); margin: 0;">You can add more tables and food, then pay securely by Stripe at checkout.</p>
                    </form>
                </div>
            </aside>
        </div>
    </div>
</section>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const dateInput = document.getElementById('date');
    const timeSelect = document.getElementById('time');
    const timeStatus = document.getElementById('time-status');
    const timesUrl = {!! json_encode(route('book.table.times', $table), JSON_UNESCAPED_SLASHES) !!};

    if (dateInput && typeof dateInput.showPicker === 'function') {
        dateInput.addEventListener('click', function () {
            try { this.showPicker(); } catch (e) {}
        });
    }

    if (dateInput && timeSelect) {
        const previousTime = timeSelect.value;

        function setTimeStatus(message) {
            if (!timeStatus) return;

            if (!message) {
                timeStatus.style.display = 'none';
                timeStatus.textContent = '';
                return;
            }

            timeStatus.style.display = 'block';
            timeStatus.textContent = message;
        }

        function loadTimes(preserveSelection) {
            const date = dateInput.value;

            timeSelect.innerHTML = '<option value="">Select a time</option>';

            if (!date) {
                setTimeStatus('Pick a date first, then choose from the available times.');
                return;
            }

            setTimeStatus('Loading available times…');

            fetch(timesUrl + '?date=' + encodeURIComponent(date), { headers: { 'Accept': 'application/json' } })
                .then(function (response) {
                    if (!response.ok) throw new Error('Time slots could not be loaded');
                    return response.json();
                })
                .then(function (data) {
                    (data.slots || []).forEach(function (slot) {
                        const option = document.createElement('option');
                        option.value = slot.value;
                        option.textContent = slot.label + (slot.available ? '' : (slot.reason === 'past' ? ' (passed)' : ' (booked)'));
                        option.disabled = !slot.available;
                        timeSelect.appendChild(option);
                    });

                    if (preserveSelection && previousTime) {
                        const match = Array.from(timeSelect.options).find(function (option) {
                            return option.value === previousTime && !option.disabled;
                        });

                        if (match) {
                            timeSelect.value = previousTime;
                        }
                    }

                    setTimeStatus(data.message || '');
                })
                .catch(function () {
                    setTimeStatus('We could not load available times for this date. Please try another date.');
                });
        }

        dateInput.addEventListener('change', function () {
            loadTimes(false);
        });

        loadTimes(true);
    }

    const estimate = document.getElementById('cart-estimate');
    const tablePrice = {{ (int) $tablePrice }};

    if (estimate) {
        const update = function () {
            let foodAndDrink = 0;

            document.querySelectorAll('.food-choice:checked').forEach(function (input) {
                const price = parseInt(input.dataset.price, 10);

                if (!isNaN(price)) {
                    foodAndDrink += price;
                }
            });

            document.querySelectorAll('.drink-quantity').forEach(function (input) {
                const qty = parseInt(input.value, 10);
                const price = parseInt(input.dataset.price, 10);

                if (!isNaN(qty) && qty > 0 && !isNaN(price)) {
                    foodAndDrink += qty * price;
                }
            });

            estimate.textContent = '£' + ((tablePrice + foodAndDrink) / 100).toFixed(2);
        };

        document.querySelectorAll('.food-choice, .drink-quantity').forEach(function (input) {
            input.addEventListener('input', update);
            input.addEventListener('change', update);
        });

        update();
    }
});
</script>
@endsection
