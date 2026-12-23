@extends('layouts.panel', ['title' => 'Gallery - '.$album->name])

@section('content')
<header style="margin-bottom: 32px;">
    <a href="{{ route('admin.gallery.index') }}" class="link-claret" style="font-size: 14px;">← Back to galleries</a>
    <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap; margin-top: 12px;">
        <div>
            <h1 style="font-size: 32px; margin: 0 0 6px;">{{ $album->name }}</h1>
            <p style="color: var(--slate-600); margin: 0;">{{ $album->description ?: 'Manage photos and settings for this gallery.' }}</p>
        </div>
        <div style="display: flex; gap: 12px; align-items: center;">
            <a href="{{ route('gallery.album', $album->slug) }}" class="btn btn-line-dark btn-sm" target="_blank" rel="noopener">View public page</a>
        </div>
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

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 32px; align-items: start; margin-bottom: 48px;">
    {{-- Upload Photos Form --}}
    <div class="card-light">
        <h2 style="font-size: 22px; margin: 0 0 18px;">Upload Photos</h2>
        <form method="POST" action="{{ route('admin.gallery.upload', $album) }}" enctype="multipart/form-data" style="display: grid; gap: 16px;">
            @csrf
            <div>
                <label class="field-label" for="photos">Select Photos *</label>
                <input class="field-light" id="photos" name="photos[]" type="file" accept="image/jpeg,image/png,image/webp" multiple required>
                <p style="font-size: 13px; color: var(--slate-600); margin-top: 6px;">JPG, PNG or WebP images (max 10MB each).</p>
            </div>

            <div>
                <label class="field-label" for="visibility">Visibility *</label>
                <select class="field-light" id="visibility" name="visibility" required>
                    <option value="public">Public (Visible on home & gallery)</option>
                    <option value="members_only">Members Only</option>
                </select>
            </div>

            <div>
                <label class="field-label" for="alt_text">Alt Text / Caption</label>
                <input class="field-light" id="alt_text" name="alt_text" placeholder="e.g. Guests arriving at the gala">
            </div>

            <div>
                <button type="submit" class="btn btn-navy">Upload photos</button>
            </div>
        </form>
    </div>

    {{-- Edit Gallery Details --}}
    <div class="card-light">
        <h2 style="font-size: 22px; margin: 0 0 18px;">Gallery Details</h2>
        <form method="POST" action="{{ route('admin.gallery.albums.update', $album) }}" style="display: grid; gap: 16px;">
            @csrf
            @method('PUT')
            <div>
                <label class="field-label" for="edit_name">Gallery Title *</label>
                <input class="field-light" id="edit_name" name="name" value="{{ old('name', $album->name) }}" required>
            </div>

            <div>
                <label class="field-label" for="edit_description">Description</label>
                <textarea class="field-light" id="edit_description" name="description" rows="3">{{ old('description', $album->description) }}</textarea>
            </div>

            <div>
                <button type="submit" class="btn btn-navy">Save details</button>
            </div>
        </form>
    </div>
</div>

<h2 style="font-size: 24px; margin-bottom: 20px;">Photos in this gallery ({{ $photos->total() }})</h2>

@if ($photos->isEmpty())
    <div class="card-light">
        <p style="color: var(--slate-600); margin: 0;">No photos in this gallery yet. Use the upload form above to add photos.</p>
    </div>
@else
    <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 20px;">
        @foreach ($photos as $photo)
            <div class="card-light" style="padding: 16px; display: flex; flex-direction: column; justify-content: space-between; gap: 12px;">
                <div style="width: 100%; height: 160px; background: #E9E1CB; border-radius: 4px; overflow: hidden;">
                    <img src="{{ route('gallery.thumb', $photo) }}" alt="{{ $photo->alt_text }}" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
                <div>
                    <p style="font-size: 13px; color: var(--slate-600); margin: 0 0 8px; word-break: break-all;">{{ $photo->alt_text ?: $album->name }}</p>
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <form method="POST" action="{{ route('admin.gallery.visibility', $photo) }}" style="margin: 0;">
                            @csrf
                            @method('PATCH')
                            <select name="visibility" onchange="this.form.submit()" style="font-size: 12px; padding: 4px 8px; border-radius: 4px; border: 1px solid #A89B78; background: #fff; cursor: pointer;">
                                <option value="public" @selected($photo->visibility === 'public')>Public</option>
                                <option value="members_only" @selected($photo->visibility === 'members_only')>Members Only</option>
                            </select>
                        </form>
                        <form method="POST" action="{{ route('admin.gallery.destroy', $photo) }}" onsubmit="return confirm('Delete this photo?');" style="margin: 0;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" style="background: none; border: none; color: #C62828; font-size: 13px; cursor: pointer; font-weight: 600;">Delete</button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @if ($photos->hasPages())
        <div style="margin-top: 32px;">{{ $photos->links() }}</div>
    @endif
@endif
@endsection
