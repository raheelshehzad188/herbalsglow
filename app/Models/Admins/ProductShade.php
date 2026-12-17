<?php

namespace App\Models\Admins;

use Illuminate\Database\Eloquent\Model;

class ProductShade extends Model
{
    protected $table = 'product_shades';

    protected $fillable = [
        'product_id',
        'name',
        'color_code',
        'image',
        'sort',
    ];
}
