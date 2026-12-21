@extends('layouts.panel', ['title' => ($category->exists ? 'Edit' : 'Create').' Table Category'])

@section('content')
<header style="margin-bottom: 32px;">
    <a href="{{ route('admin.table-categories.index') }}" class="link-claret" style="font-size: 14px;">← Back to table categories</a>
    <h1 style="font-size: 32px; margin: 12px 0 8px;">{{ $category->exists ? 'Edit category: '.$category->name : 'Create new table category' }}</h1>
    <p style="color: var(--slate-600);">Configure category pricing and member discount rules.</p>
</header>

@if ($errors->any())
    <div role="alert" style="background: #FEEBEE; color: #C62828; padding: 14px 18px; border-radius: 4px; margin-bottom: 24px; border-left: 4px solid #E53935;">
        <ul style="margin: 0 0 0 18px;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="card-light" style="max-width: 600px;">
    <form method="POST" action="{{ $category->exists ? route('admin.table-categories.update', $category) : route('admin.table-categories.store') }}" style="display: grid; gap: 20px;">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <div>
            <label class="field-label" for="name">Category Name *</label>
            <input class="field-light" id="name" name="name" value="{{ old('name', $category->name) }}" required placeholder="e.g. Premium VIP Table">
        </div>

        <div>
            <label class="field-label" for="standard_price">Standard Price (£) *</label>
            <input class="field-light" id="standard_price" name="standard_price" type="number" step="0.01" min="0" value="{{ old('standard_price', $category->exists ? number_format($category->standard_price / 100, 2, '.', '') : '50.00') }}" required>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
            <div>
                <label class="field-label" for="member_discount_type">Member Discount Type *</label>
                <select class="field-light" id="member_discount_type" name="member_discount_type" required>
                    <option value="percent" @selected(old('member_discount_type', $category->member_discount_type) === 'percent')>Percentage (%)</option>
                    <option value="fixed" @selected(old('member_discount_type', $category->member_discount_type) === 'fixed')>Fixed Amount (£)</option>
                </select>
            </div>
            <div>
                <label class="field-label" for="member_discount_value">Member Discount Value *</label>
                <input class="field-light" id="member_discount_value" name="member_discount_value" type="number" step="0.01" min="0" value="{{ old('member_discount_value', $category->exists && $category->member_discount_type === 'fixed' ? number_format($category->member_discount_value / 100, 2, '.', '') : ($category->member_discount_value ?? 15)) }}" required>
            </div>
        </div>

        <div>
            <label style="display: flex; gap: 10px; align-items: center; cursor: pointer;">
                <input type="checkbox" name="active" value="1" @checked(old('active', $category->exists ? $category->active : true)) style="width: 18px; height: 18px;">
                <span>Active category</span>
            </label>
        </div>

        <div style="display: flex; gap: 12px; margin-top: 10px;">
            <button type="submit" class="btn btn-navy">{{ $category->exists ? 'Update category' : 'Create category' }}</button>
            <a href="{{ route('admin.table-categories.index') }}" class="btn btn-line-dark">Cancel</a>
        </div>
    </form>
</div>
@endsection
