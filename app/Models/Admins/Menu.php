<?php

namespace App\Models\Admins;

use App\Models\Concerns\BelongsToStore;
use Illuminate\Database\Eloquent\Model;

class Menu extends Model
{
    use BelongsToStore;

    protected $table = 'menus';

    protected $fillable = [
        'store_id',
        'name',
        'location',
        'status',
    ];

    public function items()
    {
        return $this->hasMany(MenuItem::class, 'menu_id')->orderBy('sort')->orderBy('id');
    }

    public function rootItems()
    {
        return $this->items()->where(function ($q) {
            $q->whereNull('parent_id')->orWhere('parent_id', 0);
        });
    }
}
