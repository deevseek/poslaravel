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
            // Set options to read empty cells as well
            $reader->setOptions(['tmpFolder' => sys_get_temp_dir()]);
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = [];
                    $rowCells = $row->getCells();
                    
                    // Ensure we get all cells including empty ones
                    if (!empty($rowCells)) {
                        foreach ($rowCells as $cell) {
                            if ($cell !== null) {
                                $cells[] = $cell->getValue();
                            } else {
                                $cells[] = null;
                            }
                        }
                    }
                    
                    if (!empty($cells)) {
                        $rows[] = $cells;
                    }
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
            // Set options to read empty cells as well
            $reader->setOptions(['tmpFolder' => sys_get_temp_dir()]);
            $reader->open($path);

            foreach ($reader->getSheetIterator() as $sheet) {
                foreach ($sheet->getRowIterator() as $row) {
                    $cells = [];
                    $rowCells = $row->getCells();
                    
                    // Ensure we get all cells including empty ones
                    if (!empty($rowCells)) {
                        foreach ($rowCells as $cell) {
                            if ($cell !== null) {
                                $cells[] = $cell->getValue();
                            } else {
                                $cells[] = null;
                            }
                        }
                    }
                    
                    if (!empty($cells)) {
                        $rows[] = $cells;
                    }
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
     * Convert Cell objects to string values (for backwards compatibility)
     * Since we now convert cells to values in the read methods,
     * this just ensures string values are returned as-is
     *
     * @param array $row
     * @return array
     */
    protected function convertCellsToValues(array $row): array
    {
        return array_map(function ($cell) {
            // If it's already a value from CSV or converted from XLSX/XLS
            if (is_object($cell) && method_exists($cell, 'getValue')) {
                return $cell->getValue();
            }
            // Return as-is if already converted or is primitive value
            return $cell;
        }, $row);
    }
}
