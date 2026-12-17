<?php

namespace App\Models;

use App\Support\CardImage;
use Illuminate\Database\Eloquent\Model;

class Banner extends Model
{
    /** Where a banner can go on the home page, with the best image size for each. */
    public const POSITIONS = [
        'main_hero'   => ['Big slider', '1600 × 950 px'],
        'side_top'    => ['Small banner 1 (top)', '800 × 300 px'],
        'side_bottom' => ['Small banner 2 (middle)', '800 × 300 px'],
        'wide_middle' => ['Small banner 3 (bottom)', '800 × 300 px'],
    ];

    protected $fillable = [
        'title',
        'image',
        'link',
        'position',
        'status',
        'sort_order'
    ];

    public function getImageUrlAttribute(): ?string
    {
        if (!$this->image || preg_match('#^https?://#i', $this->image)) {
            return $this->image;
        }

        return CardImage::fit($this->image, 1600)
            ?? asset(str_starts_with($this->image, 'images/') ? $this->image : 'storage/' . $this->image);
    }

    /** The link as an address that also works when the site is in a sub-folder. */
    public function getHrefAttribute(): ?string
    {
        return $this->link && str_starts_with($this->link, '/') ? url($this->link) : $this->link;
    }
}
