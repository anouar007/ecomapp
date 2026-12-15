<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class HeroSliderController extends Controller
{
    public function index()
    {
        $slides = Banner::where('position', 'main_hero')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        return view('hero-slides.index', compact('slides'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'subtitle'    => 'nullable|string|max:120',
            'description' => 'nullable|string|max:1000',
            'button_text' => 'nullable|string|max:80',
            'link'        => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer|min:0',
            'status'      => 'required|in:active,inactive',
            'image'       => 'nullable|image|max:4096',
            'image_url'   => 'nullable|url|max:500',
        ]);

        $imagePath = $validated['image_url'] ?? null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('banners', 'public');
        }

        Banner::create([
            'title'       => $validated['title'],
            'subtitle'    => $validated['subtitle'] ?? null,
            'description' => $validated['description'] ?? null,
            'button_text' => $validated['button_text'] ?? null,
            'link'        => $validated['link'] ?? null,
            'image'       => $imagePath,
            'position'    => 'main_hero',
            'status'      => $validated['status'],
            'sort_order'  => $validated['sort_order'] ?? 0,
        ]);

        return back()->with('success', 'Hero slide added successfully.');
    }

    public function update(Request $request, Banner $banner)
    {
        $validated = $request->validate([
            'title'       => 'required|string|max:255',
            'subtitle'    => 'nullable|string|max:120',
            'description' => 'nullable|string|max:1000',
            'button_text' => 'nullable|string|max:80',
            'link'        => 'nullable|string|max:255',
            'sort_order'  => 'nullable|integer|min:0',
            'status'      => 'required|in:active,inactive',
            'image'       => 'nullable|image|max:4096',
            'image_url'   => 'nullable|url|max:500',
        ]);

        $imagePath = $banner->image;
        if ($request->hasFile('image')) {
            $this->deleteLocalImage($banner->image);
            $imagePath = $request->file('image')->store('banners', 'public');
        } elseif (!empty($validated['image_url'])) {
            $this->deleteLocalImage($banner->image);
            $imagePath = $validated['image_url'];
        }

        $banner->update([
            'title'       => $validated['title'],
            'subtitle'    => $validated['subtitle'] ?? null,
            'description' => $validated['description'] ?? null,
            'button_text' => $validated['button_text'] ?? null,
            'link'        => $validated['link'] ?? null,
            'image'       => $imagePath,
            'status'      => $validated['status'],
            'sort_order'  => $validated['sort_order'] ?? 0,
        ]);

        return back()->with('success', 'Hero slide updated successfully.');
    }

    public function destroy(Banner $banner)
    {
        $this->deleteLocalImage($banner->image);
        $banner->delete();

        return back()->with('success', 'Hero slide deleted.');
    }

    public function toggle(Banner $banner)
    {
        $banner->update([
            'status' => $banner->status === 'active' ? 'inactive' : 'active',
        ]);

        return back()->with('success', 'Slide status updated.');
    }

    private function deleteLocalImage(?string $path): void
    {
        if ($path && !Str::startsWith($path, ['http://', 'https://']) && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
