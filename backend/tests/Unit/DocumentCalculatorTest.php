<?php

namespace Tests\Unit;

use App\Services\DocumentCalculator;
use PHPUnit\Framework\TestCase;

class DocumentCalculatorTest extends TestCase
{
    public function test_section_5_demonstration_example_calculates_exact_decimals(): void
    {
        $result = DocumentCalculator::calculate([
            ['name' => 'Web Development', 'quantity' => 1, 'unit_price' => 800.00, 'tax_rate' => 18],
            ['name' => 'Hosting', 'quantity' => 12, 'unit_price' => 10.00, 'tax_rate' => 18],
            ['name' => 'Maintenance', 'quantity' => 3, 'unit_price' => 60.00, 'tax_rate' => 18],
        ], 10);

        $this->assertSame('1100.00', $result['subtotal']);
        $this->assertSame('110.00', $result['discount_amount']);
        $this->assertSame('990.00', $result['net_total']);
        $this->assertSame('178.20', $result['tax_total']);
        $this->assertSame('1168.20', $result['total']);
    }
}
