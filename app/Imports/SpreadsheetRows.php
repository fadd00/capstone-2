<?php

namespace App\Imports;

use Illuminate\Http\UploadedFile;
use Maatwebsite\Excel\Concerns\ToArray;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/** Membaca sheet pertama sebagai baris berkunci judul kolom (huruf kecil, snake_case). */
class SpreadsheetRows implements ToArray, WithHeadingRow
{
    public function array(array $array): void {}

    /** @return array<int, array<string, mixed>> nomor baris di file => isi baris (baris kosong dilewati) */
    public static function read(UploadedFile $file): array
    {
        $rows = [];
        foreach (Excel::toArray(new self, $file)[0] ?? [] as $i => $row) {
            $row = array_map(fn ($v) => is_string($v) ? trim($v) : $v, $row);
            if (array_filter($row, fn ($v) => $v !== null && $v !== '')) {
                $rows[$i + 2] = $row;
            }
        }

        return $rows;
    }

    /** Sel tanggal Excel berupa angka seri (1900–9999); teks atau angka di luar rentang dibiarkan untuk divalidasi. */
    public static function date(mixed $value): ?string
    {
        if (is_numeric($value)) {
            $serial = (float) $value;

            return $serial >= 1 && $serial <= 2958465
                ? Date::excelToDateTimeObject($serial)->format('Y-m-d')
                : (string) $value;
        }

        return $value ?: null;
    }
}
