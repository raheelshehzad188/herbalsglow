<?php

namespace App\Models\Admins;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

class Testimonial extends Model
{
    use BelongsToStore;

    protected $table = 'testimonials';

    protected $fillable = [
        'store_id', 'name', 'city', 'text', 'stars', 'image', 'sort', 'status',
    ];
}
