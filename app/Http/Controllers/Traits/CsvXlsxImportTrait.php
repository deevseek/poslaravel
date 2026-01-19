<?php

namespace App\Http\Controllers\Traits;

use Illuminate\Http\UploadedFile;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Reader\CSV\Reader as CsvReader;

trait CsvXlsxImportTrait
{
    /**
     * Read CSV or XLSX file and return rows as array
     */
    protected function readSpreadsheetFile(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'xlsx') {
            return $this->readXlsxFile($path);
        }

        if ($extension === 'csv') {
            return $this->readCsvFile($path);
        }

        throw new \Exception('Format file tidak didukung. Gunakan CSV atau XLSX.');
    }

    /**
     * Read XLSX file (OpenSpout v5)
     */
    private function readXlsxFile(string $path): array
    {
        $rows = [];
        $reader = new XlsxReader();

        try {
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->toArray();
                }
                break; // hanya baca sheet pertama
            }

            $reader->close();
        } catch (\Throwable $e) {
            throw new \Exception('Gagal membaca file XLSX: ' . $e->getMessage());
        }

        return $rows;
    }

    /**
     * Read CSV file (OpenSpout v5)
     */
    private function readCsvFile(string $path): array
    {
        $rows = [];
        $reader = new CsvReader();

        try {
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->toArray();
                }
                break;
            }

            $reader->close();
        } catch (\Throwable $e) {
            throw new \Exception('Gagal membaca file CSV: ' . $e->getMessage());
        }

        return $rows;
    }
}
