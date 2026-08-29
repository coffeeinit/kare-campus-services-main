<?php

declare(strict_types=1);

require __DIR__.'/../vendor/autoload.php';
$spreadsheet = new PhpOffice\PhpSpreadsheet\Spreadsheet();
$spreadsheet->getActiveSheet()->fromArray([['hostel', 'status'], ['demo', 'paid']]);
$writer = new PhpOffice\PhpSpreadsheet\Writer\Xlsx($spreadsheet);
$writer->save('/tmp/hostel-export-smoke.xlsx');
if (! is_file('/tmp/hostel-export-smoke.xlsx') || filesize('/tmp/hostel-export-smoke.xlsx') === 0) {
    throw new RuntimeException('XLSX smoke file was not generated.');
}
printf("xlsx=%s bytes=%d\n", '/tmp/hostel-export-smoke.xlsx', filesize('/tmp/hostel-export-smoke.xlsx'));
