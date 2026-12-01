<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use App\Services\DataProcessing\PelayananProcessingService;

class PelayananProcessingServiceTest extends CIUnitTestCase
{
    public function testProcessRow()
    {
        $service = new PelayananProcessingService();

        $data = [
            'Periode' => 'Januari-2026',
            'Layanan' => 'Bantuan Sosial',
            'Bidang' => 'Pemberdayaan dan rehabilitasi sosial',
            'Kecamatan' => 'GAMBIRAN',
            'Jumlah Permohonan' => '100',
            'Jumlah Selesai' => '80',
            'Jumlah Dalam Proses' => '20',
        ];

        $result = $service->processRow($data);

        $this->assertSame(
            'Januari',
            $result['periode']['bulan']
        );

        $this->assertSame(
            2026,
            $result['periode']['tahun']
        );

        $this->assertSame(
            100,
            $result['perhitungan']['total_berdasarkan_status']
        );

        $this->assertSame(
            80.0,
            $result['perhitungan']['persentase_penyelesaian']
        );

        $this->assertSame(
            'Valid',
            $result['validasi']['status']
        );
    }


public function testProcessExcelFormat()
{
    $service = new PelayananProcessingService();

    // Contoh satu baris dari DATA DUMMY PELAYANAN.xlsx
    $data = [
        'Periode' => 'Januari 2024',
        'Nama Layanan' => 'Pelayanan Surat Pernyataan Miskin (SPM) Online',
        'Kecamatan' => 'Pesanggaran',
        'Bidang' => 'Perlindungan dan jaminan sosial',
        'Jumlah' => 75,
        'Selesai' => 41,
        'Proses' => 34,
    ];

    $result = $service->processRow($data);

    // Memastikan kolom sudah disesuaikan.
    $this->assertArrayHasKey(
        'Jumlah Permohonan',
        $result['data']
    );

    $this->assertArrayHasKey(
        'Jumlah Selesai',
        $result['data']
    );

    $this->assertArrayHasKey(
        'Jumlah Dalam Proses',
        $result['data']
    );

    // Memastikan nilai tetap benar.
    $this->assertSame(
        75,
        $result['data']['Jumlah Permohonan']
    );

    $this->assertSame(
        41,
        $result['data']['Jumlah Selesai']
    );

    $this->assertSame(
        34,
        $result['data']['Jumlah Dalam Proses']
    );

    // Memastikan hasil perhitungan.
    $this->assertSame(
        75,
        $result['perhitungan']['total_berdasarkan_status']
    );

    $this->assertEqualsWithDelta(
    54.6666666667,
    $result['perhitungan']['persentase_penyelesaian'],
    0.000000001
);

    // Memastikan validasi.
    $this->assertSame(
        'Valid',
        $result['validasi']['status']
    );
}


public function testProcessRowsMenghapusDuplikasiSetelahCleaning(): void
{
    $service = new \App\Services\DataProcessing\PelayananProcessingService();

    $rows = [
        [
            'Periode' => 'Januari 2026',
            'Nama Layanan' => 'Layanan A',
            'Kecamatan' => 'Gambiran',
            'Bidang' => 'Perlindungan dan jaminan sosial',
            'Jumlah' => 100,
            'Selesai' => 60,
            'Proses' => 40,
        ],
        [
            'Periode' => 'Januari 2026',
            'Nama Layanan' => 'Layanan A',
            'Kecamatan' => 'Gambiran',
            'Bidang' => 'Perlindungan dan jaminan sosial',
            'Jumlah' => 100,
            'Selesai' => 60,
            'Proses' => 40,
        ],
        [
            'Periode' => 'Januari 2026',
            'Nama Layanan' => 'Layanan B',
            'Kecamatan' => 'Gambiran',
            'Bidang' => 'Perlindungan dan jaminan sosial',
            'Jumlah' => 80,
            'Selesai' => 50,
            'Proses' => 30,
        ],
    ];

    $results = $service->processRows($rows);

    $this->assertCount(2, $results);

    $this->assertSame(
        'Layanan A',
        $results[0]['data']['Nama Layanan']
    );

    $this->assertSame(
        'Layanan B',
        $results[1]['data']['Nama Layanan']
    );
}


}
