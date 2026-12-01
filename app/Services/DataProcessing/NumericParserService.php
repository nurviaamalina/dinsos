<?php

namespace App\Services\DataProcessing;

class NumericParserService
{
    private array $kamusAngka = [
        'nol' => 0,
        'satu' => 1,
        'dua' => 2,
        'tiga' => 3,
        'empat' => 4,
        'lima' => 5,
        'enam' => 6,
        'tujuh' => 7,
        'delapan' => 8,
        'sembilan' => 9,
        'sepuluh' => 10,
        'sebelas' => 11,
        'seratus' => 100,
        'seribu' => 1000,
    ];

    private array $daftarSatuan = [
        'orang',
        'jiwa',
        'permohonan',
        'responden',
        'data',
        'penerima',
        'peserta',
    ];

    /**
     * Mengonversi nilai menjadi angka.
     * Mengikuti aturan parse_numeric() pada notebook.
     */
    public function parseNumeric($value): array
    {
        // Nilai kosong.
        if ($value === null) {
            return [
                'value' => null,
                'status' => 'missing',
                'message' => 'Nilai kosong'
            ];
        }

        // Nilai sudah berupa angka.
        if (is_int($value) || is_float($value)) {
            return [
                'value' => $value,
                'status' => 'valid',
                'message' => 'Sudah berupa angka'
            ];
        }

        // Boolean bukan nilai numerik yang diterima.
        if (is_bool($value)) {
            return [
                'value' => null,
                'status' => 'invalid',
                'message' => 'Format angka tidak dikenali'
            ];
        }

        $text = mb_strtolower(trim((string) $value), 'UTF-8');

        if ($text === '') {
            return [
                'value' => null,
                'status' => 'missing',
                'message' => 'Teks kosong'
            ];
        }

        // Memeriksa keterangan perkiraan.
        if (preg_match(
            '/^(sekitar|kurang lebih|lebih dari|kurang dari)\b/u',
            $text
        )) {
            return [
                'value' => null,
                'status' => 'review',
                'message' => 'Mengandung keterangan perkiraan'
            ];
        }

        // Mengonversi kata angka.
        if (array_key_exists($text, $this->kamusAngka)) {
            return [
                'value' => $this->kamusAngka[$text],
                'status' => 'valid',
                'message' => 'Dikonversi dari kata angka'
            ];
        }

        // Memeriksa angka yang diikuti satuan.
        $pattern = '/^([+-]?\d+(?:[.,]\d+)?)\s+([a-zA-Z]+)$/u';

        if (preg_match($pattern, $text, $matches)) {
            $numberText = $matches[1];
            $unit = $matches[2];

            if (!in_array($unit, $this->daftarSatuan, true)) {
                return [
                    'value' => null,
                    'status' => 'review',
                    'message' => 'Satuan belum dikenali'
                ];
            }

            $text = $numberText;
        }

        // Format ribuan Indonesia: 1.250 menjadi 1250.
        if (preg_match('/^[+-]?\d{1,3}(?:\.\d{3})+$/', $text)) {
            $text = str_replace('.', '', $text);
        }

        // Format koma yang ambigu: 2,000.
        elseif (preg_match('/^[+-]?\d{1,3},\d{3}$/', $text)) {
            return [
                'value' => null,
                'status' => 'review',
                'message' => 'Format pemisah angka ambigu'
            ];
        }

        // Format desimal koma: 45,5 menjadi 45.5.
        elseif (preg_match('/^[+-]?\d+,\d+$/', $text)) {
            $text = str_replace(',', '.', $text);
        }

        // Konversi angka.
        if (is_numeric($text)) {
            $result = (float) $text;

            if (floor($result) == $result) {
                $result = (int) $result;
            }

            return [
                'value' => $result,
                'status' => 'valid',
                'message' => 'Berhasil dikonversi'
            ];
        }

        return [
            'value' => null,
            'status' => 'invalid',
            'message' => 'Format angka tidak dikenali'
        ];
    }
}
