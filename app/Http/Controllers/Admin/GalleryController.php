<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\GalleryAlbum;
use App\Models\GalleryPhoto;
use App\Services\StorageService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Str;

class GalleryController extends Controller
{
    public function __construct(private StorageService $storage) {}

    public function index(): View
    {
        return view('admin.gallery.index', [
            'albums' => GalleryAlbum::query()
                ->withCount('photos')
                ->with('coverPhoto')
                ->latest()
                ->get(),
        ]);
    }

    public function showAlbum(GalleryAlbum $album): View
    {
        return view('admin.gallery.show', [
            'album' => $album,
            'photos' => $album->photos()->reorder()->latest()->paginate(24),
        ]);
    }

    public function storeAlbum(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
            'visibility' => ['required', 'in:public,members_only'],
            'photos' => ['nullable', 'array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
        ]);

        $album = GalleryAlbum::query()->create([
            'name' => $data['name'],
            'description' => $data['description'] ?? null,
            'slug' => $this->uniqueSlug($data['name']),
        ]);

        $count = $this->storePhotos($album, $request->file('photos', []), $data['visibility']);

        return redirect()
            ->route('admin.gallery.albums.show', $album)
            ->with('status', $count > 0
                ? "Gallery created with {$count} ".Str::plural('photo', $count).'.'
                : 'Gallery created. Upload photos to show it on the website.');
    }

    public function updateAlbum(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        $album->update($data);

        return back()->with('status', 'Gallery details updated.');
    }

    public function destroyAlbum(GalleryAlbum $album): RedirectResponse
    {
        foreach ($album->photos()->get() as $photo) {
            $this->deletePhotoFiles($photo);
            $photo->delete();
        }

        $album->delete();

        return redirect()->route('admin.gallery.index')->with('status', 'Gallery deleted.');
    }

    public function upload(Request $request, GalleryAlbum $album): RedirectResponse
    {
        $request->validate([
            'photos' => ['required', 'array'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp', 'max:10240'],
            'visibility' => ['required', 'in:public,members_only'],
            'alt_text' => ['nullable', 'string', 'max:190'],
        ]);

        $count = $this->storePhotos(
            $album,
            $request->file('photos'),
            $request->input('visibility'),
            $request->input('alt_text'),
        );

        return back()->with('status', "{$count} ".Str::plural('photo', $count).' uploaded.');
    }

    public function updateVisibility(Request $request, GalleryPhoto $photo): RedirectResponse
    {
        $data = $request->validate(['visibility' => ['required', 'in:public,members_only']]);
        $photo->update($data);

        return back()->with('status', 'Photo visibility updated.');
    }

    public function destroyPhoto(GalleryPhoto $photo): RedirectResponse
    {
        $this->deletePhotoFiles($photo);
        $photo->delete();

        return back()->with('status', 'Photo deleted.');
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function storePhotos(GalleryAlbum $album, array $files, string $visibility, ?string $altText = null): int
    {
        foreach ($files as $file) {
            $stored = $this->storage->storeImage($file, 'gallery/'.$album->id);

            GalleryPhoto::query()->create([
                'gallery_album_id' => $album->id,
                'path' => $stored['path'],
                'thumbnail_path' => $stored['thumbnail'],
                'visibility' => $visibility,
                'alt_text' => $altText ?: $album->name,
                'title' => $album->name,
            ]);
        }

        return count($files);
    }

    private function deletePhotoFiles(GalleryPhoto $photo): void
    {
        $this->storage->delete($photo->path);
        $this->storage->delete($photo->thumbnail_path);
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'gallery';
        $slug = $base;
        $suffix = 2;

        while (GalleryAlbum::query()->where('slug', $slug)->exists()) {
            $slug = $base.'-'.$suffix++;
        }

        return $slug;
    }
}
