<?php

namespace Tests\Unit;

use Tests\TestCase;

class MoneyFormatTest extends TestCase
{
    public function test_formats_whole_rupees_with_symbol(): void
    {
        $this->assertSame('Rs. 14,500', rs(14500));
    }

    public function test_formats_without_symbol(): void
    {
        $this->assertSame('1,234,567', rs(1234567, symbol: false));
    }

    public function test_formats_negative_amounts_with_a_minus_sign(): void
    {
        $this->assertSame('−Rs. 550', rs(-550));
    }
}
