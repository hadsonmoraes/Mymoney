<?php

namespace Tests\Unit;

use App\Support\Money;
use PHPUnit\Framework\TestCase;

class MoneyTest extends TestCase
{
    public function test_parses_brazilian_format_with_thousands_and_decimal_comma(): void
    {
        $this->assertSame(1234.56, Money::parse('1.234,56'));
    }

    public function test_parses_decimal_comma_without_thousands(): void
    {
        $this->assertSame(1234.56, Money::parse('1234,56'));
    }

    public function test_parses_dot_decimal_without_mangling_it(): void
    {
        // Regressão: o parser antigo transformava "1234.56" em 123456
        $this->assertSame(1234.56, Money::parse('1234.56'));
        $this->assertSame(1234.5, Money::parse('1234.5'));
    }

    public function test_parses_en_us_format(): void
    {
        $this->assertSame(1234.56, Money::parse('1,234.56'));
    }

    public function test_parses_value_with_currency_symbol(): void
    {
        $this->assertSame(1234.56, Money::parse('R$ 1.234,56'));
    }

    public function test_parses_ambiguous_dot_as_brazilian_thousands(): void
    {
        $this->assertSame(1234.0, Money::parse('1.234'));
        $this->assertSame(1234567.89, Money::parse('1.234.567,89'));
    }

    public function test_returns_null_for_empty_or_non_numeric_values(): void
    {
        $this->assertNull(Money::parse(''));
        $this->assertNull(Money::parse('abc'));
        $this->assertNull(Money::parse(null));
    }

    public function test_formats_in_brazilian_standard(): void
    {
        $this->assertSame('1.234,56', Money::format(1234.56));
        $this->assertSame('0,50', Money::format('0.5'));
    }
}
