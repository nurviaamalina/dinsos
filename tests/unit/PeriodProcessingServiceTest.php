<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use App\Services\DataProcessing\PeriodProcessingService;

class PeriodProcessingServiceTest extends CIUnitTestCase
{
    public function testStandardizePeriod()
    {
        $service = new PeriodProcessingService();

        $this->assertSame(
            'Januari 2026',
            $service->standardizePeriod('januari-2026')
        );

        $this->assertSame(
            'Februari 2026',
            $service->standardizePeriod('FEBRUARI/2026')
        );

        $this->assertSame(
            'Maret 2026',
            $service->standardizePeriod('  Maret   2026 ')
        );
    }

    public function testExtractPeriod()
    {
        $service = new PeriodProcessingService();

        $result = $service->extractPeriod('Januari 2026');

        $this->assertSame('Januari', $result['bulan']);
        $this->assertSame(2026, $result['tahun']);
        $this->assertSame(1, $result['nomor_bulan']);
        $this->assertSame('202601', $result['periode_id']);
    }

    public function testInvalidPeriod()
    {
        $service = new PeriodProcessingService();

        $result = $service->extractPeriod('2026');

        $this->assertNull($result['bulan']);
        $this->assertNull($result['tahun']);
        $this->assertNull($result['nomor_bulan']);
    }
}
