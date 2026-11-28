<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use App\Services\DataProcessing\StandardizationService;

class StandardizationServiceTest extends CIUnitTestCase
{
    public function testStandardizeCategory()
    {
        $service = new StandardizationService();

        $this->assertSame(
            'Anak',
            $service->standardize('anak', 'penerima')
        );

        $this->assertSame(
            'Lansia',
            $service->standardize('lansia', 'penerima')
        );

        $this->assertSame(
            'Gambiran',
            $service->standardize('GAMBIRAN', 'kecamatan')
        );

        $this->assertSame(
            'Laki-laki',
            $service->standardize('L', 'jenis_kelamin')
        );

        $this->assertSame(
            'Diploma',
            $service->standardize('D3', 'pendidikan')
        );
    }

    public function testUnknownValueIsPreserved()
    {
        $service = new StandardizationService();

        $this->assertSame(
            'Kategori Baru',
            $service->standardize('Kategori Baru', 'penerima')
        );
    }
}
