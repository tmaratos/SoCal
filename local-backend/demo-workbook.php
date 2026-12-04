<?php
declare(strict_types=1);
// Local synthetic workbook proof only. No HTTP, network, credentials or messages.
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
require __DIR__ . '/preflight.php';
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
try {
    socalPreflight();
    if (!is_file(__DIR__ . '/vendor/autoload.php')) throw new RuntimeException('Run composer install and composer audit first.');
    require __DIR__ . '/vendor/autoload.php';
    $directory = realpath(getenv('SOCAL_DEMO_DATA_DIR') ?: '');
    $root = realpath(dirname(__DIR__));
    if (!$directory || !is_dir($directory) || !is_writable($directory) || !$root) throw new RuntimeException('Set SOCAL_DEMO_DATA_DIR to an existing writable folder outside the repository.');
    $rootKey = rtrim(str_replace('\\','/',strtolower($root)), '/');
    $dirKey = rtrim(str_replace('\\','/',strtolower($directory)), '/');
    if ($dirKey === $rootKey || str_starts_with($dirKey, $rootKey . '/')) throw new RuntimeException('Data directory must be outside the repository.');
    $mode = $argv[1] ?? '';
    $filename = $argv[2] ?? '';
    if ($mode === 'create') {
        $raw = file_get_contents(dirname(__DIR__) . '/demo-data.js');
        if ($raw === false || !preg_match('/^\s*window\.SOCAL_SEED\s*=\s*(\{.*\})\s*;\s*$/s', $raw, $match)) throw new RuntimeException('Invalid bundled demo data.');
        $data = json_decode($match[1], true, 128, JSON_THROW_ON_ERROR);
        if (count($data['customers'] ?? []) !== 60) throw new RuntimeException('Demo seed must have exactly 60 fictional clients.');
        $book = new Spreadsheet();
        $sheetIndex = 0;
        foreach ($data as $collection => $records) {
            if (!is_array($records) || !$records) continue;
            $sheet = $sheetIndex === 0 ? $book->getActiveSheet() : $book->createSheet();
            $sheetIndex++;
            $sheet->setTitle(ucfirst($collection));
            $headers = array_values(array_unique(array_merge(...array_map('array_keys', $records))));
            foreach ($headers as $i => $header) $sheet->setCellValueExplicit(Coordinate::stringFromColumnIndex($i+1).'1', $header, DataType::TYPE_STRING);
            foreach ($records as $row => $record) {
                foreach ($headers as $col => $header) {
                    $value = $record[$header] ?? null;
                    $cell = Coordinate::stringFromColumnIndex($col+1) . ($row+2);
                    if (is_int($value) || is_float($value)) $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_NUMERIC);
                    elseif (is_bool($value)) $sheet->setCellValueExplicit($cell, $value, DataType::TYPE_BOOL);
                    elseif ($value !== null) $sheet->setCellValueExplicit($cell, is_scalar($value) ? (string)$value : json_encode($value, JSON_THROW_ON_ERROR), DataType::TYPE_STRING);
                }
            }
            $last = Coordinate::stringFromColumnIndex(count($headers));
            $sheet->freezePane('A2');
            $sheet->setAutoFilter('A1:'.$last.(count($records)+1));
            $sheet->getStyle('A1:'.$last.'1')->getFont()->setBold(true);
            foreach ($headers as $i => $header) $sheet->getColumnDimension(Coordinate::stringFromColumnIndex($i+1))->setWidth(min(46, max(15, strlen($header)+4)));
        }
        $book->setActiveSheetIndex(0);
        $name = 'SoCal-DEMO-' . gmdate('Ymd-His') . '-' . bin2hex(random_bytes(6)) . '.xlsx';
        $target = $directory . DIRECTORY_SEPARATOR . $name;
        $tmp = tempnam($directory, '.socal-');
        if ($tmp === false) throw new RuntimeException('Cannot create temporary workbook.');
        try {
            (new XlsxWriter($book))->save($tmp);
            if (file_exists($target) || !rename($tmp, $target)) throw new RuntimeException('Cannot publish newly generated workbook.');
        } finally { if (is_file($tmp)) unlink($tmp); $book->disconnectWorksheets(); }
        fwrite(STDOUT, "Created synthetic workbook: " . $name . PHP_EOL);
    } elseif ($mode === 'verify') {
        if (!preg_match('/^SoCal-DEMO-\d{8}-\d{6}-[a-f0-9]{12}\.xlsx$/D', $filename)) throw new RuntimeException('Supply the generated demo workbook filename only.');
        $path = $directory . DIRECTORY_SEPARATOR . $filename;
        if (!is_file($path) || is_link($path) || filesize($path) > 10*1024*1024) throw new RuntimeException('Invalid demo workbook.');
        $reader = new XlsxReader();
        $reader->setReadDataOnly(true);
        $book = $reader->load($path);
        $counts = [];
        foreach ($book->getWorksheetIterator() as $sheet) $counts[$sheet->getTitle()] = max(0, $sheet->getHighestDataRow()-1);
        if (($counts['Customers'] ?? 0) !== 60) throw new RuntimeException('Expected 60 demo clients.');
        fwrite(STDOUT, json_encode($counts, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR) . PHP_EOL);
        $book->disconnectWorksheets();
    } else throw new RuntimeException('Usage: php demo-workbook.php create | verify SoCal-DEMO-....xlsx');
} catch (Throwable $e) { fwrite(STDERR, $e->getMessage() . PHP_EOL); exit(1); }
