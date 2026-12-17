<?php

namespace App\Support;

use App\Models\Admins\Setting;
use App\Models\Store;
use App\Models\ThemeCustomization;
use Illuminate\Support\Facades\Schema;

class ThemeSettings
{
    public static function assignedThemeId(?Store $store = null): int
    {
        $store = $store ?: CurrentStore::get() ?: StoreContext::store();
        $theme = $store ? (int) $store->active_theme : 0;
        if ($theme && in_array($theme, storefront_theme_ids(), true)) {
            return $theme;
        }
        $setting = self::settingRow($store);
        $fromSetting = (int) ($setting->active_theme ?? 0);
        return in_array($fromSetting, storefront_theme_ids(), true) ? $fromSetting : 3;
    }

    public static function schema(?Store $store = null): array
    {
        return ThemeRegistry::schema(self::assignedThemeId($store));
    }

    public static function values(?Store $store = null): array
    {
        $store = $store ?: CurrentStore::get() ?: StoreContext::store();
        $themeId = self::assignedThemeId($store);
        $fields = ThemeRegistry::fields($themeId);
        $defaults = [];
        foreach ($fields as $key => $field) {
            $defaults[$key] = $field['default'] ?? null;
        }

        $setting = self::settingRow($store);
        foreach ($fields as $key => $field) {
            $column = $field['maps_to'] ?? null;
            if ($column && $setting && isset($setting->{$column}) && $setting->{$column} !== null && $setting->{$column} !== '') {
                $defaults[$key] = $setting->{$column};
            }
        }

        $stored = [];
        if ($store && Schema::hasTable('theme_customizations')) {
            $row = ThemeCustomization::where('store_id', $store->id)->where('theme_id', $themeId)->first();
            if ($row && is_array($row->values)) {
                $stored = $row->values;
            }
        }

        $merged = array_merge($defaults, array_intersect_key($stored, $fields));
        foreach ($fields as $key => $field) {
            $type = $field['type'] ?? '';
            if ($type === 'boolean') {
                $merged[$key] = filter_var($merged[$key] ?? false, FILTER_VALIDATE_BOOLEAN);
            } elseif ($type === 'repeater') {
                $merged[$key] = self::normalizeRepeater($merged[$key] ?? ($field['default'] ?? []), $field);
            }
        }
        return $merged;
    }

    public static function get(string $key, $default = null, ?Store $store = null)
    {
        $values = self::values($store);
        return array_key_exists($key, $values) ? $values[$key] : $default;
    }

    public static function save(array $input, ?Store $store = null, array $files = []): void
    {
        $store = $store ?: StoreContext::store();
        if (!$store) {
            return;
        }

        $themeId = self::assignedThemeId($store);
        $fields = ThemeRegistry::fields($themeId);
        $custom = [];
        $setting = self::settingRow($store);
        $input = self::normalizeRequestKeys($input, array_keys($fields));
        $files = self::normalizeRequestKeys($files, array_keys($fields));

        foreach ($fields as $key => $field) {
            $type = $field['type'] ?? 'text';
            if ($type === 'image') {
                $file = $files[$key] ?? null;
                if ($file && method_exists($file, 'isValid') && $file->isValid()) {
                    $dir = public_path('img/theme/' . $store->id);
                    if (!is_dir($dir)) {
                        @mkdir($dir, 0755, true);
                    }
                    $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                    if (!in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true)) {
                        $ext = 'jpg';
                    }
                    $name = preg_replace('/[^a-z0-9_\-]+/i', '-', str_replace('.', '-', $key)) . '-' . time() . '.' . $ext;
                    $file->move($dir, $name);
                    $posted = 'img/theme/' . $store->id . '/' . $name;
                } else {
                    // Keep previous upload when no new file is chosen.
                    continue;
                }
            } elseif ($type === 'boolean') {
                $raw = array_key_exists($key, $input) ? $input[$key] : '0';
                $posted = !in_array((string) $raw, ['0', 'false', ''], true);
            } elseif ($type === 'repeater') {
                if (!array_key_exists($key, $input)) {
                    continue;
                }
                $posted = self::normalizeRepeater($input[$key], $field);
            } else {
                if (!array_key_exists($key, $input)) {
                    continue;
                }
                $posted = $input[$key];
            }
            $column = $field['maps_to'] ?? null;
            if ($column === 'home_layout') {
                $posted = (int) $posted;
            }
            if ($column && $setting && Schema::hasColumn('setting', $column)) {
                $setting->{$column} = $posted;
            } else {
                $custom[$key] = $posted;
            }
        }

        if ($setting) {
            $setting->save();
        }

        if (!Schema::hasTable('theme_customizations')) {
            return;
        }

        $row = ThemeCustomization::firstOrNew([
            'store_id' => $store->id,
            'theme_id' => $themeId,
        ]);
        $prev = is_array($row->values) ? $row->values : [];
        // Preserve existing image paths for keys not re-uploaded.
        foreach ($fields as $key => $field) {
            if (($field['type'] ?? '') === 'image' && !array_key_exists($key, $custom) && isset($prev[$key])) {
                $custom[$key] = $prev[$key];
            }
        }
        $row->values = array_merge($prev, $custom);
        $row->save();
    }

    /**
     * PHP converts dots in request names to underscores (hero.enabled → hero_enabled).
     * Forms may also post dotted keys as hero__enabled. Map everything back to schema keys.
     */
    public static function normalizeRequestKeys(array $input, array $fieldKeys): array
    {
        if ($input === []) {
            return [];
        }

        $out = [];
        foreach ($fieldKeys as $key) {
            if (array_key_exists($key, $input)) {
                $out[$key] = $input[$key];
                continue;
            }
            $phpMangled = str_replace('.', '_', $key);
            if (array_key_exists($phpMangled, $input)) {
                $out[$key] = $input[$phpMangled];
                continue;
            }
            $safe = str_replace('.', '__', $key);
            if (array_key_exists($safe, $input)) {
                $out[$key] = $input[$safe];
            }
        }

        return $out;
    }

    /** Safe HTML name for dotted setting keys (avoids PHP dot→underscore mangling). */
    public static function formName(string $key): string
    {
        return str_replace('.', '__', $key);
    }

    public static function normalizeRepeater($raw, array $field = []): array
    {
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($raw)) {
            return [];
        }

        $itemFields = $field['item_fields'] ?? [
            ['key' => 'icon'],
            ['key' => 'text'],
        ];
        $keys = [];
        foreach ($itemFields as $f) {
            if (!empty($f['key'])) {
                $keys[] = (string) $f['key'];
            }
        }
        if ($keys === []) {
            $keys = ['icon', 'text'];
        }

        $rows = [];
        foreach ($raw as $row) {
            if (!is_array($row)) {
                continue;
            }
            $out = [];
            $hasValue = false;
            foreach ($keys as $k) {
                $v = trim((string) ($row[$k] ?? ''));
                $out[$k] = $v;
                if ($v !== '') {
                    $hasValue = true;
                }
            }
            if ($hasValue) {
                $rows[] = $out;
            }
        }

        return array_values($rows);
    }

    private static function settingRow(?Store $store): ?Setting
    {
        if ($store && Schema::hasColumn('setting', 'store_id')) {
            return Setting::where('store_id', $store->id)->orderBy('id')->first();
        }
        return Setting::orderBy('id')->first();
    }
}
