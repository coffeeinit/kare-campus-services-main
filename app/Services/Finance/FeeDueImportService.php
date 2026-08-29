<?php

declare(strict_types=1);

namespace App\Services\Finance;

use App\Models\FeeDue;
use App\Models\FeeDueImport;
use App\Models\FeeHead;
use App\Models\StudentProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class FeeDueImportService
{
    public function import(UploadedFile $file, int $academicPeriodId, int $userId, string $sourceType = 'common'): FeeDueImport
    {
        $path = $file->store('finance/fee-imports', 'private');
        $import = FeeDueImport::create(['academic_period_id' => $academicPeriodId, 'source_file' => $path, 'source_type' => $sourceType, 'status' => 'processing', 'created_by' => $userId]);
        $handle = Storage::disk('private')->readStream($path);
        if (! is_resource($handle)) throw new RuntimeException('Unable to read uploaded fee import.');
        $header = fgetcsv($handle);
        $required = ['register_number', 'fee_head_code', 'amount'];
        if (! is_array($header) || array_diff($required, $header) !== []) throw new RuntimeException('CSV must contain register_number, fee_head_code, and amount columns.');
        $indexes = array_flip($header); $errors = []; $total = 0; $imported = 0;
        while (($row = fgetcsv($handle)) !== false) {
            $total++;
            try {
                $register = trim((string) ($row[$indexes['register_number']] ?? ''));
                $code = trim((string) ($row[$indexes['fee_head_code']] ?? ''));
                $amount = (float) ($row[$indexes['amount']] ?? 0);
                if ($register === '' || $code === '' || $amount <= 0) throw new RuntimeException('Register number, fee head code, and positive amount are required.');
                $student = StudentProfile::query()->where('register_number', $register)->first();
                $head = FeeHead::query()->where('code', $code)->where('is_active', true)->first();
                if ($student === null || $head === null) throw new RuntimeException('Student or active fee head not found.');
                $exists = FeeDue::query()->where(['student_id' => $student->id, 'fee_head_id' => $head->id, 'academic_period_id' => $academicPeriodId, 'source_type' => $sourceType])->where('amount_due', $amount)->exists();
                if (! $exists) { FeeDue::create(['student_id' => $student->id, 'fee_head_id' => $head->id, 'academic_period_id' => $academicPeriodId, 'amount_due' => $amount, 'amount_paid' => 0, 'status' => 'due', 'due_on' => today(), 'source_type' => $sourceType, 'source_id' => $import->id, 'metadata' => ['import_id' => $import->id]]); $imported++; }
            } catch (\Throwable $exception) { $errors[] = ['row' => $total + 1, 'error' => $exception->getMessage()]; }
        }
        fclose($handle);
        $import->update(['status' => empty($errors) ? 'completed' : 'completed_with_errors', 'total_rows' => $total, 'imported_rows' => $imported, 'failed_rows' => count($errors), 'errors' => $errors]);
        return $import->fresh();
    }
}
