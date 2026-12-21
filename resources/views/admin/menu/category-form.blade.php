@extends('layouts.panel', ['title' => ($category->exists ? 'Edit' : 'Create').' Menu Category'])

@section('content')
<header style="margin-bottom: 32px;">
    <a href="{{ route('admin.menu.index') }}" class="link-claret" style="font-size: 14px;">&larr; Back to menu</a>
    <h1 style="font-size: 32px; margin: 12px 0 8px;">{{ $category->exists ? 'Edit category: '.$category->name : 'Create new menu category' }}</h1>
    <p style="color: var(--slate-600);">Categories group menu items on the public dining page. Lower order numbers appear first.</p>
</header>

@if ($errors->any())
    <div role="alert" style="background: #FEEBEE; color: #C62828; padding: 14px 18px; border-radius: 4px; margin-bottom: 24px; border-left: 4px solid #E53935;">
        <ul style="margin: 0 0 0 18px;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="card-light" style="max-width: 600px;">
    <form method="POST" action="{{ $category->exists ? route('admin.menu.categories.update', $category) : route('admin.menu.categories.store') }}" style="display: grid; gap: 20px;">
        @csrf
        @if ($category->exists) @method('PUT') @endif

        <div>
            <label class="field-label" for="name">Category Name *</label>
            <input class="field-light" id="name" name="name" value="{{ old('name', $category->name) }}" required placeholder="e.g. Starters">
        </div>

        <div>
            <label class="field-label" for="order">Display Order</label>
            <input class="field-light" id="order" name="order" type="number" min="0" value="{{ old('order', $category->order) }}" placeholder="0">
        </div>

        <div>
            <input type="hidden" name="active" value="0">
            <label style="display: flex; gap: 10px; align-items: center; cursor: pointer;">
                <input type="checkbox" name="active" value="1" @checked(old('active', $category->exists ? $category->active : true)) style="width: 18px; height: 18px;">
                <span>Active category (visible on the public dining page)</span>
            </label>
        </div>

        <div style="display: flex; gap: 12px; margin-top: 10px;">
            <button type="submit" class="btn btn-navy">{{ $category->exists ? 'Update category' : 'Create category' }}</button>
            <a href="{{ route('admin.menu.index') }}" class="btn btn-line-dark">Cancel</a>
        </div>
    </form>
</div>
@endsection
