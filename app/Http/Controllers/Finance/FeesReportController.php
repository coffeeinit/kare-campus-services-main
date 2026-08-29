<?php

declare(strict_types=1);

namespace App\Http\Controllers\Finance;

use App\Http\Controllers\Controller;
use App\Models\FeeDue;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class FeesReportController extends Controller
{
    public function index(Request $request): View
    {
        $query = FeeDue::query()->with(['student.person', 'feeHead', 'academicPeriod'])->latest('id');
        $this->filter($query, $request);
        return view('finance.reports.index', ['dues' => $query->paginate(30)->withQueryString(), 'status' => $request->string('status')->toString(), 'sourceType' => $request->string('source_type')->toString()]);
    }

    public function export(Request $request): Response
    {
        $query = FeeDue::query()->with(['student.person', 'feeHead', 'academicPeriod'])->latest('id');
        $this->filter($query, $request);
        $csv = "register_number,student,fee_head,period,source,amount_due,amount_paid,status,due_on\n";
        foreach ($query->get() as $due) {
            $values = [$due->student?->register_number, trim(($due->student?->person?->first_name ?? '').' '.($due->student?->person?->last_name ?? '')), $due->feeHead?->name, $due->academicPeriod?->name, $due->source_type, $due->amount_due, $due->amount_paid, $due->status, $due->due_on];
            $csv .= implode(',', array_map(static fn ($value): string => '"'.str_replace('"', '""', (string) $value).'"', $values))."\n";
        }
        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="fees-report.csv"']);
    }

    public function exportXlsx(Request $request): Response|StreamedResponse
    {
        $query = FeeDue::query()->with(['student.person', 'feeHead', 'academicPeriod'])->latest('id');
        $this->filter($query, $request);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['Register number', 'Student', 'Fee head', 'Period', 'Source', 'Amount due', 'Amount paid', 'Status', 'Due on']], null, 'A1');
        $row = 2;
        foreach ($query->get() as $due) $sheet->fromArray([[$due->student?->register_number, trim(($due->student?->person?->first_name ?? '').' '.($due->student?->person?->last_name ?? '')), $due->feeHead?->name, $due->academicPeriod?->name, $due->source_type, (string) $due->amount_due, (string) $due->amount_paid, $due->status, (string) $due->due_on]], null, 'A'.$row++);
        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(static function () use ($writer): void { $writer->save('php://output'); }, 'fees-report.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function filter($query, Request $request): void
    {
        if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
        if ($request->filled('source_type')) $query->where('source_type', $request->string('source_type')->toString());
        if ($request->filled('from')) $query->whereDate('due_on', '>=', $request->date('from'));
        if ($request->filled('to')) $query->whereDate('due_on', '<=', $request->date('to'));
    }
}
