<?php

namespace Tests\Unit;

use App\Domain\Billing\GstCalculator;
use PHPUnit\Framework\TestCase;

class GstCalculatorTest extends TestCase
{
    public function test_starter_monthly_example_from_brief(): void
    {
        $r = GstCalculator::fromInclusive(79900, 1800, true);
        $this->assertSame(67712, $r['taxable']);
        $this->assertSame(12188, $r['gst']);
        $this->assertSame(79900, $r['inclusive']);
        $this->assertSame($r['gst'], $r['cgst'] + $r['sgst']);
    }

    public function test_inter_state_uses_igst(): void
    {
        $r = GstCalculator::fromInclusive(2999000, 1800, false);
        $this->assertSame(0, $r['cgst'] + $r['sgst']);
        $this->assertSame($r['gst'], $r['igst']);
        $this->assertSame(2999000, $r['taxable'] + $r['igst']);
    }

    public function test_never_adds_gst_on_top_of_inclusive_price(): void
    {
        foreach ([79900, 449900, 799000, 149900, 849900, 1499000, 299900, 1699900, 2999000] as $p) {
            $this->assertSame($p, GstCalculator::fromInclusive($p, 1800, true)['inclusive']);
        }
    }

    public function test_money_parsing_and_formatting(): void
    {
        $this->assertSame(79900, GstCalculator::toPaise('799.00'));
        $this->assertSame(79950, GstCalculator::toPaise('799.5'));
        $this->assertSame('677.12', GstCalculator::format(67712));
        $this->expectException(\InvalidArgumentException::class);
        GstCalculator::toPaise('7,99');
    }
}
