<?php

namespace App\Services\DataProcessing;

class DuplicateDetectionService
{
    /**
     * Membuat identitas baris berdasarkan seluruh kolom.
     * Urutan key diseragamkan agar perbandingan konsisten.
     */
    private function createRowKey(array $row): string
    {
        ksort($row);

        return json_encode(
            $row,
            JSON_UNESCAPED_UNICODE
            | JSON_UNESCAPED_SLASHES
            | JSON_PARTIAL_OUTPUT_ON_ERROR
        );
    }

    /**
     * Menghapus duplikasi identik.
     * Baris pertama tetap dipertahankan.
     */
    public function removeDuplicates(array $rows): array
    {
        $uniqueRows = [];
        $seen = [];

        foreach ($rows as $row) {
            $key = $this->createRowKey($row);

            if (isset($seen[$key])) {
                continue;
            }

            $seen[$key] = true;
            $uniqueRows[] = $row;
        }

        return $uniqueRows;
    }

    /**
     * Menghitung jumlah baris duplikat.
     */
    public function countDuplicates(array $rows): int
    {
        return count($rows) - count(
            $this->removeDuplicates($rows)
        );
    }
}
