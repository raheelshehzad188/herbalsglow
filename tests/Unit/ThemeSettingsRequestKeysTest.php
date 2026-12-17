<?php

namespace Tests\Unit;

use App\Support\ThemeSettings;
use PHPUnit\Framework\TestCase;

class ThemeSettingsRequestKeysTest extends TestCase
{
    public function test_form_name_replaces_dots_with_double_underscores(): void
    {
        $this->assertSame('hero__enabled', ThemeSettings::formName('hero.enabled'));
        $this->assertSame('home1__banner1_subtitle', ThemeSettings::formName('home1.banner1_subtitle'));
    }

    public function test_normalize_maps_php_mangled_and_safe_keys(): void
    {
        $keys = ['hero.enabled', 'home1.banner1_subtitle', 'layout.home_layout'];

        $fromPhp = ThemeSettings::normalizeRequestKeys([
            'hero_enabled' => '1',
            'home1_banner1_subtitle' => 'Hello',
            'layout_home_layout' => '2',
        ], $keys);

        $this->assertSame('1', $fromPhp['hero.enabled']);
        $this->assertSame('Hello', $fromPhp['home1.banner1_subtitle']);
        $this->assertSame('2', $fromPhp['layout.home_layout']);

        $fromSafe = ThemeSettings::normalizeRequestKeys([
            'hero__enabled' => '0',
            'home1__banner1_subtitle' => 'Hi',
            'layout__home_layout' => '1',
        ], $keys);

        $this->assertSame('0', $fromSafe['hero.enabled']);
        $this->assertSame('Hi', $fromSafe['home1.banner1_subtitle']);
        $this->assertSame('1', $fromSafe['layout.home_layout']);
    }
}
