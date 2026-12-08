<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

final class HelpersTest extends TestCase
{
    public function test_format_kg(): void
    {
        $this->assertSame('1,50 kg', format_kg(1500));
    }
}
