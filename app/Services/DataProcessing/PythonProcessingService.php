<?php

namespace App\Services\DataProcessing;

use RuntimeException;

class PythonProcessingService
{
    /**
     * Menjalankan notebook pengolahan dan mengembalikan hasil dalam bentuk array.
     */
    public function processWorkbook(string $inputPath, string $module = 'all'): array
    {
        $pythonBinary = env('python.binary', 'python');

        $runnerPath = ROOTPATH . env(
            'python.runner',
            'writable/python/ci4_notebook_runner.py'
        );

        $notebookPath = ROOTPATH . env(
            'python.notebook',
            'python/notebook/pengolahandata.ipynb'
        );

        $timeout = (int) env('python.timeout', 600);

        // Memastikan pilihan modul valid.
        if (! in_array($module, ['all', 'penerima', 'pelayanan', 'skm'], true)) {
            throw new RuntimeException(
                'Modul pengolahan tidak valid. Pilih all, penerima, pelayanan, atau skm.'
            );
        }

        // Memastikan file input tersedia dan dapat dibaca.
        if (! is_file($inputPath) || ! is_readable($inputPath)) {
            throw new RuntimeException(
                'File Excel input tidak ditemukan atau tidak dapat dibaca.'
            );
        }

        // Memastikan runner tersedia.
        if (! is_file($runnerPath)) {
            throw new RuntimeException(
                'Python runner tidak ditemukan: ' . $runnerPath
            );
        }

        // Memastikan notebook tersedia.
        if (! is_file($notebookPath)) {
            throw new RuntimeException(
                'Notebook pengolahan tidak ditemukan: ' . $notebookPath
            );
        }

        // Memastikan direktori hasil tersedia.
        $outputDirectory = WRITEPATH
            . 'python'
            . DIRECTORY_SEPARATOR
            . 'results';

        if (
            ! is_dir($outputDirectory)
            && ! mkdir($outputDirectory, 0775, true)
            && ! is_dir($outputDirectory)
        ) {
            throw new RuntimeException(
                'Direktori hasil Python tidak dapat dibuat.'
            );
        }

        // Membuat nama file sementara yang unik.
        $uniqueId = bin2hex(random_bytes(8));

        $outputPath = $outputDirectory
            . DIRECTORY_SEPARATOR
            . 'result_' . $uniqueId . '.json';

        $stdoutPath = $outputDirectory
            . DIRECTORY_SEPARATOR
            . 'stdout_' . $uniqueId . '.log';

        $stderrPath = $outputDirectory
            . DIRECTORY_SEPARATOR
            . 'stderr_' . $uniqueId . '.log';

        try {
            // Menyusun perintah Python.
            $command = escapeshellarg($pythonBinary)
                . ' ' . escapeshellarg($runnerPath)
                . ' --input ' . escapeshellarg($inputPath)
                . ' --notebook ' . escapeshellarg($notebookPath)
                . ' --output ' . escapeshellarg($outputPath)
                . ' --module ' . escapeshellarg($module);

            // Mengarahkan output proses ke file log.
            $descriptors = [
                0 => ['file', 'NUL', 'r'],
                1 => ['file', $stdoutPath, 'w'],
                2 => ['file', $stderrPath, 'w'],
            ];

            $process = proc_open(
                $command,
                $descriptors,
                $pipes,
                ROOTPATH
            );

            if (! is_resource($process)) {
                throw new RuntimeException(
                    'Tidak dapat menjalankan proses Python. '
                    . 'Periksa konfigurasi proc_open.'
                );
            }

            // Memantau proses sampai selesai atau timeout.
            $startTime = microtime(true);
            $exitCode = null;
            $timedOut = false;

            while (true) {
                $status = proc_get_status($process);

                if (! $status['running']) {
                    $exitCode = $status['exitcode'];
                    break;
                }

                if ((microtime(true) - $startTime) > $timeout) {
                    $timedOut = true;
                    proc_terminate($process);
                    break;
                }

                usleep(200000);
            }

            $closeCode = proc_close($process);

            if ($exitCode === null || $exitCode < 0) {
                $exitCode = $closeCode;
            }

            if ($timedOut) {
                throw new RuntimeException(
                    'Proses Python melewati batas waktu '
                    . $timeout . ' detik.'
                );
            }

            // Membaca output dan error proses.
            $stdout = is_file($stdoutPath)
                ? file_get_contents($stdoutPath)
                : '';

            $stderr = is_file($stderrPath)
                ? file_get_contents($stderrPath)
                : '';

            // Memeriksa hasil eksekusi Python.
            if ($exitCode !== 0 || ! is_file($outputPath)) {
                $errorMessage = trim($stderr ?: $stdout);

                throw new RuntimeException(
                    'Pengolahan Python gagal: '
                    . ($errorMessage ?: 'Tidak ada detail error.')
                );
            }

            // Membaca hasil JSON.
            $jsonContent = file_get_contents($outputPath);

            if ($jsonContent === false) {
                throw new RuntimeException(
                    'File JSON hasil Python tidak dapat dibaca.'
                );
            }

            $result = json_decode($jsonContent, true);

            // Memastikan JSON valid.
            if (json_last_error() !== JSON_ERROR_NONE || ! is_array($result)) {
                throw new RuntimeException(
                    'JSON hasil Python tidak valid: '
                    . json_last_error_msg()
                );
            }

            // Memastikan proses notebook dinyatakan berhasil.
            if (empty($result['success'])) {
                $message = $result['error']
                    ?? 'Notebook melaporkan proses gagal.';

                throw new RuntimeException(
                    'Pengolahan Python gagal: ' . $message
                );
            }

            return $result;

        } finally {
            // Membersihkan file sementara setelah hasil dibaca.
            foreach ([$outputPath, $stdoutPath, $stderrPath] as $file) {
                if (isset($file) && is_file($file)) {
                    @unlink($file);
                }
            }
        }
    }
}
