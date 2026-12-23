@extends('layouts.panel', ['title' => 'Gallery Management'])

@section('content')
<header style="margin-bottom: 32px; display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
    <div>
        <h1 style="font-size: 32px; margin: 0 0 8px;">Gallery Management</h1>
        <p style="color: var(--slate-600); margin: 0;">Create photo galleries (albums) and upload images to display on the public website and gallery page.</p>
    </div>
    <div>
        <a href="{{ route('gallery.index') }}" class="btn btn-line-dark" target="_blank" rel="noopener">View public gallery</a>
    </div>
</header>

@if (session('status'))
    <div role="status" style="background: #E8F5E9; color: #1B5E20; padding: 14px 18px; border-radius: 4px; margin-bottom: 24px; border-left: 4px solid #43A047;">
        {{ session('status') }}
    </div>
@endif
@if ($errors->any())
    <div role="alert" style="background: #FEEBEE; color: #C62828; padding: 14px 18px; border-radius: 4px; margin-bottom: 24px; border-left: 4px solid #E53935;">
        <ul style="margin: 0 0 0 18px;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 32px; align-items: start;">
    {{-- Create Gallery Form --}}
    <div class="card-light">
        <h2 style="font-size: 22px; margin: 0 0 18px;">Create New Gallery</h2>
        <form method="POST" action="{{ route('admin.gallery.albums.store') }}" enctype="multipart/form-data" style="display: grid; gap: 16px;">
            @csrf
            <div>
                <label class="field-label" for="name">Gallery Title *</label>
                <input class="field-light" id="name" name="name" value="{{ old('name') }}" required placeholder="e.g. Winter Gala 2026">
            </div>

            <div>
                <label class="field-label" for="description">Description</label>
                <textarea class="field-light" id="description" name="description" rows="3" placeholder="Optional description...">{{ old('description') }}</textarea>
            </div>

            <div>
                <label class="field-label" for="visibility">Visibility *</label>
                <select class="field-light" id="visibility" name="visibility" required>
                    <option value="public" @selected(old('visibility', 'public') === 'public')>Public (Visible to everyone & home page)</option>
                    <option value="members_only" @selected(old('visibility') === 'members_only')>Members Only</option>
                </select>
            </div>

            <div>
                <label class="field-label" for="photos">Initial Photos (Optional)</label>
                <input class="field-light" id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple>
                <p style="font-size: 13px; color: var(--slate-600); margin-top: 6px;">You can select multiple JPG, PNG or WebP images (max 10MB each).</p>
            </div>

            <div>
                <button type="submit" class="btn btn-navy">Create gallery</button>
            </div>
        </form>
    </div>

    {{-- Galleries List --}}
    <div>
        <h2 style="font-size: 22px; margin: 0 0 18px;">Galleries</h2>
        @forelse ($albums as $album)
            @php $cover = $album->coverPhoto; @endphp
            <div class="card-light" style="margin-bottom: 16px; display: flex; gap: 16px; align-items: center; justify-content: space-between;">
                <div style="display: flex; gap: 16px; align-items: center; flex: 1;">
                    <div style="width: 80px; height: 60px; background: #E9E1CB; border-radius: 4px; overflow: hidden; flex-shrink: 0;">
                        @if ($cover)
                            <img src="{{ route('gallery.thumb', $cover) }}" alt="{{ $album->name }}" style="width: 100%; height: 100%; object-fit: cover;">
                        @else
                            <div style="width: 100%; height: 100%; display: flex; align-items: center; justify-content: center; font-size: 12px; color: var(--slate-600);">No photo</div>
                        @endif
                    </div>
                    <div>
                        <h3 style="font-size: 18px; margin: 0 0 4px;">
                            <a href="{{ route('admin.gallery.albums.show', $album) }}" class="link-claret" style="text-decoration: none;">{{ $album->name }}</a>
                        </h3>
                        <p style="margin: 0; font-size: 14px; color: var(--slate-600);">
                            {{ $album->photos_count }} {{ Str::plural('photo', $album->photos_count) }}
                            &middot; Created {{ $album->created_at->format('j M Y') }}
                        </p>
                    </div>
                </div>
                <div style="display: flex; gap: 12px; align-items: center;">
                    <a href="{{ route('admin.gallery.albums.show', $album) }}" class="btn btn-line-dark btn-sm">Manage photos</a>
                    <form method="POST" action="{{ route('admin.gallery.albums.destroy', $album) }}" onsubmit="return confirm('Delete this gallery and all its photos?');" style="margin: 0;">
                        @csrf
                        @method('DELETE')
                        <button type="submit" style="background: none; border: none; color: #C62828; font-size: 14px; cursor: pointer; font-weight: 600;">Delete</button>
                    </form>
                </div>
            </div>
        @empty
            <div class="card-light">
                <p style="color: var(--slate-600); margin: 0;">No galleries created yet. Use the form to create your first gallery.</p>
            </div>
        @endforelse
    </div>
</div>
@endsection
