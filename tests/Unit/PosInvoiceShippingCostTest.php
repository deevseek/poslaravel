<?php

namespace Tests\Unit;

use App\Support\DocumentTemplate;
use PHPUnit\Framework\TestCase;

class PosInvoiceShippingCostTest extends TestCase
{
    public function test_default_pos_invoice_displays_shipping_cost(): void
    {
        $html = DocumentTemplate::render(
            DocumentTemplate::defaultPosInvoiceTemplate(),
            ['shipping_cost' => '25.000']
        );

        $this->assertStringContainsString('Ongkir: Rp 25.000', $html);
        $this->assertStringNotContainsString('{{shipping_cost}}', $html);
    }
}
