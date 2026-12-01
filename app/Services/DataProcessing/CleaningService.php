<?php

namespace App\Services\DataProcessing;

class CleaningService
{
    /**
     * Membersihkan satu nilai teks.
     */
    public function cleanText($value)
    {
        // Nilai selain string tidak diubah.
        if (!is_string($value)) {
            return $value;
        }

        // Mengganti spasi berulang menjadi satu spasi.
        $value = preg_replace('/(*UCP)\s+/u', ' ', $value);

        // Menghapus spasi awal dan akhir.
        return trim($value);
    }

    /**
     * Membersihkan seluruh nilai dalam satu baris.
     */
    public function cleanRow(array $row): array
    {
        foreach ($row as $column => $value) {
            $row[$column] = $this->cleanText($value);
        }

        return $row;
    }

    /**
     * Membersihkan seluruh baris dataset.
     */
    public function cleanRows(array $rows): array
    {
        foreach ($rows as $index => $row) {
            $rows[$index] = $this->cleanRow($row);
        }

        return $rows;
    }
}
