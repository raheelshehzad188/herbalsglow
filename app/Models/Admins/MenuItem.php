<?php

namespace App\Models\Admins;

use Illuminate\Database\Eloquent\Model;

class MenuItem extends Model
{
    protected $table = 'menu_items';

    protected $fillable = [
        'menu_id',
        'parent_id',
        'title',
        'url',
        'type',
        'type_id',
        'target',
        'sort',
        'status',
    ];

    public function menu()
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }

    public function children()
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort')->orderBy('id');
    }

    public function parent()
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function resolveUrl(): string
    {
        $type = (string) ($this->type ?: 'custom');
        $id = (int) ($this->type_id ?? 0);

        try {
            if ($type === 'page' && $id && class_exists(Pages::class)) {
                $page = Pages::find($id);
                if ($page) {
                    return function_exists('page_url') ? page_url($page) : url('/' . ltrim((string) $page->slug, '/'));
                }
            }
            if ($type === 'category' && $id && class_exists(Category::class)) {
                $cat = Category::withoutStore()->find($id);
                if ($cat) {
                    return function_exists('category_url') ? category_url($cat) : url('/category/' . $cat->slug);
                }
            }
            if ($type === 'collection' && $id && class_exists(Collection::class)) {
                $col = Collection::withoutStore()->find($id);
                if ($col) {
                    return function_exists('collection_url') ? collection_url($col) : url('/collections/' . $col->slug);
                }
            }
        } catch (\Throwable $e) {
            // fall through to custom url
        }

        $url = trim((string) ($this->url ?? ''));
        if ($url === '' || $url === '#') {
            return '#';
        }
        if (preg_match('#^(https?:)?//#i', $url) || strpos($url, 'mailto:') === 0 || strpos($url, 'tel:') === 0) {
            return $url;
        }
        if ($url[0] === '#') {
            return $url;
        }

        return url('/' . ltrim($url, '/'));
    }

    public function getHrefAttribute(): string
    {
        return $this->resolveUrl();
    }
}
