<?php

namespace App\Models;

use App\Models\Concerns\BelongsToRestaurant;
use App\Models\Concerns\HasImage;
use Illuminate\Database\Eloquent\Model;

class GalleryImage extends Model
{
    use BelongsToRestaurant, HasImage;

    protected $table = 'restaurant_gallery';

    protected $fillable = ['restaurant_id', 'image_path', 'caption', 'sort_order'];
}
