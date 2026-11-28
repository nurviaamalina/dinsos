<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use App\Services\DataProcessing\NumericParserService;

class NumericParserServiceTest extends CIUnitTestCase
{
    public function testParseNumeric()
    {
        $service = new NumericParserService();

        $cases = [
            ['1.250', 1250, 'valid'],
            ['12.500', 12500, 'valid'],
            ['1.250.000', 1250000, 'valid'],
            ['2,000', null, 'review'],
            ['4,0', 4, 'valid'],
            ['45,5', 45.5, 'valid'],
            ['450 orang', 450, 'valid'],
            ['sekitar 300', null, 'review'],
            ['', null, 'missing'],
            ['tidak diketahui', null, 'invalid'],
        ];

        foreach ($cases as [$input, $expectedValue, $expectedStatus]) {
            $result = $service->parseNumeric($input);

            $this->assertSame(
                $expectedStatus,
                $result['status'],
                "Status salah untuk input: " . $input
            );

            $this->assertEquals(
                $expectedValue,
                $result['value'],
                "Hasil konversi salah untuk input: " . $input
            );
        }
    }
}
