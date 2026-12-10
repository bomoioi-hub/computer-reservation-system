<?php

namespace Tests\Unit;

use App\Domain\Support\Money;
use App\Support\SvgSanitizer;
use PHPUnit\Framework\TestCase;

class MoneyAndNumberTest extends TestCase
{
    public function test_money_arithmetic_has_no_float_drift(): void
    {
        $this->assertSame('0.30', Money::add('0.1', '0.2'));
        $this->assertSame('33.33', Money::percent('333.33', 10));
        $this->assertSame(-1, Money::cmp('10.00', '10.01'));
        $this->assertSame('0.00', Money::max0('-5'));
    }

    public function test_svg_sanitizer_rejects_entities(): void
    {
        $this->assertNull(SvgSanitizer::sanitize('<!DOCTYPE svg [<!ENTITY x SYSTEM "file:///etc/passwd">]><svg>&x;</svg>'));
        $this->assertNull(SvgSanitizer::sanitize('<html></html>'));
    }
}
