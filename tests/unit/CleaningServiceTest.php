<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use App\Services\DataProcessing\CleaningService;

class CleaningServiceTest extends CIUnitTestCase
{
    public function testCleanText()
    {
        $service = new CleaningService();

        $this->assertSame(
            'Anak',
            $service->cleanText('  Anak   ')
        );

        $this->assertSame(
            'Keluarga Penerima Manfaat',
            $service->cleanText(
                'Keluarga    Penerima Manfaat'
            )
        );

        $this->assertSame(
            'Banyuwangi',
            $service->cleanText('  Banyuwangi  ')
        );

        $this->assertSame(
            null,
            $service->cleanText(null)
        );

        $this->assertSame(
            1250,
            $service->cleanText(1250)
        );
    }

    public function testCleanRows()
    {
        $service = new CleaningService();

        $data = [
            [
                'kategori' => '  anak  ',
                'kecamatan' => ' GAMBIRAN ',
                'jumlah' => 100
            ],
            [
                'kategori' => 'lansia   ',
                'kecamatan' => '  SRONO',
                'jumlah' => 200
            ]
        ];

        $hasil = $service->cleanRows($data);

        $this->assertSame(
            'anak',
            $hasil[0]['kategori']
        );

        $this->assertSame(
            'GAMBIRAN',
            $hasil[0]['kecamatan']
        );

        $this->assertSame(
            100,
            $hasil[0]['jumlah']
        );

        $this->assertSame(
            'lansia',
            $hasil[1]['kategori']
        );
    }
}
