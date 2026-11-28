<?php

namespace Tests\Unit;

use CodeIgniter\Test\CIUnitTestCase;
use App\Services\DataProcessing\ValidationService;

class ValidationServiceTest extends CIUnitTestCase
{
    public function testValidateNumeric()
    {
        $service = new ValidationService();

        // Nilai negatif
        $result = $service->validateNumeric(-10);
        $this->assertContains('Nilai Negatif', $result);

        // Nilai desimal
        $result = $service->validateNumeric(45.5);
        $this->assertContains('Nilai Desimal', $result);

        // Nilai kosong
        $result = $service->validateNumeric(null);
        $this->assertContains('Missing Value', $result);

        // Nilai valid
        $result = $service->validateNumeric(100);
        $this->assertEmpty($result);
    }

    public function testValidatePenerima()
    {
        $service = new ValidationService();

        $data = [
            'Kategori Penerima Manfaat' => 'Anak',
            'Jumlah Penerima' => 100
        ];

        $result = $service->validatePenerima($data);

        $this->assertSame('Valid', $result['status']);
        $this->assertEmpty($result['issues']);
    }

    public function testValidatePelayanan()
    {
        $service = new ValidationService();

        $data = [
            'Jumlah Permohonan' => 100,
            'Jumlah Selesai' => 80,
            'Jumlah Dalam Proses' => 20
        ];

        $result = $service->validatePelayanan($data);

        $this->assertSame('Valid', $result['status']);
        $this->assertEmpty($result['issues']);
    }

    public function testPelayananTidakKonsisten()
    {
        $service = new ValidationService();

        $data = [
            'Jumlah Permohonan' => 100,
            'Jumlah Selesai' => 80,
            'Jumlah Dalam Proses' => 10
        ];

        $result = $service->validatePelayanan($data);

        $this->assertSame(
            'Perlu Diperiksa',
            $result['status']
        );

        $this->assertContains(
            'Jumlah Permohonan Tidak Sesuai',
            $result['issues']
        );
    }

   public function testValidateSKM()
{
    $service = new ValidationService();

    $data = [];

    for ($i = 1; $i <= 9; $i++) {
        $data['U' . $i] = 4;
    }

    $result = $service->validateSKM($data);

    $this->assertSame('Valid', $result['status']);
    $this->assertEmpty($result['issues']);
}


public function testValidasiDuaPemeriksaanKonsistensiPelayanan(): void
{
    $service = new \App\Services\DataProcessing\ValidationService();

    // Kasus 1: jumlah sesuai.
    $sesuai = $service->validatePelayanan([
        'Jumlah Permohonan' => 100,
        'Jumlah Selesai' => 60,
        'Jumlah Dalam Proses' => 40,
    ]);

    $this->assertSame(
        'Sesuai',
        $sesuai['status_konsistensi']
    );

    $this->assertSame(
        'Konsisten',
        $sesuai['status_konsistensi_lanjutan']
    );

    // Kasus 2: total status kurang dari permohonan.
    $kurang = $service->validatePelayanan([
        'Jumlah Permohonan' => 100,
        'Jumlah Selesai' => 60,
        'Jumlah Dalam Proses' => 30,
    ]);

    $this->assertSame(
        'Tidak sesuai',
        $kurang['status_konsistensi']
    );

    $this->assertSame(
        'Konsisten',
        $kurang['status_konsistensi_lanjutan']
    );

    // Kasus 3: total status melebihi permohonan.
    $lebih = $service->validatePelayanan([
        'Jumlah Permohonan' => 100,
        'Jumlah Selesai' => 110,
        'Jumlah Dalam Proses' => 0,
    ]);

    $this->assertSame(
        'Tidak sesuai',
        $lebih['status_konsistensi']
    );

    $this->assertSame(
        'Total Status Melebihi Permohonan',
        $lebih['status_konsistensi_lanjutan']
    );

    // Kasus 4: ada nilai kosong.
    $kosong = $service->validatePelayanan([
        'Jumlah Permohonan' => null,
        'Jumlah Selesai' => 60,
        'Jumlah Dalam Proses' => 40,
    ]);

    $this->assertSame(
        'Tidak dapat diperiksa',
        $kosong['status_konsistensi']
    );

    $this->assertSame(
        'Data Tidak Lengkap',
        $kosong['status_konsistensi_lanjutan']
    );
}


}