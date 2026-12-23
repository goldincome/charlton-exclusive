@extends('layouts.panel', ['title' => 'Journal Management'])

@section('content')
<header style="margin-bottom: 32px; display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
    <div>
        <h1 style="font-size: 32px; margin: 0 0 8px;">Journal Management</h1>
        <p style="color: var(--slate-600); margin: 0;">Manage journal posts, approve member submissions, edit SEO & GEO data, and activate or deactivate articles.</p>
    </div>
    <div>
        <a href="{{ route('journal.index') }}" class="btn btn-line-dark" target="_blank" rel="noopener">View public journal</a>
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
    {{-- Create Admin Post --}}
    <div class="card-light">
        <h2 style="font-size: 22px; margin: 0 0 18px;">Create Journal Post</h2>
        <form method="POST" action="{{ route('content.journal.store') }}" style="display: grid; gap: 16px;">
            @csrf
            <div>
                <label class="field-label" for="title">Title *</label>
                <input class="field-light" id="title" name="title" value="{{ old('title') }}" required>
            </div>

            <div>
                <label class="field-label" for="excerpt">Excerpt</label>
                <textarea class="field-light" id="excerpt" name="excerpt" rows="2">{{ old('excerpt') }}</textarea>
            </div>

            <div>
                <label class="field-label" for="body">Body (Markdown/HTML) *</label>
                <textarea class="field-light" id="body" name="body" rows="6" required>{{ old('body') }}</textarea>
            </div>

            <div>
                <label class="field-label" for="author_profile_id">Author Profile</label>
                <select class="field-light" id="author_profile_id" name="author_profile_id">
                    <option value="">-- None --</option>
                    @foreach ($authors as $author)
                        <option value="{{ $author->id }}" @selected(old('author_profile_id') == $author->id)>{{ $author->name }}</option>
                    @endforeach
                </select>
            </div>

            <div style="border-top: 1px solid #E2D9C2; padding-top: 16px;">
                <h3 style="font-size: 16px; margin: 0 0 12px; color: var(--navy-900);">SEO & GEO Optimization</h3>
                <div style="display: grid; gap: 12px;">
                    <div>
                        <label class="field-label" for="seo_title">SEO Title</label>
                        <input class="field-light" id="seo_title" name="seo_title" value="{{ old('seo_title') }}">
                    </div>
                    <div>
                        <label class="field-label" for="seo_description">SEO Description</label>
                        <input class="field-light" id="seo_description" name="seo_description" value="{{ old('seo_description') }}">
                    </div>
                    <div>
                        <label class="field-label" for="seo_keywords">SEO Keywords</label>
                        <input class="field-light" id="seo_keywords" name="seo_keywords" value="{{ old('seo_keywords') }}" placeholder="exclusive club, london, dining">
                    </div>
                    <div>
                        <label class="field-label" for="geo_region">GEO Region</label>
                        <input class="field-light" id="geo_region" name="geo_region" value="{{ old('geo_region', 'GB-GRE') }}" placeholder="GB-GRE">
                    </div>
                    <div>
                        <label class="field-label" for="geo_placename">GEO Placename</label>
                        <input class="field-light" id="geo_placename" name="geo_placename" value="{{ old('geo_placename', 'London') }}" placeholder="London">
                    </div>
                </div>
            </div>

            <div>
                <button type="submit" class="btn btn-navy">Publish post</button>
            </div>
        </form>
    </div>

    {{-- Posts List --}}
    <div>
        <h2 style="font-size: 22px; margin: 0 0 18px;">Journal Articles</h2>
        @forelse ($posts as $post)
            <div class="card-light" style="margin-bottom: 16px;">
                <div style="display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; margin-bottom: 12px;">
                    <div>
                        <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 6px; flex-wrap: wrap;">
                            <h3 style="font-size: 18px; margin: 0;">{{ $post->title }}</h3>
                            @if (! $post->is_approved)
                                <span class="badge" style="background: #FFF3E0; color: #E65100;">Pending Approval</span>
                            @endif
                            @if (! $post->is_active)
                                <span class="badge" style="background: #FEEBEE; color: #C62828;">Deactivated</span>
                            @elseif ($post->is_approved)
                                <span class="badge" style="background: #E8F5E9; color: #1B5E20;">Active</span>
                            @endif
                        </div>
                        <p style="margin: 0; font-size: 13px; color: var(--slate-600);">
                            By {{ $post->user?->name ?? $post->author?->name ?? 'Admin' }}
                            &middot; Created {{ $post->created_at->format('j M Y') }}
                            @if ($post->geo_placename) &middot; GEO: {{ $post->geo_placename }} @endif
                        </p>
                    </div>
                    <div style="display: flex; gap: 8px; align-items: center;">
                        @if (! $post->is_approved)
                            <form method="POST" action="{{ route('content.journal.approve', $post) }}" style="margin: 0;">
                                @csrf
                                <button type="submit" class="btn btn-gold btn-sm">Approve</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('content.journal.toggle', $post) }}" style="margin: 0;">
                            @csrf
                            <button type="submit" class="btn btn-line-dark btn-sm">{{ $post->is_active ? 'Deactivate' : 'Activate' }}</button>
                        </form>
                        <form method="POST" action="{{ route('content.journal.destroy', $post) }}" onsubmit="return confirm('Delete this journal post?');" style="margin: 0;">
                            @csrf
                            @method('DELETE')
                            <button type="submit" style="background: none; border: none; color: #C62828; font-size: 14px; cursor: pointer; font-weight: 600;">Delete</button>
                        </form>
                    </div>
                </div>

                {{-- Edit Inline Form --}}
                <details style="margin-top: 12px; border-top: 1px solid #E2D9C2; padding-top: 12px;">
                    <summary style="cursor: pointer; font-size: 14px; font-weight: 600; color: var(--navy-900);">Edit Article, SEO & GEO</summary>
                    <form method="POST" action="{{ route('content.journal.update', $post) }}" style="display: grid; gap: 12px; margin-top: 12px;">
                        @csrf
                        @method('PUT')
                        <div>
                            <label class="field-label" style="font-size: 12px;">Title</label>
                            <input class="field-light" name="title" value="{{ $post->title }}" required>
                        </div>
                        <div>
                            <label class="field-label" style="font-size: 12px;">Excerpt</label>
                            <textarea class="field-light" name="excerpt" rows="2">{{ $post->excerpt }}</textarea>
                        </div>
                        <div>
                            <label class="field-label" style="font-size: 12px;">Body</label>
                            <textarea class="field-light" name="body" rows="4" required>{{ $post->body }}</textarea>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label class="field-label" style="font-size: 12px;">SEO Title</label>
                                <input class="field-light" name="seo_title" value="{{ $post->seo_title }}">
                            </div>
                            <div>
                                <label class="field-label" style="font-size: 12px;">SEO Keywords</label>
                                <input class="field-light" name="seo_keywords" value="{{ $post->seo_keywords }}">
                            </div>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px;">
                            <div>
                                <label class="field-label" style="font-size: 12px;">GEO Region</label>
                                <input class="field-light" name="geo_region" value="{{ $post->geo_region }}">
                            </div>
                            <div>
                                <label class="field-label" style="font-size: 12px;">GEO Placename</label>
                                <input class="field-light" name="geo_placename" value="{{ $post->geo_placename }}">
                            </div>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-navy btn-sm">Save changes</button>
                        </div>
                    </form>
                </details>
            </div>
        @empty
            <div class="card-light">
                <p style="color: var(--slate-600); margin: 0;">No journal posts found.</p>
            </div>
        @endforelse

        @if ($posts->hasPages())
            <div style="margin-top: 24px;">{{ $posts->links() }}</div>
        @endif
    </div>
</div>
@endsection
