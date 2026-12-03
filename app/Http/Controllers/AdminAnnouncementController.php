<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AdminAnnouncementController extends Controller
{
    public function create(): View
    {
        $categories = Announcement::CATEGORIES;

        return view('admin.announcements.create', compact('categories'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(Announcement::CATEGORIES)],
            'content' => ['required', 'string', 'min:10'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_published' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Judul pengumuman wajib diisi.',
            'category.required' => 'Kategori pengumuman wajib dipilih.',
            'content.required' => 'Isi pengumuman wajib diisi.',
            'content.min' => 'Isi pengumuman minimal 10 karakter.',
            'image.image' => 'File pengumuman harus berupa gambar.',
            'image.mimes' => 'Gambar pengumuman harus berformat JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar pengumuman maksimal 2 MB.',
        ]);

        $isPublished = $request->boolean('is_published');
        $image = $request->file('image');
        $imagePath = $image?->store('announcements', 'public');

        if ($image && ! $imagePath) {
            return back()
                ->withErrors(['image' => 'Gambar pengumuman gagal disimpan.'])
                ->withInput();
        }

        Announcement::create([
            'user_id' => $request->user()->id,
            'title' => $validated['title'],
            'category' => $validated['category'],
            'content' => $validated['content'],
            'image_path' => $imagePath,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? now() : null,
        ]);

        return redirect()
            ->route('admin.dashboard', ['tab' => 'pengumuman'])
            ->with('success', 'Pengumuman baru berhasil ditambahkan.');
    }

    public function edit(Announcement $announcement): View
    {
        $categories = Announcement::CATEGORIES;

        return view('admin.announcements.edit', compact('announcement', 'categories'));
    }

    public function update(Request $request, Announcement $announcement): RedirectResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:160'],
            'category' => ['required', Rule::in(Announcement::CATEGORIES)],
            'content' => ['required', 'string', 'min:10'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'is_published' => ['nullable', 'boolean'],
        ], [
            'title.required' => 'Judul pengumuman wajib diisi.',
            'category.required' => 'Kategori pengumuman wajib dipilih.',
            'content.required' => 'Isi pengumuman wajib diisi.',
            'content.min' => 'Isi pengumuman minimal 10 karakter.',
            'image.image' => 'File pengumuman harus berupa gambar.',
            'image.mimes' => 'Gambar pengumuman harus berformat JPG, PNG, atau WebP.',
            'image.max' => 'Ukuran gambar pengumuman maksimal 2 MB.',
        ]);

        $isPublished = $request->boolean('is_published');
        $oldImagePath = $announcement->image_path;
        $image = $request->file('image');
        $newImagePath = $image?->store('announcements', 'public');

        if ($image && ! $newImagePath) {
            return back()
                ->withErrors(['image' => 'Gambar pengumuman gagal disimpan.'])
                ->withInput();
        }

        $announcement->update([
            'title' => $validated['title'],
            'category' => $validated['category'],
            'content' => $validated['content'],
            'image_path' => $newImagePath ?? $oldImagePath,
            'is_published' => $isPublished,
            'published_at' => $isPublished ? ($announcement->published_at ?? now()) : null,
        ]);

        if ($newImagePath && $oldImagePath) {
            Storage::disk('public')->delete($oldImagePath);
        }

        return redirect()
            ->route('admin.dashboard', ['tab' => 'pengumuman'])
            ->with('success', 'Pengumuman berhasil diperbarui.');
    }

    public function destroy(Announcement $announcement): RedirectResponse
    {
        $imagePath = $announcement->image_path;
        $announcement->delete();

        if ($imagePath) {
            Storage::disk('public')->delete($imagePath);
        }

        return redirect()
            ->route('admin.dashboard', ['tab' => 'pengumuman'])
            ->with('success', 'Pengumuman berhasil dihapus.');
    }
}
