<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Documents CTR display conversion: Google returns ctr as a decimal (0.052 = 5.2%).
 */
class GoogleSearchConsoleCtrFormatTest extends TestCase
{
    public function test_decimal_ctr_converts_to_percent(): void
    {
        $ctr = 0.052;
        $percent = round($ctr * 100, 2);
        $this->assertSame(5.2, $percent);
    }

    public function test_zero_ctr(): void
    {
        $this->assertSame(0.0, round(0 * 100, 2));
    }

    public function test_high_ctr(): void
    {
        $this->assertSame(12.34, round(0.1234 * 100, 2));
    }
}
