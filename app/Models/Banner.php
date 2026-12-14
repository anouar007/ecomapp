<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class Banner extends Model
{
    protected $fillable = [
        'title',
        'subtitle',
        'description',
        'image',
        'link',
        'button_text',
        'position',
        'status',
        'sort_order',
    ];

    public function getImageUrlAttribute()
    {
        if (!$this->image) {
            return null;
        }
        if (Str::startsWith($this->image, ['http://', 'https://'])) {
            return $this->image;
        }
        if (Storage::disk('public')->exists($this->image)) {
            return asset('storage/' . $this->image);
        }
        if (Storage::exists($this->image)) {
            return Storage::url($this->image);
        }
        return asset($this->image);
    }

    public function getButtonUrlAttribute()
    {
        return $this->link;
    }
}
