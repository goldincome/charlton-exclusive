@extends('layouts.panel', ['title' => 'My Journal Articles'])

@section('content')
<header style="margin-bottom: 32px; display: flex; justify-content: space-between; align-items: flex-start; gap: 16px; flex-wrap: wrap;">
    <div>
        <h1 style="font-size: 32px; margin: 0 0 8px;">My Journal Articles</h1>
        <p style="color: var(--slate-600); margin: 0;">Submit and manage your journal posts. Once approved by the club admin, your articles will appear on the public journal and home page.</p>
    </div>
    <div>
        <a href="{{ route('account.journal.create') }}" class="btn btn-navy">Submit new article</a>
    </div>
</header>

@if (session('status'))
    <div role="status" style="background: #E8F5E9; color: #1B5E20; padding: 14px 18px; border-radius: 4px; margin-bottom: 24px; border-left: 4px solid #43A047;">
        {{ session('status') }}
    </div>
@endif

<div class="card-light">
    @forelse ($posts as $post)
        <div style="padding: 16px 0; border-bottom: 1px solid #E2D9C2; display: flex; justify-content: space-between; align-items: center; gap: 16px; flex-wrap: wrap;">
            <div>
                <div style="display: flex; gap: 8px; align-items: center; margin-bottom: 4px;">
                    <h3 style="font-size: 18px; margin: 0;">{{ $post->title }}</h3>
                    @if ($post->is_approved)
                        <span class="badge" style="background: #E8F5E9; color: #1B5E20;">Approved & Published</span>
                    @else
                        <span class="badge" style="background: #FFF3E0; color: #E65100;">Pending Club Approval</span>
                    @endif
                </div>
                <p style="margin: 0; font-size: 13px; color: var(--slate-600);">
                    Submitted {{ $post->created_at->format('j M Y') }}
                    @if ($post->geo_placename) &middot; GEO: {{ $post->geo_placename }} @endif
                </p>
            </div>
            <div>
                @if ($post->is_approved)
                    <a href="{{ route('journal.show', $post->slug) }}" class="btn btn-line-dark btn-sm" target="_blank" rel="noopener">View article</a>
                @endif
            </div>
        </div>
    @empty
        <p style="color: var(--slate-600); margin: 0;">You have not submitted any journal articles yet.</p>
    @endforelse

    @if ($posts->hasPages())
        <div style="margin-top: 24px;">{{ $posts->links() }}</div>
    @endif
</div>
@endsection
