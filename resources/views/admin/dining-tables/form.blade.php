@extends('layouts.panel', ['title' => ($diningTable->exists ? 'Edit' : 'Create').' Dining Table'])

@section('content')
<header style="margin-bottom: 32px;">
    <a href="{{ route('admin.dining-tables.index') }}" class="link-claret" style="font-size: 14px;">← Back to dining tables</a>
    <h1 style="font-size: 32px; margin: 12px 0 8px;">{{ $diningTable->exists ? 'Edit table: '.$diningTable->number : 'Create new dining table' }}</h1>
    <p style="color: var(--slate-600);">Configure table number, hall association, category, capacity, and active status.</p>
</header>

@if ($errors->any())
    <div role="alert" style="background: #FEEBEE; color: #C62828; padding: 14px 18px; border-radius: 4px; margin-bottom: 24px; border-left: 4px solid #E53935;">
        <ul style="margin: 0 0 0 18px;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="card-light" style="max-width: 600px;">
    <form method="POST" action="{{ $diningTable->exists ? route('admin.dining-tables.update', $diningTable) : route('admin.dining-tables.store') }}" enctype="multipart/form-data" style="display: grid; gap: 20px;">
        @csrf
        @if ($diningTable->exists) @method('PUT') @endif

        <div>
            <label class="field-label" for="number">Table Number / Name *</label>
            <input class="field-light" id="number" name="number" value="{{ old('number', $diningTable->number) }}" required placeholder="e.g. TBL-01">
        </div>

        <div>
            <label class="field-label" for="slug">Slug</label>
            <input class="field-light" id="slug" name="slug" value="{{ old('slug', $diningTable->slug) }}" placeholder="e.g. tbl-01">
            <p style="font-size: 13px; color: var(--slate-600); margin-top: 6px;">Used in the booking URL (/book/table/…). Leave blank to generate from the table number.</p>
        </div>

        <div>
            <label class="field-label" for="hall_id">Associated Hall (Optional)</label>
            <select class="field-light" id="hall_id" name="hall_id">
                <option value="">-- None --</option>
                @foreach ($halls as $hall)
                    <option value="{{ $hall->id }}" @selected(old('hall_id', $diningTable->hall_id) == $hall->id)>{{ $hall->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="field-label" for="table_category_id">Table Category *</label>
            <select class="field-light" id="table_category_id" name="table_category_id" required>
                @foreach ($categories as $cat)
                    <option value="{{ $cat->id }}" @selected(old('table_category_id', $diningTable->table_category_id) == $cat->id)>{{ $cat->name }} (£{{ number_format($cat->standard_price / 100, 2) }})</option>
                @endforeach
            </select>
        </div>

        <div>
            <label class="field-label" for="capacity">Capacity (Guests) *</label>
            <input class="field-light" id="capacity" name="capacity" type="number" min="1" value="{{ old('capacity', $diningTable->capacity ?? 4) }}" required>
        </div>

        <div>
            <label class="field-label" for="section">Section / Location</label>
            <input class="field-light" id="section" name="section" value="{{ old('section', $diningTable->section) }}" placeholder="e.g. Main Dining">
        </div>

        <div>
            <label class="field-label" for="description">Description</label>
            <textarea class="field-light" id="description" name="description" rows="4" placeholder="e.g. A quiet window table for two, overlooking the gardens.">{{ old('description', $diningTable->description) }}</textarea>
            <p style="font-size: 13px; color: var(--slate-600); margin-top: 6px;">Shown on the public dining page and table booking form.</p>
        </div>

        <div>
            <label class="field-label" for="image">Upload Main Table Image <span style="font-weight: 400; color: var(--slate-600);">(JPG/PNG, max 10MB)</span></label>
            <input class="field-light" id="image" name="image" type="file" accept="image/*">
            <p style="font-size: 13px; color: var(--slate-600); margin-top: 6px;">Shown on the public dining page and booking form. New uploads appear first.</p>
        </div>

        <div>
            <label class="field-label" for="images">Upload Additional Table Images <span style="font-weight: 400; color: var(--slate-600);">(Multiple JPG/PNG, max 10MB each)</span></label>
            <input class="field-light" id="images" name="images[]" type="file" accept="image/*" multiple>
        </div>

        @if ($diningTable->exists && $diningTable->images->isNotEmpty())
            <div>
                <label class="field-label">Existing Table Images</label>
                <div style="display: flex; gap: 16px; flex-wrap: wrap; margin-top: 8px;">
                    @foreach ($diningTable->images as $img)
                        <div style="background: #fff; padding: 8px; border: 1px solid #E0D5B8; border-radius: 4px; display: flex; flex-direction: column; gap: 8px; align-items: center;">
                            <img src="{{ route('media.public', $img->path) }}" alt="{{ $img->alt_text ?: 'Table image' }}" style="width: 120px; height: 90px; object-fit: cover; border-radius: 4px;">
                            <button type="submit" formaction="{{ route('admin.dining-tables.images.destroy', $img) }}" formmethod="POST" onclick="return confirm('Delete this image?');" class="btn btn-sm" style="background: #FEEBEE; color: #C62828; border: 1px solid #E53935; padding: 4px 8px; font-size: 12px;">Delete</button>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div>
            <label style="display: flex; gap: 10px; align-items: center; cursor: pointer;">
                <input type="checkbox" name="active" value="1" @checked(old('active', $diningTable->exists ? $diningTable->active : true)) style="width: 18px; height: 18px;">
                <span>Active table (available for public booking)</span>
            </label>
        </div>

        <div style="display: flex; gap: 12px; margin-top: 10px;">
            <button type="submit" class="btn btn-navy">{{ $diningTable->exists ? 'Update table' : 'Create table' }}</button>
            <a href="{{ route('admin.dining-tables.index') }}" class="btn btn-line-dark">Cancel</a>
        </div>
    </form>
</div>
@endsection
