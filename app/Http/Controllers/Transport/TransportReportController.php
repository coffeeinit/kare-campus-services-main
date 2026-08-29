<?php

declare(strict_types=1);

namespace App\Http\Controllers\Transport;

use App\Http\Controllers\Controller;
use App\Models\TransportApplication;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TransportReportController extends Controller
{
    public function index(Request $request): View
    {
        $query = TransportApplication::query()->with(['student.person', 'bookingCycle', 'route', 'stop', 'booking.bus'])->latest('id');
        $this->applyFilters($query, $request);
        return view('transport.reports.index', ['applications' => $query->paginate(25)->withQueryString(), 'status' => $request->string('status')->toString(), 'cycle' => $request->integer('booking_cycle_id') ?: null]);
    }

    public function export(Request $request): Response
    {
        $query = TransportApplication::query()->with(['student.person', 'bookingCycle', 'route', 'stop', 'booking.bus'])->latest('id');
        $this->applyFilters($query, $request);
        $csv = "reference,register_number,student,cycle,route,stop,status,bus,seat,created_at\n";
        foreach ($query->get() as $application) {
            $values = [$application->reference, $application->student?->register_number, trim(($application->student?->person?->first_name ?? '').' '.($application->student?->person?->last_name ?? '')), $application->bookingCycle?->name, $application->route?->name, $application->stop?->name, $application->status, $application->booking?->bus?->registration_number, $application->booking?->seat_number, $application->created_at];
            $csv .= implode(',', array_map(static fn ($value): string => '"'.str_replace('"', '""', (string) $value).'"', $values))."\n";
        }
        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="transport-applications.csv"']);
    }

    public function exportXlsx(Request $request): Response
    {
        $query = TransportApplication::query()->with(['student.person', 'bookingCycle', 'route', 'stop', 'booking.bus'])->latest('id');
        $this->applyFilters($query, $request);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['Reference', 'Register number', 'Student', 'Cycle', 'Route', 'Stop', 'Status', 'Bus', 'Seat', 'Created at']], null, 'A1');
        $row = 2;
        foreach ($query->get() as $application) {
            $sheet->fromArray([[$application->reference, $application->student?->register_number, trim(($application->student?->person?->first_name ?? '').' '.($application->student?->person?->last_name ?? '')), $application->bookingCycle?->name, $application->route?->name, $application->stop?->name, $application->status, $application->booking?->bus?->registration_number, $application->booking?->seat_number, (string) $application->created_at]], null, 'A'.$row++);
        }
        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(static function () use ($writer): void { $writer->save('php://output'); }, 'transport-applications.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    private function applyFilters($query, Request $request): void
    {
        if ($request->filled('status')) $query->where('status', $request->string('status')->toString());
        if ($request->filled('booking_cycle_id')) $query->where('booking_cycle_id', $request->integer('booking_cycle_id'));
    }
}
