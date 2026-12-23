<?php

namespace App\Http\Controllers\Account;

use App\Http\Controllers\Controller;
use App\Models\JournalPost;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class JournalController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('account.journal.index', [
            'posts' => JournalPost::query()
                ->where('user_id', $user->id)
                ->latest()
                ->paginate(15),
        ]);
    }

    public function create(Request $request): View
    {
        return view('account.journal.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();

        $data = $request->validate([
            'title' => ['required', 'string', 'max:190'],
            'excerpt' => ['nullable', 'string', 'max:300'],
            'body' => ['required', 'string'],
            'seo_title' => ['nullable', 'string', 'max:190'],
            'seo_description' => ['nullable', 'string', 'max:190'],
            'seo_keywords' => ['nullable', 'string', 'max:190'],
            'geo_region' => ['nullable', 'string', 'max:100'],
            'geo_placename' => ['nullable', 'string', 'max:100'],
            'published_at' => ['nullable', 'date'],
        ]);

        JournalPost::query()->create([
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['title']),
            'excerpt' => $data['excerpt'] ?? null,
            'body' => $data['body'],
            'seo_title' => $data['seo_title'] ?? null,
            'seo_description' => $data['seo_description'] ?? null,
            'seo_keywords' => $data['seo_keywords'] ?? null,
            'geo_region' => $data['geo_region'] ?? null,
            'geo_placename' => $data['geo_placename'] ?? null,
            'published_at' => $data['published_at'] ?? now(),
            'user_id' => $user->id,
            'is_approved' => false,
            'is_active' => true,
        ]);

        return redirect()
            ->route('account.journal.index')
            ->with('status', 'Journal article submitted for admin approval.');
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'journal';
        $slug = $base;
        $suffix = 2;

        while (JournalPost::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
