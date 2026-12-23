@extends('layouts.panel', ['title' => 'Submit Journal Article'])

@section('content')
<header style="margin-bottom: 32px;">
    <a href="{{ route('account.journal.index') }}" class="link-claret" style="font-size: 14px;">← Back to my articles</a>
    <h1 style="font-size: 32px; margin: 12px 0 8px;">Submit Journal Article</h1>
    <p style="color: var(--slate-600);">Write an essay, notice or club news article. Articles are SEO & GEO optimized and require club admin approval before appearing publicly.</p>
</header>

@if ($errors->any())
    <div role="alert" style="background: #FEEBEE; color: #C62828; padding: 14px 18px; border-radius: 4px; margin-bottom: 24px; border-left: 4px solid #E53935;">
        <ul style="margin: 0 0 0 18px;">@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
    </div>
@endif

<div class="card-light">
    <form method="POST" action="{{ route('account.journal.store') }}" style="display: grid; gap: 16px;">
        @csrf
        <div>
            <label class="field-label" for="title">Article Title *</label>
            <input class="field-light" id="title" name="title" value="{{ old('title') }}" required placeholder="e.g. Winter Gatherings at Charlton">
        </div>

        <div>
            <label class="field-label" for="excerpt">Excerpt / Summary</label>
            <textarea class="field-light" id="excerpt" name="excerpt" rows="2" placeholder="Brief summary for listings...">{{ old('excerpt') }}</textarea>
        </div>

        <div>
            <label class="field-label" for="body">Article Body (Markdown/HTML) *</label>
            <textarea class="field-light" id="body" name="body" rows="8" required placeholder="Write your full article here...">{{ old('body') }}</textarea>
        </div>

        <div style="border-top: 1px solid #E2D9C2; padding-top: 16px;">
            <h3 style="font-size: 18px; margin: 0 0 12px; color: var(--navy-900);">SEO & GEO Optimization</h3>
            <p style="font-size: 13px; color: var(--slate-600); margin-bottom: 16px;">Optimize your article for search engines and local club discovery.</p>
            
            <div style="display: grid; gap: 16px;">
                <div>
                    <label class="field-label" for="seo_title">SEO Title</label>
                    <input class="field-light" id="seo_title" name="seo_title" value="{{ old('seo_title') }}" placeholder="Custom title for search results">
                </div>
                <div>
                    <label class="field-label" for="seo_description">SEO Description</label>
                    <input class="field-light" id="seo_description" name="seo_description" value="{{ old('seo_description') }}" placeholder="Meta description for search engines">
                </div>
                <div>
                    <label class="field-label" for="seo_keywords">SEO Keywords</label>
                    <input class="field-light" id="seo_keywords" name="seo_keywords" value="{{ old('seo_keywords', 'exclusive club, london, members journal') }}" placeholder="comma separated keywords">
                </div>
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px;">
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
        </div>

        <div>
            <button type="submit" class="btn btn-navy">Submit for approval</button>
        </div>
    </form>
</div>
@endsection
