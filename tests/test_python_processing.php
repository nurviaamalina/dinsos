
<?php

use CodeIgniter\Boot;
use Config\Paths;
use App\Services\DataProcessing\PythonProcessingService;

// Menyiapkan direktori aplikasi seperti pada spark.
define('FCPATH', dirname(__DIR__) . DIRECTORY_SEPARATOR . 'public' . DIRECTORY_SEPARATOR);

chdir(FCPATH);

// Memuat konfigurasi path.
require FCPATH . '../app/Config/Paths.php';

$paths = new Paths();

// Memuat bootstrap CI4 versi baru.
require $paths->systemDirectory . '/Boot.php';

// Menjalankan bootstrap aplikasi.
Boot::bootSpark($paths);

try {
    echo "Memulai pengujian PythonProcessingService...\n\n";

    $service = new PythonProcessingService();

    $inputPath = ROOTPATH
        . 'python/data/RekapDataDinasSosial.xlsx';

    $result = $service->processWorkbook($inputPath);

    echo "PYTHON PROCESSING BERHASIL\n\n";

    echo "SUCCESS: ";
    var_export($result['success']);

    echo "\n\nDATASETS:\n";

    foreach ($result['datasets'] as $nama => $data) {
        $jumlahBaris = $result['summary'][$nama]['rows'] ?? 0;

        echo $nama . ': ' . $jumlahBaris . " baris\n";
    }

} catch (Throwable $e) {
    echo "\nPYTHON PROCESSING GAGAL\n";
    echo $e->getMessage() . "\n";
}
