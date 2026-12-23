@extends('layouts.public', [
    'title' => $item->name.' | Menu | Charlton Exclusive Club',
    'description' => \Illuminate\Support\Str::limit($item->description ?: $item->name.' at Charlton Exclusive Club. Choose a quantity, date, time and table, then add it to your cart.', 160),
    'ogImage' => $item->image_path ? route('media.public', $item->image_path) : asset('images/og-default.jpg'),
])

@php
    $schema = [
        '@context' => 'https://schema.org',
        '@type' => 'MenuItem',
        'name' => $item->name,
        'description' => $item->description,
        'url' => route('menu.item.show', $item),
        'offers' => [
            '@type' => 'Offer',
            'price' => number_format($item->price / 100, 2, '.', ''),
            'priceCurrency' => 'GBP',
            'url' => route('menu.item.show', $item),
            'availability' => $item->active ? 'https://schema.org/InStock' : 'https://schema.org/SoldOut',
        ],
    ];

    if ($item->image_path) {
        $schema['image'] = route('media.public', $item->image_path);
    }
@endphp

@section('content')
<section style="padding-block: clamp(48px, 6vw, 80px);">
    <div class="container-x">
        <nav aria-label="Breadcrumb" style="font-size: 14px; color: var(--mist-300); margin-bottom: 20px;">
            <a href="{{ route('home') }}">Home</a> <span aria-hidden="true">/</span>
            <a href="{{ route('dining') }}">Dining</a> <span aria-hidden="true">/</span>
            @if ($item->category)
                <span>{{ $item->category->name }}</span> <span aria-hidden="true">/</span>
            @endif
            <span aria-current="page" style="color: var(--ivory-100);">{{ $item->name }}</span>
        </nav>

        <div style="display: flex; flex-wrap: wrap; gap: 48px; align-items: flex-start;">
            <div style="flex: 1 1 460px;">
                @if ($item->image_path)
                    <img src="{{ route('media.public', $item->image_path) }}" alt="{{ $item->name }}" width="960" height="630" fetchpriority="high" style="width: 100%; height: clamp(220px, 32vw, 340px); object-fit: cover; border-radius: 4px; margin-bottom: 24px;">
                @endif

                <p class="eyebrow" style="color: var(--gold-500);">{{ $item->category?->name ?? 'Menu' }}</p>
                <h1 style="font-size: clamp(34px, 4.4vw, 52px); margin: 14px 0 20px;">{{ $item->name }}</h1>

                @if ($item->description)
                    <p style="font-size: 17px; color: var(--mist-300); margin-bottom: 14px;">{{ $item->description }}</p>
                @endif

                <p style="font-size: 28px; font-weight: 600; color: var(--champagne-200); margin-bottom: 18px;">
                    £{{ number_format($item->price / 100, 2) }}
                    @if ($item->discount_exempt)
                        <span style="font-size: 13px; font-weight: 400; color: var(--mist-300);">Discount exempt</span>
                    @endif
                </p>

                @if ($item->allergenFlags->isNotEmpty())
                    <p style="font-size: 14px; color: var(--mist-300); margin-bottom: 18px;">
                        Contains: {{ $item->allergenFlags->pluck('allergen')->map(fn ($a) => ucfirst(str_replace('_', ' ', $a)))->join(', ') }}
                    </p>
                @endif

                <p style="font-size: 15px; color: var(--mist-300);">
                    Choose a quantity, date, time and table below. Tables already booked at your chosen time are blocked automatically, and your selection is held in your cart.
                </p>

                @if ($related->isNotEmpty())
                    <div style="margin-top: 32px;">
                        <h2 style="font-size: 20px; margin-bottom: 14px; color: var(--ivory-100);">More from {{ $item->category?->name }}</h2>
                        <div style="display: grid; gap: 10px;">
                            @foreach ($related as $relatedItem)
                                <a href="{{ route('menu.item.show', $relatedItem) }}" class="card-dark" style="display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 18px; text-decoration: none; color: inherit;">
                                    <span style="display: flex; align-items: center; gap: 12px;">
                                        @if ($relatedItem->image_path)
                                            <img src="{{ route('media.public', $relatedItem->image_path) }}" alt="{{ $relatedItem->name }}" width="96" height="96" loading="lazy" style="width: 48px; height: 48px; object-fit: cover; border-radius: 4px;">
                                        @endif
                                        <span>
                                            <strong style="display: block; color: var(--ivory-100);">{{ $relatedItem->name }}</strong>
                                            <span style="font-size: 13px; color: var(--mist-300);">£{{ number_format($relatedItem->price / 100, 2) }}</span>
                                        </span>
                                    </span>
                                    <span style="color: var(--champagne-200); font-size: 14px;">View →</span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            <aside style="flex: 1 1 440px;">
                <div class="card-dark">
                    <h2 style="font-size: 26px; margin-bottom: 20px;">Add to cart</h2>

                    @if ($errors->any())
                        <div role="alert" style="border: 1px solid #F0A7B2; background: rgba(158,43,60,.16); color: #F0A7B2; padding: 14px 16px; border-radius: 4px; margin-bottom: 20px;">
                            <p style="margin: 0 0 8px;">We could not add this to your cart:</p>
                            <ul style="margin: 0 0 0 18px; font-size: 14px;">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @guest
                        <div role="alert" style="border: 1px solid #C9A961; background: rgba(201,169,97,.12); color: var(--champagne-200); padding: 14px 16px; border-radius: 4px; margin-bottom: 20px;">
                            <p style="margin: 0;">You can add this item to your cart now. You will be asked to sign in or register when you go to checkout.</p>
                        </div>
                    @endguest

                    @if ($tables->isEmpty())
                        <p style="color: var(--mist-300); margin: 0;">No dining tables are available to book right now. Please <a href="{{ route('contact') }}" class="link-gold">contact the club</a>.</p>
                    @else
                        <form method="POST" action="{{ route('cart.add.menu-item', $item) }}" style="display: grid; gap: 18px;" id="menu-item-form">
                            @csrf

                            <div>
                                <label class="field-label" for="table_id">Select a table *</label>
                                <select class="field-dark" id="table_id" name="table_id" required>
                                    <option value="">-- Choose a table --</option>
                                    @foreach ($tables as $table)
                                        <option value="{{ $table->id }}"
                                                data-capacity="{{ $table->capacity }}"
                                                data-price="{{ (int) ($table->category?->standard_price ?? 0) }}"
                                                data-label="Table {{ $table->number }} — seats {{ $table->capacity }} (£{{ number_format(((int) ($table->category?->standard_price ?? 0)) / 100, 2) }})"
                                                @selected(old('table_id') == $table->id)>
                                            Table {{ $table->number }} — seats {{ $table->capacity }} (£{{ number_format(((int) ($table->category?->standard_price ?? 0)) / 100, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('table_id')<p class="error-text">{{ $message }}</p>@enderror
                            </div>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                                <div>
                                    <label class="field-label" for="date">Date *</label>
                                    <input class="field-dark" id="date" name="date" type="date" min="{{ now()->toDateString() }}" value="{{ old('date') }}" required>
                                    @error('date')<p class="error-text">{{ $message }}</p>@enderror
                                </div>

                                <div>
                                    <label class="field-label" for="time">Time *</label>
                                    <select class="field-dark" id="time" name="time" required>
                                        <option value="">Select a time</option>
                                        @if (old('time'))
                                            <option value="{{ old('time') }}" selected>{{ \Illuminate\Support\Carbon::createFromFormat('H:i', old('time'))->format('g:i A') }}</option>
                                        @endif
                                    </select>
                                    <p style="font-size: 12px; color: var(--mist-300); margin-top: 6px;">Select a table and date to see available times · 2-hour table booking</p>
                                    @error('time')<p class="error-text">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <p id="availability-status" role="status" style="display: none; font-size: 14px; color: var(--champagne-200); background: rgba(201,169,97,.12); border: 1px solid rgba(201,169,97,.35); border-radius: 4px; padding: 10px 12px; margin: 0;"></p>

                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 14px;">
                                <div>
                                    <label class="field-label" for="quantity">Quantity *</label>
                                    <input class="field-dark" id="quantity" name="quantity" type="number" min="1" max="50" step="1" value="{{ old('quantity', 1) }}" required>
                                    @error('quantity')<p class="error-text">{{ $message }}</p>@enderror
                                </div>

                                <div>
                                    <label class="field-label" for="guests">Guests *</label>
                                    <input class="field-dark" id="guests" name="guests" type="number" min="1" value="{{ old('guests', 1) }}" required>
                                    <p id="capacity-note" style="font-size: 12px; color: var(--mist-300); margin-top: 6px;">Select a table to see its capacity.</p>
                                    @error('guests')<p class="error-text">{{ $message }}</p>@enderror
                                </div>
                            </div>

                            <div>
                                <label class="field-label" for="notes">Notes <span style="font-weight: 400; color: var(--mist-300);">(optional)</span></label>
                                <textarea class="field-dark" id="notes" name="notes" rows="2" placeholder="Allergies, accessibility or special requests...">{{ old('notes') }}</textarea>
                                @error('notes')<p class="error-text">{{ $message }}</p>@enderror
                            </div>

                            <div style="border-top: 1px solid rgba(201,169,97,.3); padding-top: 14px;">
                                <div style="display: flex; justify-content: space-between; align-items: baseline; gap: 12px;">
                                    <span style="font-size: 14px; color: var(--mist-300);">Estimated total</span>
                                    <strong id="cart-estimate" style="font-size: 22px; color: var(--champagne-200);">£{{ number_format($item->price / 100, 2) }}</strong>
                                </div>
                                <p id="estimate-detail" style="font-size: 13px; color: var(--mist-300); margin: 6px 0 0;">{{ $item->name }} × 1</p>
                            </div>

                            <button type="submit" class="btn btn-gold" id="add-to-cart-btn" style="width: 100%;">Add to cart</button>
                            <p style="font-size: 13px; color: var(--mist-300); margin: 0;">You can add more tables and items, then pay securely by Stripe at checkout.</p>
                        </form>
                    @endif
                </div>
            </aside>
        </div>
    </div>
</section>

@if ($tables->isNotEmpty())
<script>
document.addEventListener('DOMContentLoaded', function () {
    const itemPrice = {{ (int) $item->price }};
    const itemName = @json($item->name);
    const availabilityUrl = @json(route('menu.item.availability', $item));
    const tableTimesUrls = @json($tables->mapWithKeys(fn ($table) => [$table->id => route('book.table.times', $table)]));

    const dateInput = document.getElementById('date');
    const timeInput = document.getElementById('time');
    const tableSelect = document.getElementById('table_id');
    const quantityInput = document.getElementById('quantity');
    const guestsInput = document.getElementById('guests');
    const capacityNote = document.getElementById('capacity-note');
    const estimate = document.getElementById('cart-estimate');
    const estimateDetail = document.getElementById('estimate-detail');
    const statusBox = document.getElementById('availability-status');
    const submitBtn = document.getElementById('add-to-cart-btn');

    if (dateInput && typeof dateInput.showPicker === 'function') {
        dateInput.addEventListener('click', function () {
            try { this.showPicker(); } catch (e) {}
        });
    }

    function money(pence) {
        return '£' + (pence / 100).toFixed(2);
    }

    function updateEstimate() {
        const selected = tableSelect.options[tableSelect.selectedIndex];
        const tablePrice = selected && selected.value ? parseInt(selected.dataset.price, 10) || 0 : 0;
        const qty = parseInt(quantityInput.value, 10);
        const safeQty = (!isNaN(qty) && qty > 0) ? qty : 0;

        estimate.textContent = money(tablePrice + (itemPrice * safeQty));

        let detail = itemName + ' × ' + safeQty + ' (' + money(itemPrice * safeQty) + ')';
        if (selected && selected.value) {
            detail = 'Table ' + money(tablePrice) + ' + ' + detail;
        }
        estimateDetail.textContent = detail;
    }

    function updateCapacity() {
        const selected = tableSelect.options[tableSelect.selectedIndex];

        if (selected && selected.value) {
            const capacity = parseInt(selected.dataset.capacity, 10);
            guestsInput.max = capacity;
            capacityNote.textContent = 'This table seats up to ' + capacity + ' guests.';

            if (parseInt(guestsInput.value, 10) > capacity) {
                guestsInput.value = capacity;
            }
        } else {
            guestsInput.removeAttribute('max');
            capacityNote.textContent = 'Select a table to see its capacity.';
        }

        updateEstimate();
    }

    function setStatus(message, isError) {
        if (!message) {
            statusBox.style.display = 'none';
            statusBox.textContent = '';
            return;
        }

        statusBox.style.display = 'block';
        statusBox.textContent = message;
        statusBox.style.color = isError ? '#F0A7B2' : 'var(--champagne-200)';
        statusBox.style.borderColor = isError ? 'rgba(240,167,178,.5)' : 'rgba(201,169,97,.35)';
        statusBox.style.background = isError ? 'rgba(158,43,60,.16)' : 'rgba(201,169,97,.12)';
    }

    function reasonSuffix(reason) {
        if (reason === 'booked') return ' — booked at this time';
        if (reason === 'in_cart') return ' — in your cart for this time';
        if (reason === 'closed') return ' — unavailable (closed)';
        return '';
    }

    function loadTimes(preserveSelection) {
        const tableId = tableSelect.value;
        const date = dateInput.value;
        const previousTime = preserveSelection ? timeInput.value : '';

        timeInput.innerHTML = '<option value="">' + (!tableId && !date ? 'Select a table and date first' : (!tableId ? 'Select a table first' : 'Select a date first')) + '</option>';

        if (!tableId || !date || !tableTimesUrls[tableId]) {
            setStatus('', false);

            return;
        }

        setStatus('Loading available times…', false);

        fetch(tableTimesUrls[tableId] + '?date=' + encodeURIComponent(date), { headers: { 'Accept': 'application/json' } })
            .then(function (response) {
                if (!response.ok) throw new Error('Time slots could not be loaded');
                return response.json();
            })
            .then(function (data) {
                let availableCount = 0;

                (data.slots || []).forEach(function (slot) {
                    const option = document.createElement('option');
                    option.value = slot.value;
                    option.textContent = slot.label + (slot.available ? '' : (slot.reason === 'past' ? ' (passed)' : ' (booked)'));
                    option.disabled = !slot.available;
                    timeInput.appendChild(option);

                    if (slot.available) availableCount++;
                });

                if (previousTime) {
                    const match = Array.from(timeInput.options).find(function (option) {
                        return option.value === previousTime && !option.disabled;
                    });

                    if (match) {
                        timeInput.value = previousTime;
                    }
                }

                if (data.is_open === false || availableCount === 0) {
                    setStatus(data.message || 'No times are available for this date. Please choose another date.', true);
                    submitBtn.disabled = true;
                } else {
                    setStatus(data.message || 'Select a time.', false);
                    submitBtn.disabled = false;
                }
            })
            .catch(function () {
                setStatus('We could not load available times for this date. Please try another date.', true);
            });
    }

    function refreshAvailability() {
        if (!dateInput.value || !timeInput.value) {
            Array.from(tableSelect.options).forEach(function (option) {
                if (!option.value) return;
                option.disabled = false;
                option.textContent = option.dataset.label;
            });
            setStatus('', false);
            submitBtn.disabled = false;
            return;
        }

        setStatus('Checking table availability…', false);

        const url = availabilityUrl + '?date=' + encodeURIComponent(dateInput.value) + '&time=' + encodeURIComponent(timeInput.value);

        fetch(url, { headers: { 'Accept': 'application/json' } })
            .then(function (response) {
                if (!response.ok) throw new Error('Availability check failed');
                return response.json();
            })
            .then(function (data) {
                const byId = {};
                (data.tables || []).forEach(function (table) { byId[table.id] = table; });

                let availableCount = 0;

                Array.from(tableSelect.options).forEach(function (option) {
                    if (!option.value) return;

                    const table = byId[option.value];
                    if (!table) return;

                    option.textContent = option.dataset.label + (table.available ? '' : reasonSuffix(table.reason));
                    option.disabled = !table.available;

                    if (table.available) availableCount++;
                });

                const selected = tableSelect.options[tableSelect.selectedIndex];
                if (selected && selected.value && selected.disabled) {
                    tableSelect.value = '';
                }

                if (!data.within_opening_hours) {
                    setStatus(data.message, true);
                    submitBtn.disabled = true;
                } else if (availableCount === 0) {
                    setStatus('No tables are available at that date and time. Please choose another time or date.', true);
                    submitBtn.disabled = true;
                } else {
                    setStatus(data.message || (availableCount + ' table(s) available at this time.'), false);
                    submitBtn.disabled = false;
                }

                updateCapacity();
            })
            .catch(function () {
                setStatus('We could not check availability right now. You can still try adding to cart and we will verify the time.', false);
                submitBtn.disabled = false;
            });
    }

    dateInput.addEventListener('change', function () {
        loadTimes(false);
        refreshAvailability();
    });

    timeInput.addEventListener('change', refreshAvailability);
    timeInput.addEventListener('input', refreshAvailability);

    tableSelect.addEventListener('change', function () {
        updateCapacity();
        loadTimes(false);
        refreshAvailability();
    });
    quantityInput.addEventListener('input', updateEstimate);
    quantityInput.addEventListener('change', updateEstimate);

    updateCapacity();
    loadTimes(true);
    if (dateInput.value && timeInput.value) {
        refreshAvailability();
    }
});
</script>
@endif
@endsection
