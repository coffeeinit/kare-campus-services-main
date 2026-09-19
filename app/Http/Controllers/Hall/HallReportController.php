<?php

declare(strict_types=1);

namespace App\Http\Controllers\Hall;

use App\Http\Controllers\Controller;
use App\Models\HallBooking;
use App\Models\HallRoom;
use Dompdf\Dompdf;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class HallReportController extends Controller
{
    public function index(): View
    {
        $stats = [
            'total' => HallBooking::query()->count(),
            'pending' => HallBooking::query()->where('status', 'pending_approval')->count(),
            'confirmed' => HallBooking::query()->where('status', 'confirmed')->count(),
            'cancelled' => HallBooking::query()->where('status', 'cancelled')->count(),
            'rejected' => HallBooking::query()->where('status', 'rejected')->count(),
        ];
        return view('hall.reports.index', compact('stats'));
    }

    public function bookings(Request $request): View
    {
        $bookings = $this->filtered($request)->paginate(30)->withQueryString();
        return view('hall.reports.index', ['stats' => $this->summary(), 'bookings' => $bookings, 'tab' => 'bookings']);
    }

    public function utilization(Request $request): View
    {
        $rooms = HallRoom::query()->with('hall')->withCount(['bookings' => fn ($query) => $query->whereIn('status', ['confirmed', 'approved', 'pending_approval'])])->orderBy('name')->get();
        return view('hall.reports.index', ['stats' => $this->summary(), 'rooms' => $rooms, 'tab' => 'utilization']);
    }

    public function financial(Request $request): View
    {
        // Free-booking model: no charges. The financial tab confirms zero-revenue operation.
        $bookings = $this->filtered($request)->where('status', 'confirmed')->paginate(30)->withQueryString();
        return view('hall.reports.index', ['stats' => $this->summary(), 'bookings' => $bookings, 'tab' => 'financial']);
    }

    public function export(Request $request): Response
    {
        return $this->exportCsv($request);
    }

    public function exportXlsx(Request $request): Response|StreamedResponse
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([['Reference', 'Event', 'Type', 'Room', 'Booker', 'From', 'To', 'Attendees', 'Status']], null, 'A1');
        $row = 2;
        foreach ($this->filtered($request)->with(['room', 'booker'])->get() as $booking) {
            $sheet->fromArray([[$booking->reference, $booking->event_name, $booking->event_type, $booking->room?->name, $booking->booker?->name, (string) $booking->starts_at, (string) $booking->ends_at, (string) $booking->expected_attendees, $booking->status]], null, 'A'.$row++);
        }
        $writer = new Xlsx($spreadsheet);
        return response()->streamDownload(static function () use ($writer): void { $writer->save('php://output'); }, 'hall-bookings.xlsx', ['Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet']);
    }

    public function exportCsv(Request $request): Response
    {
        $csv = "reference,event,type,room,booker,from,to,attendees,status\n";
        foreach ($this->filtered($request)->with(['room', 'booker'])->get() as $booking) {
            $values = [$booking->reference, $booking->event_name, $booking->event_type, $booking->room?->name, $booking->booker?->name, (string) $booking->starts_at, (string) $booking->ends_at, (string) $booking->expected_attendees, $booking->status];
            $csv .= implode(',', array_map(static fn ($value): string => '"'.str_replace('"', '""', (string) $value).'"', $values))."\n";
        }
        return response($csv, 200, ['Content-Type' => 'text/csv', 'Content-Disposition' => 'attachment; filename="hall-bookings.csv"']);
    }

    public function bookingPdf(HallBooking $booking): Response
    {
        $booking->load(['room.hall', 'booker', 'approvalFlow', 'approvals']);
        $html = view('hall.bookings.confirmation', compact('booking'))->render();
        $pdf = new Dompdf();
        $pdf->loadHtml($html);
        $pdf->render();
        return response($pdf->output(), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => 'inline; filename="'.$booking->reference.'.pdf"']);
    }

    private function summary(): array
    {
        return [
            'total' => HallBooking::query()->count(),
            'pending' => HallBooking::query()->where('status', 'pending_approval')->count(),
            'confirmed' => HallBooking::query()->where('status', 'confirmed')->count(),
            'cancelled' => HallBooking::query()->where('status', 'cancelled')->count(),
            'rejected' => HallBooking::query()->where('status', 'rejected')->count(),
        ];
    }

    private function filtered(Request $request)
    {
        return HallBooking::query()->with(['room.hall', 'booker'])
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')->toString()))
            ->when($request->filled('event_type'), fn ($query) => $query->where('event_type', $request->string('event_type')->toString()))
            ->latest('id');
    }
}
