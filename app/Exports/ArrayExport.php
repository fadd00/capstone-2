<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;

/** Ekspor baris apa adanya, dipakai untuk template import. */
class ArrayExport implements FromArray
{
    public function __construct(private array $rows) {}

    public function array(): array
    {
        return $this->rows;
    }
}
