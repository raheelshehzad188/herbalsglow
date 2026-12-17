<?php

namespace App\Models\Admins;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Collection extends Model
{
    use HasFactory, BelongsToStore;

    protected $table = 'collections';

    protected $fillable = [
        'store_id',
        'name',
        'slug',
        'status',
        'image',
        'short_description',
        'sort',
        'home_sort',
        'show_on_home',
        'shopify_collection_id',
        'shopify_handle',
    ];
}
