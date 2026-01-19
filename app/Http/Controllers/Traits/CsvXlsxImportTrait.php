<?php

namespace App\Http\Controllers\Traits;

use Illuminate\Http\UploadedFile;
use OpenSpout\Reader\ReaderFactory;
use OpenSpout\Common\Type;

trait CsvXlsxImportTrait
{
    /**
     * Read CSV or XLSX file and return rows as array
     *
     * @param UploadedFile $file
     * @return array Array of rows, each row is an array
     */
    protected function readSpreadsheetFile(UploadedFile $file): array
    {
        $path = $file->getRealPath();
        $extension = strtolower($file->getClientOriginalExtension());

        if ($extension === 'xlsx') {
            return $this->readXlsxFile($path);
        } elseif ($extension === 'xls') {
            return $this->readXlsFile($path);
        } else {
            // Fallback to CSV reading
            return $this->readCsvFile($path);
        }
    }

    /**
     * Read XLSX file using OpenSpout
     *
     * @param string $path
     * @return array
     */
    private function readXlsxFile(string $path): array
    {
        $rows = [];
        
        try {
            $reader = ReaderFactory::createFromType(Type::XLSX);
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->getCells();
                }
                // Only read first sheet
                break;
            }

            $reader->close();
        } catch (\Exception $e) {
            throw new \Exception("Failed to read XLSX file: " . $e->getMessage());
        }

        return $rows;
    }

    /**
     * Read XLS file using OpenSpout
     *
     * @param string $path
     * @return array
     */
    private function readXlsFile(string $path): array
    {
        $rows = [];
        
        try {
            $reader = ReaderFactory::createFromType(Type::XLS);
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $rows[] = $row->getCells();
                }
                // Only read first sheet
                break;
            }

            $reader->close();
        } catch (\Exception $e) {
            throw new \Exception("Failed to read XLS file: " . $e->getMessage());
        }

        return $rows;
    }

    /**
     * Read CSV file using native PHP functions
     *
     * @param string $path
     * @return array
     */
    private function readCsvFile(string $path): array
    {
        $rows = [];
        $handle = fopen($path, 'r');

        if (!$handle) {
            throw new \Exception("Failed to open CSV file");
        }

        while (($row = fgetcsv($handle)) !== false) {
            $rows[] = $row;
        }

        fclose($handle);
        return $rows;
    }

    /**
     * Convert Cell objects to string values
     *
     * @param array $row
     * @return array
     */
    protected function convertCellsToValues(array $row): array
    {
        return array_map(function ($cell) {
            if (is_object($cell) && method_exists($cell, 'getValue')) {
                return $cell->getValue();
            }
            return $cell;
        }, $row);
    }
}
