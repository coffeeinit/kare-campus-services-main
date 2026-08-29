<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hostel;

use App\Http\Controllers\Controller;
use App\Models\HostelAllocation;
use App\Models\HostelApplication;
use App\Models\HostelAttendance;
use App\Models\HostelBed;
use App\Models\HostelLeaveRequest;
use App\Models\StudentProfile;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class HostelReportController extends Controller
{
    public function index(): View
    {
        return view('hostel.reports.index', [
            'students' => StudentProfile::query()->where('status', 'active')->count(),
            'applications' => HostelApplication::query()->count(),
            'pendingApplications' => HostelApplication::query()->whereIn('status', ['submitted', 'under_review'])->count(),
            'allocations' => HostelAllocation::query()->where('status', 'active')->count(),
            'availableBeds' => HostelBed::query()->where('status', 'available')->count(),
            'attendanceToday' => HostelAttendance::query()->whereDate('attendance_date', today())->count(),
            'pendingLeave' => HostelLeaveRequest::query()->where('status', 'submitted')->count(),
            'feeDueCount' => \DB::table('fee_dues')->whereIn('source_type', ['hostel', 'Hostel'])->whereIn('status', ['due', 'partial'])->count(),
        ]);
    }

    public function leaveReport(Request $request): View
    {
        $date = $request->date('date') ?? today();
        $status = $request->string('status')->trim()->toString();
        $rows = HostelLeaveRequest::query()->with(['student.person', 'reviewer'])->when($request->integer('student_id'), fn ($query, $studentId) => $query->where('student_id', $studentId))->when($status !== '', fn ($query) => $query->where('status', $status))->whereDate('starts_at', '<=', $date)->whereDate('ends_at', '>=', $date)->orderByDesc('starts_at')->paginate(40)->withQueryString();
        return view('hostel.reports.leave', ['rows' => $rows, 'date' => $date->toDateString(), 'status' => $status]);
    }

    public function dailyMess(Request $request): View
    {
        $date = CarbonImmutable::parse($request->query('date', today()->toDateString()))->startOfDay();
        $allocations = HostelAllocation::query()
            ->with('bed.room.hostel')
            ->where('status', 'active')
            ->where('starts_at', '<=', $date->endOfDay())
            ->where(function ($query) use ($date): void {
                $query->whereNull('ends_at')->orWhere('ends_at', '>=', $date);
            })
            ->get();
        $rows = $allocations->groupBy(fn (HostelAllocation $allocation): string => $allocation->bed?->room?->hostel?->name ?? 'Unassigned')
            ->map(fn ($items, string $hostel): array => ['hostel' => $hostel, 'occupants' => $items->count()])
            ->values();
        return view('hostel.reports.daily-mess', ['date' => $date, 'rows' => $rows, 'total' => $allocations->count()]);
    }

    public function financeReport(Request $request): View
    {
        $date = CarbonImmutable::parse($request->query('date', today()->toDateString()))->endOfDay();
        $status = $request->string('status')->trim()->toString();
        $rows = \DB::table('fee_dues')
            ->join('student_profiles', 'student_profiles.id', '=', 'fee_dues.student_id')
            ->join('persons', 'persons.id', '=', 'student_profiles.person_id')
            ->whereIn('fee_dues.source_type', ['hostel', 'Hostel'])
            ->whereDate('fee_dues.created_at', '<=', $date)
            ->when($status !== '', fn ($query) => $query->where('fee_dues.status', $status))
            ->select('fee_dues.*', 'student_profiles.register_number', 'persons.first_name', 'persons.last_name')
            ->orderByDesc('fee_dues.id')->paginate(40)->withQueryString();
        $summary = \DB::table('fee_dues')->whereIn('source_type', ['hostel', 'Hostel'])->whereDate('created_at', '<=', $date)->when($status !== '', fn ($query) => $query->where('status', $status))->selectRaw('COUNT(*) as dues, COALESCE(SUM(amount_due), 0) as assessed, COALESCE(SUM(amount_paid), 0) as paid')->first();
        return view('hostel.reports.finance', ['rows' => $rows, 'date' => $date->toDateString(), 'status' => $status, 'summary' => $summary]);
    }

    public function financeExport(Request $request): Response
    {
        $date = CarbonImmutable::parse($request->query('date', today()->toDateString()))->endOfDay();
        $rows = \DB::table('fee_dues')->join('student_profiles', 'student_profiles.id', '=', 'fee_dues.student_id')->whereIn('fee_dues.source_type', ['hostel', 'Hostel'])->whereDate('fee_dues.created_at', '<=', $date)->select('student_profiles.register_number', 'fee_dues.amount_due', 'fee_dues.amount_paid', 'fee_dues.status', 'fee_dues.created_at')->orderByDesc('fee_dues.id')->get();
        $csv = "register_number,amount_due,amount_paid,status,created_at\n";
        foreach ($rows as $row) { $csv .= implode(',', array_map(fn ($value): string => '"'.str_replace('"', '""', (string) $value).'"', [(string) $row->register_number, $row->amount_due, $row->amount_paid, $row->status, $row->created_at]))."\n"; }
        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="hostel-finance.csv"']);
    }

    public function attendanceReport(Request $request): View
    {
        $date = CarbonImmutable::parse($request->query('date', today()->toDateString()))->startOfDay();
        $rows = HostelAttendance::query()->with('allocation.bed.room.hostel')
            ->whereDate('attendance_date', $date)
            ->get()
            ->groupBy(fn (HostelAttendance $attendance): string => ($attendance->allocation?->bed?->room?->hostel?->name ?? 'Unassigned').'|'.$attendance->status)
            ->map(function ($items, string $key): array {
                [$hostel, $status] = explode('|', $key, 2);
                return ['hostel' => $hostel, 'status' => $status, 'count' => $items->count()];
            })->values();
        return view('hostel.reports.attendance', ['date' => $date, 'rows' => $rows, 'total' => $rows->sum('count')]);
    }

    public function show(string $report): View
    {
        abort_unless(in_array($report, ['applications', 'attendance', 'daily-mess', 'finance'], true), 404);
        $labels = ['applications' => 'Applications report', 'attendance' => 'Attendance report', 'daily-mess' => 'Daily mess report', 'finance' => 'Finance report'];
        return view('hostel.reports.detail', ['report' => $report, 'label' => $labels[$report], 'applications' => HostelApplication::query()->whereIn('status', ['submitted', 'under_review', 'approved'])->count(), 'attendance' => HostelAttendance::query()->whereDate('attendance_date', today())->count(), 'allocations' => HostelAllocation::query()->where('status', 'active')->count(), 'feeDueCount' => \DB::table('fee_dues')->whereIn('source_type', ['hostel', 'Hostel'])->whereIn('status', ['due', 'partial'])->count()]);
    }

    public function exportNamed(string $report): Response
    {
        abort_unless(in_array($report, ['applications', 'attendance', 'daily-mess', 'finance'], true), 404);
        $rows = match ($report) {
            'applications' => HostelApplication::query()->with('student')->latest('id')->get()->map(fn (HostelApplication $application): array => [$application->reference, $application->student?->register_number, $application->status]),
            'attendance' => HostelAttendance::query()->whereDate('attendance_date', today())->get()->map(fn (HostelAttendance $attendance): array => [$attendance->student_id, $attendance->attendance_date, $attendance->status]),
            'daily-mess' => HostelAllocation::query()->where('status', 'active')->get()->map(fn (HostelAllocation $allocation): array => [$allocation->application_id, $allocation->bed_id, $allocation->status]),
            'finance' => collect([['hostel_fee_due_count', \DB::table('fee_dues')->whereIn('source_type', ['hostel', 'Hostel'])->whereIn('status', ['due', 'partial'])->count()]]),
        };
        $csv = "column_one,column_two,column_three\n";
        foreach ($rows as $row) {
            $csv .= implode(',', array_map(fn ($value): string => '"'.str_replace('"', '""', (string) $value).'"', $row))."\n";
        }
        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="hostel-'.$report.'.csv"']);
    }

    public function exportXlsx(string $report): Response
    {
        abort_unless(in_array($report, ['applications', 'attendance', 'daily-mess', 'finance'], true), 404);
        $rows = match ($report) {
            'applications' => HostelApplication::query()->with('student')->latest('id')->get()->map(fn (HostelApplication $item): array => [$item->reference, $item->student?->register_number, $item->status]),
            'attendance' => HostelAttendance::query()->whereDate('attendance_date', today())->get()->map(fn (HostelAttendance $item): array => [$item->student_id, (string) $item->attendance_date, $item->status]),
            'daily-mess' => HostelAllocation::query()->where('status', 'active')->get()->map(fn (HostelAllocation $item): array => [$item->application_id, $item->bed_id, $item->status]),
            'finance' => \DB::table('fee_dues')->whereIn('source_type', ['hostel', 'Hostel'])->latest('id')->get()->map(fn ($item): array => [$item->student_id, $item->amount_due, $item->amount_paid, $item->status, $item->created_at]),
        };
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['Column 1', 'Column 2', 'Column 3', 'Column 4', 'Column 5']], null, 'A1');
        $row = 2;
        foreach ($rows as $values) { $sheet->fromArray(array_values($values), null, 'A'.$row++); }
        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(function () use ($writer): void { $writer->save('php://output'); }, 'hostel-'.$report.'.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function export(Request $request): Response
    {
        $rows = HostelApplication::query()->with(['student.person', 'bookingCycle'])->latest('id')->get();
        $csv = "reference,register_number,student,status,cycle,created_at\n";
        foreach ($rows as $application) {
            $values = [
                $application->reference,
                $application->student?->register_number,
                trim(($application->student?->person?->first_name ?? '').' '.($application->student?->person?->last_name ?? '')),
                $application->status,
                $application->bookingCycle?->name,
                $application->created_at?->toIso8601String(),
            ];
            $csv .= implode(',', array_map(fn ($value): string => '"'.str_replace('"', '""', (string) $value).'"', $values))."\n";
        }
        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="hostel-applications.csv"']);
    }
}
