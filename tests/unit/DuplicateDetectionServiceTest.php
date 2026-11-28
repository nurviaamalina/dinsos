<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use App\Services\DataProcessing\DuplicateDetectionService;

class DuplicateDetectionServiceTest extends CIUnitTestCase
{
    public function testRemoveDuplicates()
    {
        $service = new DuplicateDetectionService();

        $data = [
            [
                'kategori' => 'Anak',
                'jumlah' => 100
            ],
            [
                'kategori' => 'Lansia',
                'jumlah' => 50
            ],
            [
                'kategori' => 'Anak',
                'jumlah' => 100
            ]
        ];

        $result = $service->removeDuplicates($data);

        $this->assertCount(2, $result);

        $this->assertSame(1, $service->countDuplicates($data));
    }
}
