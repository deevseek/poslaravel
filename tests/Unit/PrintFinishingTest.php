<?php

namespace Tests\Unit;

use App\Models\PrintFinishing;
use PHPUnit\Framework\TestCase;

class PrintFinishingTest extends TestCase
{
    public function test_extra_price_defaults_to_zero_when_null(): void
    {
        $finishing = new PrintFinishing([
            'name' => 'Mata Ayam',
            'extra_price' => null,
        ]);

        $this->assertSame(0, $finishing->getAttributes()['extra_price']);
    }

    public function test_extra_price_defaults_to_zero_when_empty_string(): void
    {
        $finishing = new PrintFinishing([
            'name' => 'Mata Ayam',
            'extra_price' => '',
        ]);

        $this->assertSame(0, $finishing->getAttributes()['extra_price']);
    }
}
