<?php

namespace App\Http\Controllers;

use App\Models\Banner;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/**
 * The promo banners at the top of the home page: the big slider and the three
 * small ones beside it.
 */
class BannerController extends Controller
{
    public function index()
    {
        $banners = Banner::orderBy('position')->orderBy('sort_order')->orderByDesc('id')->get();

        return view('banners.index', ['banners' => $banners, 'positions' => Banner::POSITIONS]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title'      => ['nullable', 'string', 'max:255'],
            'image'      => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            // A page of this site or a full web address, nothing else (no "javascript:" links).
            'link'       => ['nullable', 'string', 'max:255', 'regex:#^(/(?!/)|https?://)\S*$#i'],
            'position'   => ['required', Rule::in(array_keys(Banner::POSITIONS))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ], [
            'link.regex' => 'The link must start with / (a page of your site) or http(s)://',
        ]);

        $data['image'] = $request->file('image')->store('banners', 'public');
        $data['sort_order'] = $data['sort_order'] ?? 0;
        $data['status'] = 'active';
        Banner::create($data);

        return back()->with('success', 'Banner added');
    }

    /** Show or hide a banner. */
    public function toggle(Banner $banner)
    {
        $banner->update(['status' => $banner->status === 'active' ? 'inactive' : 'active']);

        return back()->with('success', $banner->status === 'active' ? 'Banner shown' : 'Banner hidden');
    }

    public function destroy(Banner $banner)
    {
        if ($banner->image && str_starts_with($banner->image, 'banners/')) {
            Storage::disk('public')->delete($banner->image);
        }
        $banner->delete();

        return back()->with('success', 'Banner deleted');
    }
}
